<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Core\Support\TenantContext;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Validation\ValidationException;

/**
 * Aplica os limites do plano contratado. Sem assinatura ativa não há limite,
 * para não bloquear instituições em período de configuração.
 */
class PlanLimits
{
    public static function ensure(string $limit, int $current, string $label): void
    {
        $max = Subscription::with("plan")
            ->where("tenant_id", TenantContext::id())
            ->whereIn("status", ["active", "trialing", "past_due"])
            ->latest()
            ->first()?->plan?->{$limit};

        if ($max !== null && $current >= $max) {
            throw ValidationException::withMessages([
                "plan" => "O plano atual permite no máximo {$max} {$label}.",
            ]);
        }
    }
}
