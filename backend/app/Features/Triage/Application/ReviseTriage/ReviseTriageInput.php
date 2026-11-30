<?php

namespace App\Features\Triage\Application\ReviseTriage;

use App\Features\Triage\Application\MeasurementInput;

final readonly class ReviseTriageInput
{
    public function __construct(
        public string $triageId,
        public int $nurseId,
        public MeasurementInput $measurement,
    ) {}
}
