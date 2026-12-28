<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filtra automaticamente as consultas pela instituição ativa e preenche o
 * tenant_id ao criar registos.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope("tenant", function (Builder $query) {
            if ($tenantId = TenantContext::id()) {
                $query->where($query->getModel()->qualifyColumn("tenant_id"), $tenantId);
            }
        });

        static::creating(function ($model) {
            $model->tenant_id ??= TenantContext::id();
        });
    }
}
