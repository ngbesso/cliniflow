<?php

namespace App\Features\Triage\Application\WaitingQueue;

final readonly class WaitingPatient
{
    public function __construct(
        public string $triageId,
        public string $patientId,
        public string $lastName,
        public string $firstName,
        public int $age,
        public int $priority,
        public string $priorityLabel,
        public int $targetMinutes,
        public string $validatedAt,
        public int $waitingMinutes,
    ) {}
}
