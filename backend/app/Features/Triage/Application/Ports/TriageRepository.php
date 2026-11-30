<?php

namespace App\Features\Triage\Application\Ports;

use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Domain\Triage;

interface TriageRepository
{
    public function findInProgressForPatient(string $patientId): ?Triage;

    /**
     * @throws TriageAlreadyInProgress si le patient a déjà un triage en cours
     */
    public function add(Triage $triage): void;
}
