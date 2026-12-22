<?php

namespace App\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stancl\Tenancy\Middleware\UniversalRoutes;

class TenantMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Se for uma rota universal (login, registro, etc.), pula a verificação de tenant
        if ($this->isUniversalRoute($request)) {
            return $next($request);
        }

        // Verifica se o usuário está autenticado
        if (!Auth::check()) {
            return response()->json([
                "message" => "Não autenticado"
            ], 401);
        }

        $user = Auth::user();

        // Super Admin pode acessar tudo
        if ($user->hasRole("super-admin")) {
            return $next($request);
        }

        // Verifica se o usuário tem tenant associado
        if (!$user->tenant_id) {
            return response()->json([
                "message" => "Usuário não associado a nenhuma instituição"
            ], 403);
        }

        // O middleware de tenancy do Stancl já define o tenant baseado no domínio/subdomínio
        // Aqui apenas validamos se o usuário pertence ao tenant atual
        $tenant = tenant();

        if ($tenant && $user->tenant_id !== $tenant->id) {
            return response()->json([
                "message" => "Acesso negado a esta instituição"
            ], 403);
        }

        return $next($request);
    }

    /**
     * Verifica se a rota é universal (não requer tenant)
     */
    protected function isUniversalRoute(Request $request): bool
    {
        $universalRoutes = [
            "api/v1/auth/login",
            "api/v1/auth/register",
            "api/v1/auth/forgot-password",
            "api/v1/auth/reset-password",
            "api/v1/institutions", // Para criação de instituição pelo super admin
        ];

        $path = $request->path();

        foreach ($universalRoutes as $route) {
            if (str_starts_with($path, $route)) {
                return true;
            }
        }

        return false;
    }
}

