<?php

namespace App\Features\Triage\Domain;

use DateTimeImmutable;

/**
 * Une mesure du triage : signes vitaux et symptômes saisis à un moment
 * donné, par une infirmière, avec la priorité qui en découle.
 */
final readonly class TriageMeasurement
{
    /**
     * @param  list<Symptom>  $symptoms
     */
    public function __construct(
        public VitalSigns $vitals,
        public array $symptoms,
        public PriorityAssessment $assessment,
        public int $measuredBy,
        public DateTimeImmutable $measuredAt,
    ) {}

    /**
     * @param  list<Symptom>  $symptoms
     */
    public static function take(VitalSigns $vitals, array $symptoms, int $nurseId, DateTimeImmutable $now): self
    {
        $symptoms = array_values(array_unique($symptoms, SORT_REGULAR));

        return new self(
            $vitals,
            $symptoms,
            (new TriagePriorityCalculator)->assess($vitals, $symptoms),
            $nurseId,
            $now,
        );
    }
}
