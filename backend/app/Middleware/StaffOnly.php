<?php

namespace App\Middleware;

use App\Modules\Students\Support\StudentVisibility;
use Closure;
use Illuminate\Http\Request;

/**
 * Reserva dados internos da escola (despesas, resumo financeiro...) a
 * funcionários: alunos e encarregados não têm acesso.
 */
class StaffOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (StudentVisibility::ids($request->user()) !== null) {
            return response()->json(["message" => "Não tem permissão para efetuar esta operação"], 403);
        }

        return $next($request);
    }
}
