<?php

namespace App\Features\Patient\Application\ViewPatientRecord;

use DateTimeImmutable;

final readonly class PastTriage
{
    public function __construct(
        public string $id,
        public DateTimeImmutable $recordedAt,
        public int $priority,
        public string $priorityLabel,
        public string $nurseName,
    ) {}
}
