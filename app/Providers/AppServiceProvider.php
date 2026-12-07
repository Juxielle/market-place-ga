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
        foreach (['submit-collection', 'review-collection', 'moderate-reports'] as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }

        Gate::define('access-collection', fn (User $user) => $user->canAny(['submit-collection', 'review-collection']));
        Gate::define('access-backoffice', fn (User $user) => $user->hasPermission('access-backoffice'));
    }
}
