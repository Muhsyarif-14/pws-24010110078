<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        // Hanya admin yang boleh mengelola province
        Gate::define('manage-provinces', fn (User $user) => $user->isAdmin());

        // Admin dan operator boleh mengelola city dan district
        Gate::define('manage-regions', fn (User $user) => $user->isAdmin() || $user->isOperator());

        // Hanya admin yang boleh melakukan restore city dan district
        Gate::define('restore-regions', fn (User $user) => $user->isAdmin());
    }
}
