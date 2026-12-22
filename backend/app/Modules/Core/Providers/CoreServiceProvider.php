<?php

namespace App\Modules\Core\Providers;

use Illuminate\Support\ServiceProvider;
use Stancl\Tenancy\TenancyServiceProvider as StanclTenancyServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register Stancl Tenancy
        $this->app->register(StanclTenancyServiceProvider::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}

