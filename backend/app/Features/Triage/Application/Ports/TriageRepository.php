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

    public function findById(string $triageId): ?Triage;

    /**
     * Enregistre les changements d'un triage existant (mesure actuelle,
     * historique et statut).
     */
    public function save(Triage $triage): void;
}
