<?php

namespace App\Features\Shared\Infrastructure;

use App\Features\Shared\Application\ClinicCalendar;
use App\Features\Shared\Application\Clock;
use App\Features\Shared\Application\Transaction;
use DateTimeZone;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

/**
 * Branche les ports communs à toutes les features.
 */
final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Clock::class, SystemClock::class);
        $this->app->bind(Transaction::class, DatabaseTransaction::class);

        $this->app->bind(ClinicCalendar::class, fn (Application $app) => new ClinicCalendar(
            $app->make(Clock::class),
            new DateTimeZone(Config::string('app.clinic_timezone')),
        ));
    }
}
