<?php

namespace App\Features\Triage\Application\Ports;

/**
 * Ce que le triage a besoin de savoir des patients, sans dépendre de la
 * feature Patient.
 */
interface PatientDirectory
{
    public function exists(string $patientId): bool;
}
