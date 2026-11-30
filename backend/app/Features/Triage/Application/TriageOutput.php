<?php

namespace App\Features\Triage\Application;

use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\Triage;

final readonly class TriageOutput
{
    /**
     * @param  array{spo2: int, heartRate: int, respiratoryRate: int, systolicBloodPressure: int, temperature: float, pain: int, consciousness: string}  $vitals
     * @param  list<string>  $symptoms
     * @param  list<string>  $reasons
     */
    public function __construct(
        public string $id,
        public string $patientId,
        public int $nurseId,
        public int $priority,
        public string $priorityLabel,
        public int $targetMinutes,
        public array $reasons,
        public array $vitals,
        public array $symptoms,
        public string $status,
        public string $recordedAt,
    ) {}

    public static function fromTriage(Triage $triage): self
    {
        $vitals = $triage->vitals();

        return new self(
            id: $triage->id()->value(),
            patientId: $triage->patientId(),
            nurseId: $triage->nurseId(),
            priority: $triage->priority()->value,
            priorityLabel: $triage->priority()->label(),
            targetMinutes: $triage->priority()->targetMinutes(),
            reasons: $triage->assessment()->reasons,
            vitals: [
                'spo2' => $vitals->spo2(),
                'heartRate' => $vitals->heartRate(),
                'respiratoryRate' => $vitals->respiratoryRate(),
                'systolicBloodPressure' => $vitals->systolicBloodPressure(),
                'temperature' => $vitals->temperature(),
                'pain' => $vitals->pain(),
                'consciousness' => $vitals->consciousness()->value,
            ],
            symptoms: array_map(fn (Symptom $symptom) => $symptom->value, $triage->symptoms()),
            status: $triage->status()->value,
            recordedAt: $triage->recordedAt()->format(DATE_ATOM),
        );
    }
}
