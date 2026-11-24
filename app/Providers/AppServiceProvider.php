<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Modules\Employee\Models\EmployeeAssignment;
use App\Modules\Employee\Policies\EmployeeAssignmentPolicy;
use Illuminate\Support\Facades\Gate;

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

        Gate::policy(
            EmployeeAssignment::class,
            EmployeeAssignmentPolicy::class
        );
        
        Model::shouldBeStrict(! app()->isProduction());
    }
}
