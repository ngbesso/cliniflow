<?php

namespace App\Features\Triage\Application\TriageHistory;

use App\Features\Triage\Domain\Priority;
use DateTimeImmutable;

/**
 * Un triage passé : sa date, sa priorité finale et l'infirmière qui l'a ouvert.
 */
final readonly class PastTriage
{
    public function __construct(
        public string $triageId,
        public DateTimeImmutable $recordedAt,
        public Priority $priority,
        public string $nurseName,
    ) {}
}
