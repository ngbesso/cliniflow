<?php

namespace App\Features\Triage\Application\DoctorPatients;

use App\Features\Triage\Domain\Priority;
use DateTimeImmutable;

/**
 * Un patient pris en charge, tel que lu en base (triage + patient).
 */
final readonly class DoctorPatientEntry
{
    public function __construct(
        public string $triageId,
        public string $patientId,
        public string $lastName,
        public string $firstName,
        public DateTimeImmutable $birthDate,
        public Priority $priority,
        public DateTimeImmutable $takenInChargeAt,
    ) {}
}
