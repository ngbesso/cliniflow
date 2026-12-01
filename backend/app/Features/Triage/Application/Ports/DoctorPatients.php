<?php

namespace App\Features\Triage\Application\Ports;

use App\Features\Triage\Application\DoctorPatients\DoctorPatientEntry;

/**
 * Lecture des patients pris en charge par un médecin (« Mes patients »).
 */
interface DoctorPatients
{
    /**
     * Du plus urgent au moins urgent, puis par heure de prise en charge.
     *
     * @return list<DoctorPatientEntry>
     */
    public function ofDoctor(int $doctorId): array;
}
