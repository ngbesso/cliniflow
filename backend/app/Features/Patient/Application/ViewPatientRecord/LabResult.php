<?php

namespace App\Features\Patient\Application\ViewPatientRecord;

use DateTimeImmutable;

final readonly class LabResult
{
    public function __construct(
        public string $id,
        public DateTimeImmutable $observedAt,
        public string $code,
        public string $label,
        public float $value,
        public string $unit,
        public ?float $referenceLow,
        public ?float $referenceHigh,
    ) {}
}
