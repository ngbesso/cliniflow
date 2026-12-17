<?php

namespace App\Features\Lab\Application\PendingLabResults;

use App\Features\Lab\Domain\LabResult;
use DateTimeImmutable;

/**
 * Un résultat mis de côté faute de dossier au même NAM.
 */
final readonly class PendingLabResult
{
    public function __construct(
        public string $id,
        public LabResult $result,
        public DateTimeImmutable $receivedAt,
    ) {}
}
