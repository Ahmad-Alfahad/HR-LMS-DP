<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom([
            app_path('Modules/Identity/Database/Migrations'),
            app_path('Modules/Core/Database/Migrations'),
            app_path('Modules/Organization/Database/Migrations'),
            app_path('Modules/Employee/Database/Migrations'),
        ]);
    }
}
