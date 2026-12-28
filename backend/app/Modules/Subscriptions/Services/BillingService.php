<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Core\Models\Tenant;
use App\Modules\Subscriptions\Models\Invoice;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ciclo de vida das assinaturas. O pagamento é confirmado manualmente pelo
 * super administrador; não há integração com gateway.
 */
class BillingService
{
    private const PAYMENT_DAYS = 7;

    public function subscribe(Tenant $tenant, Plan $plan, string $cycle, int $trialDays = 0, int $quantity = 1): Subscription
    {
        return DB::transaction(function () use ($tenant, $plan, $cycle, $trialDays, $quantity) {
            $start = now();
            $trialEnd = $trialDays > 0 ? $start->copy()->addDays($trialDays) : null;
            $subscription = Subscription::create([
                "tenant_id" => $tenant->id,
                "plan_id" => $plan->id,
                "status" => $trialEnd ? "trialing" : "active",
                "billing_cycle" => $cycle,
                "current_period_start" => $start,
                "current_period_end" => $trialEnd ?? $this->periodEnd($start, $cycle),
                "trial_ends_at" => $trialEnd,
                "quantity" => $quantity,
            ]);
            $tenant->update(["status" => "active"]);

            if (!$trialEnd) {
                $this->issueInvoice($subscription);
            }

            return $subscription;
        });
    }

    public function cancel(Subscription $subscription, bool $atPeriodEnd): void
    {
        DB::transaction(function () use ($subscription, $atPeriodEnd) {
            if ($atPeriodEnd) {
                $subscription->update(["cancel_at_period_end" => true]);

                return;
            }

            $subscription->update([
                "status" => "cancelled",
                "cancelled_at" => now(),
                "cancel_at_period_end" => false,
            ]);
            $subscription->tenant?->update(["status" => "cancelled"]);
        });
    }

    public function reactivate(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription) {
            $wasCancelled = $subscription->isCancelled();
            $subscription->update([
                "status" => $wasCancelled ? "active" : $subscription->status,
                "cancel_at_period_end" => false,
                "cancelled_at" => null,
            ]);

            // Uma suspensão feita pela plataforma não é levantada pela reativação.
            if ($subscription->tenant?->status === "cancelled") {
                $subscription->tenant->update(["status" => "active"]);
            }

            if ($wasCancelled && $subscription->current_period_end?->isPast()) {
                $this->startPeriod($subscription, now());
            }

            $this->refreshPastDue($subscription);
        });
    }

    public function markAsPaid(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice->update(["status" => "paid", "paid_at" => now()]);

            if ($invoice->subscription) {
                $this->refreshPastDue($invoice->subscription);
            }
        });
    }

    /**
     * Processa renovações, fins de teste, cancelamentos e atrasos.
     */
    public function run(): int
    {
        $due = Subscription::with(["plan", "tenant"])
            ->whereIn("status", ["active", "trialing", "past_due"])
            ->where("current_period_end", "<=", now())
            ->get();

        foreach ($due as $subscription) {
            if ($subscription->cancel_at_period_end) {
                $this->cancel($subscription, false);

                continue;
            }

            DB::transaction(function () use ($subscription) {
                if ($subscription->status === "trialing") {
                    $subscription->update(["status" => "active"]);
                }

                // Recupera todos os períodos em falta, caso a tarefa tenha estado parada.
                while ($subscription->current_period_end->isPast()) {
                    $this->startPeriod($subscription, $subscription->current_period_end);
                }
            });
        }

        Subscription::where("status", "active")
            ->whereHas("invoices", fn ($q) => $this->overdue($q))
            ->update(["status" => "past_due"]);

        return $due->count();
    }

    private function startPeriod(Subscription $subscription, CarbonInterface $start): void
    {
        $subscription->update([
            "current_period_start" => $start,
            "current_period_end" => $this->periodEnd($start, $subscription->billing_cycle),
        ]);
        $this->issueInvoice($subscription);
    }

    private function issueInvoice(Subscription $subscription): void
    {
        $amount = round($subscription->current_price * $subscription->quantity, 2);

        if ($amount <= 0) {
            return;
        }

        Invoice::create([
            "tenant_id" => $subscription->tenant_id,
            "subscription_id" => $subscription->id,
            "invoice_number" => "FAT-" . now()->format("Ymd") . "-" . Str::upper(Str::random(6)),
            "status" => "open",
            "amount" => $amount,
            "currency" => $subscription->plan->currency ?? "BRL",
            "billing_cycle" => $subscription->billing_cycle,
            "period_start" => $subscription->current_period_start,
            "period_end" => $subscription->current_period_end,
            "due_date" => $subscription->current_period_start->copy()->addDays(self::PAYMENT_DAYS),
        ]);
    }

    private function refreshPastDue(Subscription $subscription): void
    {
        if (in_array($subscription->status, ["active", "past_due"], true)) {
            $overdue = $this->overdue($subscription->invoices()->getQuery())->exists();
            $subscription->update(["status" => $overdue ? "past_due" : "active"]);
        }
    }

    private function overdue($query)
    {
        return $query->where("status", "open")->where("due_date", "<", today()->toDateString());
    }

    private function periodEnd(CarbonInterface $start, string $cycle): CarbonInterface
    {
        return $cycle === "yearly" ? $start->copy()->addYearNoOverflow() : $start->copy()->addMonthNoOverflow();
    }
}
