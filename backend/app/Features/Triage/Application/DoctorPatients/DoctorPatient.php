<?php

namespace App\Features\Triage\Application\DoctorPatients;

final readonly class DoctorPatient
{
    public function __construct(
        public string $triageId,
        public string $patientId,
        public string $lastName,
        public string $firstName,
        public int $age,
        public int $priority,
        public string $priorityLabel,
        public string $takenInChargeAt,
    ) {}
}
