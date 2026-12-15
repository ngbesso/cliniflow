<?php

namespace App\Features\Patient\Application\Ports;

use App\Features\Patient\Application\ViewPatientRecord\LabResults;

/**
 * Résultats de laboratoire rattachés au dossier, sans dépendre de la
 * feature Lab.
 */
interface PatientLabResults
{
    /**
     * Les plus récents d'abord (date de prélèvement), limités à $limit. Le
     * total compte tous les résultats du patient.
     */
    public function recent(string $patientId, int $limit): LabResults;
}
