<?php

namespace App\Providers;

use App\Enums\Ability;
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
        // Un compte désactivé ne peut plus rien faire, même avec une
        // session encore ouverte.
        Gate::before(fn (User $user): ?bool => $user->is_active ? null : false);

        foreach (Ability::cases() as $ability) {
            Gate::define($ability->value, fn (User $user): bool => $user->role->can($ability));
        }
    }
}
