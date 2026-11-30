<?php

namespace App\Features\Shared\Infrastructure;

use App\Features\Shared\Application\Clock;
use Illuminate\Support\ServiceProvider;

/**
 * Branche les ports communs à toutes les features.
 */
final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Clock::class, SystemClock::class);
    }
}
