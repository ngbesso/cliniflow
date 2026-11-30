<?php

namespace App\Features\Triage\Domain;

use DateTimeImmutable;

final readonly class Triage
{
    /**
     * @param  list<Symptom>  $symptoms
     */
    private function __construct(
        private TriageId $id,
        private string $patientId,
        private int $nurseId,
        private VitalSigns $vitals,
        private array $symptoms,
        private PriorityAssessment $assessment,
        private TriageStatus $status,
        private DateTimeImmutable $recordedAt,
    ) {}

    /**
     * Enregistre un nouveau triage : la priorité est calculée selon la grille.
     *
     * @param  list<Symptom>  $symptoms
     */
    public static function record(
        TriageId $id,
        string $patientId,
        int $nurseId,
        VitalSigns $vitals,
        array $symptoms,
        DateTimeImmutable $now,
    ): self {
        $symptoms = array_values(array_unique($symptoms, SORT_REGULAR));

        return new self(
            $id,
            $patientId,
            $nurseId,
            $vitals,
            $symptoms,
            (new TriagePriorityCalculator)->assess($vitals, $symptoms),
            TriageStatus::InProgress,
            $now,
        );
    }

    /**
     * @param  list<Symptom>  $symptoms
     */
    public static function reconstitute(
        TriageId $id,
        string $patientId,
        int $nurseId,
        VitalSigns $vitals,
        array $symptoms,
        PriorityAssessment $assessment,
        TriageStatus $status,
        DateTimeImmutable $recordedAt,
    ): self {
        return new self($id, $patientId, $nurseId, $vitals, $symptoms, $assessment, $status, $recordedAt);
    }

    public function id(): TriageId
    {
        return $this->id;
    }

    public function patientId(): string
    {
        return $this->patientId;
    }

    public function nurseId(): int
    {
        return $this->nurseId;
    }

    public function vitals(): VitalSigns
    {
        return $this->vitals;
    }

    /**
     * @return list<Symptom>
     */
    public function symptoms(): array
    {
        return $this->symptoms;
    }

    public function assessment(): PriorityAssessment
    {
        return $this->assessment;
    }

    public function priority(): Priority
    {
        return $this->assessment->priority;
    }

    public function status(): TriageStatus
    {
        return $this->status;
    }

    public function isInProgress(): bool
    {
        return $this->status === TriageStatus::InProgress;
    }

    public function recordedAt(): DateTimeImmutable
    {
        return $this->recordedAt;
    }
}
