<?php

namespace App\Middleware;

use App\Modules\Core\Support\ModuleAccess;
use App\Modules\Core\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

/**
 * Exige que o módulo esteja ativo na instituição. O super administrador
 * mantém o acesso, para poder tratar dos dados. Uso: "enabled:communication".
 */
class ModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module)
    {
        if (!$request->user()?->isSuperAdmin() && !ModuleAccess::enabled($module, TenantContext::id())) {
            return response()->json(["message" => "Este módulo não está ativo na sua instituição"], 403);
        }

        return $next($request);
    }
}
