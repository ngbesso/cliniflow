<?php

namespace App\Features\Triage\Application\WaitingQueue;

use App\Features\Triage\Domain\Priority;
use DateTimeImmutable;

/**
 * Une ligne de la file, telle que lue en base (triage validé + patient).
 */
final readonly class QueueEntry
{
    public function __construct(
        public string $triageId,
        public string $patientId,
        public string $lastName,
        public string $firstName,
        public DateTimeImmutable $birthDate,
        public Priority $priority,
        public DateTimeImmutable $validatedAt,
    ) {}
}
