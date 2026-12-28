<?php

namespace App\Middleware;

use App\Modules\Core\Support\ModuleAccess;
use App\Modules\Core\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

/**
 * Exige a permissão "<módulo>.<ação>" de acordo com o método HTTP
 * e o módulo ativo na instituição (exceto para o super administrador).
 *
 * Uso: "module:students" (GET=view, POST=create, PUT/PATCH=edit,
 * DELETE=delete) ou "module:students,enroll" para uma ação específica.
 */
class ModulePermission
{
    public function handle(Request $request, Closure $next, string $module, ?string $action = null)
    {
        $action ??= match ($request->method()) {
            "POST" => "create",
            "PUT", "PATCH" => "edit",
            "DELETE" => "delete",
            default => "view",
        };

        if (!$request->user()?->can("{$module}.{$action}")) {
            return response()->json(["message" => "Não tem permissão para efetuar esta operação"], 403);
        }

        if (!$request->user()->isSuperAdmin() && !ModuleAccess::enabled($module, TenantContext::id())) {
            return response()->json(["message" => "Este módulo não está ativo na sua instituição"], 403);
        }

        return $next($request);
    }
}
