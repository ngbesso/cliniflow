<?php

namespace App\Features\Patient\Infrastructure;

use App\Features\Patient\Application\Ports\PatientLabResults;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Application\Ports\PatientTriages;
use App\Features\Patient\Infrastructure\Persistence\DatabasePatientLabResults;
use App\Features\Patient\Infrastructure\Persistence\DatabasePatientTriages;
use App\Features\Patient\Infrastructure\Persistence\EloquentPatientRepository;
use App\Features\Patient\Infrastructure\Persistence\NamFingerprint;
use Illuminate\Support\ServiceProvider;

/**
 * Branche les ports de la feature Patient sur leurs adapters.
 */
final class PatientServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PatientRepository::class, EloquentPatientRepository::class);
        $this->app->bind(PatientTriages::class, DatabasePatientTriages::class);
        $this->app->bind(PatientLabResults::class, DatabasePatientLabResults::class);
        $this->app->singleton(
            NamFingerprint::class,
            fn () => new NamFingerprint((string) config('app.key')),
        );
    }
}
