<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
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
        Gate::before(fn ($user) => $user?->isAdmin() ? true : null);

        foreach (config('permissions.modules', []) as $module => $info) {
            foreach ($info['actions'] as $action) {
                Gate::define("{$module}.{$action}", fn ($user) => (bool) $user?->hasPermission("{$module}.{$action}"));
            }
        }
        Paginator::useBootstrapFive(); // <--- Add this line
    }
}
