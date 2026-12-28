<?php

namespace App\Middleware;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

/**
 * Determina a instituição ativa do pedido e valida o acesso do utilizador.
 *
 * Uso: "institution" ou "institution:optional". No modo opcional o super admin pode
 * escrever sem instituição selecionada e o administrador de uma instituição
 * suspensa continua a poder tratar da assinatura.
 */
class TenantMiddleware
{
    public function handle(Request $request, Closure $next, string $mode = "required")
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(["message" => "Não autenticado"], 401);
        }

        $optional = $mode === "optional";
        $requested = $request->header("X-Tenant-ID") ?: null;

        if ($user->isSuperAdmin()) {
            if ($requested && !Tenant::whereKey($requested)->exists()) {
                return response()->json(["message" => "Instituição não encontrada"], 404);
            }

            if (!$requested && !$optional && !$request->isMethodSafe()) {
                return response()->json([
                    "message" => "Selecione uma instituição antes de efetuar esta operação",
                ], 422);
            }

            return $this->runFor($requested, $request, $next);
        }

        $tenantId = $requested ?? $user->getCurrentTenant()?->id;

        if (!$tenantId) {
            return response()->json(["message" => "Usuário não associado a nenhuma instituição"], 403);
        }

        $tenant = Tenant::find($tenantId);

        if (!$tenant || !$user->is_active || !$user->hasTenantAccess($tenantId)) {
            return response()->json(["message" => "Acesso negado a esta instituição"], 403);
        }

        if (!$tenant->allowsAccess() && !($optional && $user->hasRole("admin"))) {
            return response()->json(["message" => "Instituição suspensa ou cancelada"], 403);
        }

        return $this->runFor($tenantId, $request, $next);
    }

    private function runFor(?string $tenantId, Request $request, Closure $next)
    {
        return TenantContext::run($tenantId, fn () => $next($request));
    }
}
