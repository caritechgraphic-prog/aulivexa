<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * As rotas são carregadas em bootstrap/app.php; aqui ficam só os limites.
 */
class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for("login", fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input("email")) . "|" . $request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
    }
}
