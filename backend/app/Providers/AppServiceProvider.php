<?php

namespace App\Providers;

use App\Enums\Ability;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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

        // Contre un robot qui teste beaucoup de comptes : toutes les tentatives
        // d'une adresse IP comptent, réussies ou non, quel que soit le courriel.
        // LoginRequest limite en plus les échecs par courriel et adresse IP.
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(Config::integer('auth.login_attempts_per_ip'))
            ->by((string) $request->ip())
            ->response(fn (Request $request, array $headers): JsonResponse => new JsonResponse(
                ['message' => "Trop de tentatives. Réessayez dans {$headers['Retry-After']} secondes."],
                JsonResponse::HTTP_TOO_MANY_REQUESTS,
                $headers,
            )));
    }
}
