<?php

namespace App\Features\Triage\Application\RecordTriage;

final readonly class RecordTriageInput
{
    /**
     * @param  list<string>  $symptoms
     */
    public function __construct(
        public string $patientId,
        public int $nurseId,
        public int $spo2,
        public int $heartRate,
        public int $respiratoryRate,
        public int $systolicBloodPressure,
        public float $temperature,
        public int $pain,
        public string $consciousness,
        public array $symptoms = [],
    ) {}
}
