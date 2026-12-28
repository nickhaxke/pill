<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuthorizationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Gate::before(function (User $user, string $ability): ?bool {
            if (str_contains($ability, '.')) {
                return app(AuthorizationService::class)->hasPermission($user, $ability);
            }

            return null;
        });
    }
}
