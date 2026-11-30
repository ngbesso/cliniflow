<?php

namespace App\Features\Triage\Application\RecordTriage;

use App\Features\Triage\Application\MeasurementInput;

final readonly class RecordTriageInput
{
    public function __construct(
        public string $patientId,
        public int $nurseId,
        public MeasurementInput $measurement,
    ) {}
}
