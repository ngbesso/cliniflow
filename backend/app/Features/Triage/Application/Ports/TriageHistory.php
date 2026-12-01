<?php

namespace App\Features\Triage\Application\Ports;

use App\Features\Triage\Application\TriageHistory\PatientIdentity;
use App\Features\Triage\Application\TriageHistory\TriageHistoryPage;

/**
 * Lecture des triages passés d'un patient.
 */
interface TriageHistory
{
    public function patient(string $patientId): ?PatientIdentity;

    public function belongsToPatient(string $triageId, string $patientId): bool;

    /**
     * Triages dont le patient a été pris en charge, du plus récent au plus
     * ancien. Avec une référence, seulement ceux qui la précèdent.
     */
    public function page(string $patientId, ?string $beforeTriageId, int $page, int $perPage): TriageHistoryPage;
}
