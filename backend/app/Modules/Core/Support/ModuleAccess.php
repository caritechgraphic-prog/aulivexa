<?php

namespace App\Modules\Core\Support;

use App\Modules\Core\Models\Module;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Módulos ativos em cada instituição.
 *
 * Um módulo está ativo por omissão: só fica inativo se for desligado na
 * plataforma, na instituição, ou se depender de outro módulo inativo.
 * Os módulos essenciais (is_core) nunca são desligados.
 */
final class ModuleAccess
{
    /** Ainda sem funcionalidades próprias: não faz sentido ligar ou desligar. */
    private const WITHOUT_FEATURES = ["reports"];

    /** Nomes dos módulos sem acesso na instituição. */
    public static function disabled(?string $tenantId): array
    {
        if (!$tenantId) {
            return [];
        }

        $modules = self::query($tenantId)->get();
        $disabled = $modules->filter(fn ($m) => !$m->is_active || !$m->enabled)->pluck("name")->all();

        do {
            $before = count($disabled);
            foreach ($modules as $module) {
                if (!in_array($module->name, $disabled, true) && array_intersect($module->dependencies ?? [], $disabled)) {
                    $disabled[] = $module->name;
                }
            }
        } while (count($disabled) > $before);

        return $disabled;
    }

    public static function enabled(string $module, ?string $tenantId): bool
    {
        return !in_array($module, self::disabled($tenantId), true);
    }

    /** Módulos que o super administrador pode ligar ou desligar na instituição. */
    public static function configurable(string $tenantId): array
    {
        $modules = self::query($tenantId)->where("modules.is_active", true)
            ->whereNotIn("name", self::WITHOUT_FEATURES)->orderBy("sort_order")->get();
        $names = $modules->pluck("name")->all();

        return $modules->map(fn ($m) => [
            "name" => $m->name,
            "enabled" => (bool) $m->enabled,
            "dependencies" => array_values(array_intersect($m->dependencies ?? [], $names)),
        ])->all();
    }

    /** @param array<int, string> $enabled nomes dos módulos que ficam ligados */
    public static function update(string $tenantId, array $enabled): void
    {
        $names = array_column(self::configurable($tenantId), "name");
        $now = now();
        $rows = Module::whereIn("name", $names)->get(["id", "name"])->map(fn ($m) => [
            "id" => (string) Str::uuid(),
            "tenant_id" => $tenantId,
            "module_id" => $m->id,
            "is_active" => in_array($m->name, $enabled, true),
            "activated_at" => $now,
            "created_at" => $now,
            "updated_at" => $now,
        ])->all();

        DB::table("tenant_modules")->upsert($rows, ["tenant_id", "module_id"], ["is_active", "updated_at"]);
    }

    private static function query(string $tenantId)
    {
        return Module::query()
            ->leftJoin("tenant_modules", fn ($join) => $join
                ->on("tenant_modules.module_id", "=", "modules.id")
                ->where("tenant_modules.tenant_id", $tenantId))
            ->where("modules.is_core", false)
            ->select("modules.*")
            ->selectRaw("coalesce(tenant_modules.is_active, true) as enabled")
            ->withCasts(["enabled" => "boolean"]);
    }
}
