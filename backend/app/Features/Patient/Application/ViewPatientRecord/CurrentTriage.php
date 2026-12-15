<?php

namespace App\Features\Patient\Application\ViewPatientRecord;

use DateTimeImmutable;

/**
 * Triage de la visite en cours, avec tout ce que le médecin doit voir avant
 * de traiter le patient.
 *
 * @phpstan-type Vitals array{spo2: int, heartRate: int, respiratoryRate: int, systolicBloodPressure: int, temperature: float, pain: int, consciousness: string}
 */
final readonly class CurrentTriage
{
    /**
     * @param  string  $status  in_progress, validated ou taken_in_charge
     * @param  list<string>  $reasons
     * @param  Vitals  $vitals
     * @param  list<string>  $symptoms
     */
    public function __construct(
        public string $id,
        public string $status,
        public int $priority,
        public string $priorityLabel,
        public array $reasons,
        public array $vitals,
        public array $symptoms,
        public DateTimeImmutable $recordedAt,
        public string $nurseName,
        public ?DateTimeImmutable $validatedAt,
        public ?DateTimeImmutable $takenInChargeAt,
        public ?string $doctorName,
    ) {}
}
