<?php

namespace App\Features\Triage\Application\Ports;

use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Domain\Triage;

interface TriageRepository
{
    /**
     * Triage en cours ou validé en attente d'un médecin : tant qu'il existe,
     * le patient ne peut pas recevoir un second triage.
     */
    public function findOpenForPatient(string $patientId): ?Triage;

    /**
     * Triages validés en attente d'un médecin, du plus urgent au moins
     * urgent, puis par heure de validation.
     *
     * @return list<Triage>
     */
    public function findWaiting(): array;

    /**
     * @throws TriageAlreadyInProgress si le patient a déjà un triage ouvert
     */
    public function add(Triage $triage): void;

    public function findById(string $triageId): ?Triage;

    /**
     * Enregistre les changements d'un triage existant (mesure actuelle,
     * historique et statut).
     */
    public function save(Triage $triage): void;
}
