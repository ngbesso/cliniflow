<?php

namespace App\Features\Patient\Application\Ports;

use App\Features\Patient\Application\ViewPatientRecord\CurrentTriage;
use App\Features\Patient\Application\ViewPatientRecord\PastTriages;

/**
 * Ce que le dossier montre des triages d'un patient, sans dépendre de la
 * feature Triage.
 */
interface PatientTriages
{
    /**
     * Triage le plus récent du patient, quel que soit son statut : c'est
     * celui de la visite en cours.
     */
    public function latest(string $patientId): ?CurrentTriage;

    /**
     * Triages pris en charge avant celui donné, du plus récent au plus
     * ancien, limités à $limit. Le total compte tous ces triages.
     */
    public function before(string $patientId, string $triageId, int $limit): PastTriages;
}
