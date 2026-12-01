<?php

namespace App\Features\Triage\Infrastructure;

use App\Features\Triage\Application\Ports\DoctorPatients;
use App\Features\Triage\Application\Ports\PatientDirectory;
use App\Features\Triage\Application\Ports\TriageHistory;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\Ports\WaitingQueue;
use App\Features\Triage\Infrastructure\Persistence\DatabaseDoctorPatients;
use App\Features\Triage\Infrastructure\Persistence\DatabasePatientDirectory;
use App\Features\Triage\Infrastructure\Persistence\DatabaseTriageHistory;
use App\Features\Triage\Infrastructure\Persistence\DatabaseWaitingQueue;
use App\Features\Triage\Infrastructure\Persistence\EloquentTriageRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Branche les ports de la feature Triage sur leurs adapters.
 */
final class TriageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TriageRepository::class, EloquentTriageRepository::class);
        $this->app->bind(PatientDirectory::class, DatabasePatientDirectory::class);
        $this->app->bind(WaitingQueue::class, DatabaseWaitingQueue::class);
        $this->app->bind(DoctorPatients::class, DatabaseDoctorPatients::class);
        $this->app->bind(TriageHistory::class, DatabaseTriageHistory::class);
    }
}
