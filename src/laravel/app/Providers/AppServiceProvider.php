<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // WordPress JWT configuration check (development warning only)
        if (app()->environment('local', 'development') &&
            empty(config('services.wordpress.jwt_secret'))) {
            logger()->warning('WordPress JWT secret not configured. WordPress auth features will be disabled.');
        }
    }
}
