<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Services\BillingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private readonly BillingService $billing)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:100"]);

        return response()->json($this->query()
            ->with(["tenant", "plan"])
            ->when($request->query("status"), fn ($q, $status) => $q->where("status", $status))
            ->when($request->query("plan_id"), fn ($q, $plan) => $q->where("plan_id", $plan))
            ->latest()
            ->paginate((int) $request->query("per_page", 20)));
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->query()->with(["tenant", "plan", "invoices"])->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            "tenant_id" => "required|uuid|exists:tenants,id",
            "plan_id" => "required|uuid|exists:plans,id",
            "billing_cycle" => "required|in:monthly,yearly",
            "trial_days" => "sometimes|integer|min:0|max:365",
            "quantity" => "sometimes|integer|min:1",
        ]);

        if (Subscription::where("tenant_id", $data["tenant_id"])->whereIn("status", ["active", "trialing", "past_due"])->exists()) {
            return response()->json(["message" => "Esta instituição já possui uma assinatura ativa"], 422);
        }

        $subscription = $this->billing->subscribe(
            Tenant::findOrFail($data["tenant_id"]),
            Plan::findOrFail($data["plan_id"]),
            $data["billing_cycle"],
            $data["trial_days"] ?? 0,
            $data["quantity"] ?? 1
        );

        return response()->json($subscription->load(["tenant", "plan"]), 201);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $request->validate(["at_period_end" => "sometimes|boolean"]);
        $subscription = $this->query()->findOrFail($id);

        if ($subscription->isCancelled()) {
            return response()->json(["message" => "Assinatura já cancelada"], 422);
        }

        $this->billing->cancel($subscription, $request->boolean("at_period_end", true));

        return $this->respond($subscription);
    }

    public function reactivate(string $id): JsonResponse
    {
        $subscription = $this->query()->findOrFail($id);

        if (!$subscription->isCancelled() && !$subscription->cancel_at_period_end) {
            return response()->json(["message" => "Assinatura não está cancelada"], 422);
        }

        $this->billing->reactivate($subscription);

        return $this->respond($subscription);
    }

    /**
     * O novo preço aplica-se a partir da próxima fatura.
     */
    public function changePlan(Request $request, string $id): JsonResponse
    {
        $subscription = $this->query()->findOrFail($id);
        $data = $request->validate([
            "plan_id" => "required|uuid|exists:plans,id",
            "billing_cycle" => "sometimes|in:monthly,yearly",
        ]);

        if (!Plan::whereKey($data["plan_id"])->where("is_active", true)->exists()) {
            return response()->json(["message" => "Este plano não está disponível"], 422);
        }

        $subscription->update($data);

        return $this->respond($subscription);
    }

    public function mySubscription(): JsonResponse
    {
        $subscription = Subscription::where("tenant_id", TenantContext::id())
            ->with(["plan", "invoices" => fn ($q) => $q->latest()->limit(10)])
            ->latest()
            ->first();

        return $subscription
            ? response()->json($subscription)
            : response()->json(["message" => "Nenhuma assinatura encontrada para esta instituição"], 404);
    }

    private function query(): Builder
    {
        return Subscription::query()->when(TenantContext::id(), fn ($q, $id) => $q->where("tenant_id", $id));
    }

    private function respond(Subscription $subscription): JsonResponse
    {
        return response()->json($subscription->refresh()->load(["tenant", "plan"]));
    }
}
