<?php

namespace App\Features\Triage\Application;

use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageMeasurement;

/**
 * @phpstan-type Vitals array{spo2: int, heartRate: int, respiratoryRate: int, systolicBloodPressure: int, temperature: float, pain: int, consciousness: string}
 * @phpstan-type Measurement array{priority: int, priorityLabel: string, reasons: list<string>, vitals: Vitals, symptoms: list<string>, measuredBy: int, measuredAt: string}
 */
final readonly class TriageOutput
{
    /**
     * @param  Vitals  $vitals
     * @param  list<string>  $symptoms
     * @param  list<string>  $reasons
     * @param  list<Measurement>  $history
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
        public int $measuredBy,
        public string $measuredAt,
        public array $history,
        public string $status,
        public string $recordedAt,
        public ?int $validatedBy,
        public ?string $validatedAt,
        public ?int $takenInChargeBy,
        public ?string $takenInChargeAt,
    ) {}

    public static function fromTriage(Triage $triage): self
    {
        $current = self::measurement($triage->currentMeasurement());

        return new self(
            id: $triage->id()->value(),
            patientId: $triage->patientId(),
            nurseId: $triage->nurseId(),
            priority: $current['priority'],
            priorityLabel: $current['priorityLabel'],
            targetMinutes: $triage->priority()->targetMinutes(),
            reasons: $current['reasons'],
            vitals: $current['vitals'],
            symptoms: $current['symptoms'],
            measuredBy: $current['measuredBy'],
            measuredAt: $current['measuredAt'],
            history: array_map(fn (TriageMeasurement $m) => self::measurement($m), $triage->history()),
            status: $triage->status()->value,
            recordedAt: $triage->recordedAt()->format(DATE_ATOM),
            validatedBy: $triage->validatedBy(),
            validatedAt: $triage->validatedAt()?->format(DATE_ATOM),
            takenInChargeBy: $triage->takenInChargeBy(),
            takenInChargeAt: $triage->takenInChargeAt()?->format(DATE_ATOM),
        );
    }

    /**
     * @return Measurement
     */
    private static function measurement(TriageMeasurement $measurement): array
    {
        $vitals = $measurement->vitals;

        return [
            'priority' => $measurement->assessment->priority->value,
            'priorityLabel' => $measurement->assessment->priority->label(),
            'reasons' => $measurement->assessment->reasons,
            'vitals' => [
                'spo2' => $vitals->spo2(),
                'heartRate' => $vitals->heartRate(),
                'respiratoryRate' => $vitals->respiratoryRate(),
                'systolicBloodPressure' => $vitals->systolicBloodPressure(),
                'temperature' => $vitals->temperature(),
                'pain' => $vitals->pain(),
                'consciousness' => $vitals->consciousness()->value,
            ],
            'symptoms' => array_map(fn (Symptom $symptom) => $symptom->value, $measurement->symptoms),
            'measuredBy' => $measurement->measuredBy,
            'measuredAt' => $measurement->measuredAt->format(DATE_ATOM),
        ];
    }
}
