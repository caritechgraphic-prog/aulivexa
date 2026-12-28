<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Console\CreateSuperAdmin;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Subscriptions\Console\RunBilling;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    /** @var array<string, bool> */
    private static array $softDeletes = [];

    public function boot(): void
    {
        $this->loadMigrationsFrom(glob(app_path("Modules/*/Database/Migrations")));

        if ($this->app->runningInConsole()) {
            $this->commands([CreateSuperAdmin::class, RunBilling::class]);
        }

        // tenant_exists:tabela - o registo existe e pertence à instituição ativa.
        Validator::extend("tenant_exists", fn ($attribute, $value, $parameters) => is_string($value)
            && $this->tenantTable($parameters[0])->where("id", $value)->exists());

        // tenant_unique:tabela,coluna,idIgnorado - valor único dentro da instituição.
        Validator::extend("tenant_unique", fn ($attribute, $value, $parameters) => !$this->tenantTable($parameters[0])
            ->where($parameters[1], $value)
            ->when($parameters[2] ?? null, fn ($q, $id) => $q->where("id", "!=", $id))
            ->exists());
    }

    private function tenantTable(string $table)
    {
        self::$softDeletes[$table] ??= Schema::hasColumn($table, "deleted_at");

        return DB::table($table)
            ->when(TenantContext::id(), fn ($q, $id) => $q->where("tenant_id", $id))
            ->when(self::$softDeletes[$table], fn ($q) => $q->whereNull("deleted_at"));
    }
}
