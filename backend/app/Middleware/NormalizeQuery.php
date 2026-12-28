<?php

namespace App\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Filtros vazios ("status=") são ignorados e "true"/"false" passam a 1/0,
 * que é o que a regra "boolean" do Laravel aceita na query string.
 */
class NormalizeQuery
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe()) {
            $request->query->replace(array_map(
                fn ($value) => match ($value) {
                    "true" => "1",
                    "false" => "0",
                    default => $value,
                },
                array_filter($request->query->all(), fn ($value) => $value !== null && $value !== "")
            ));
        }

        return $next($request);
    }
}
