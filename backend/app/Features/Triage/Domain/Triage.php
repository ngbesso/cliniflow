<?php

namespace App\Features\Triage\Domain;

use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use DateTimeImmutable;

final readonly class Triage
{
    /**
     * @param  list<TriageMeasurement>  $history  mesures remplacées, de la plus ancienne à la plus récente
     */
    private function __construct(
        private TriageId $id,
        private string $patientId,
        private int $nurseId,
        private TriageMeasurement $current,
        private array $history,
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
        return new self(
            $id,
            $patientId,
            $nurseId,
            TriageMeasurement::take($vitals, $symptoms, $nurseId, $now),
            [],
            TriageStatus::InProgress,
            $now,
        );
    }

    /**
     * @param  list<TriageMeasurement>  $history
     */
    public static function reconstitute(
        TriageId $id,
        string $patientId,
        int $nurseId,
        TriageMeasurement $current,
        array $history,
        TriageStatus $status,
        DateTimeImmutable $recordedAt,
    ): self {
        return new self($id, $patientId, $nurseId, $current, $history, $status, $recordedAt);
    }

    /**
     * Remplace la mesure par une nouvelle et recalcule la priorité. L'ancienne
     * mesure est conservée dans l'historique. Impossible une fois validé.
     *
     * @param  list<Symptom>  $symptoms
     *
     * @throws TriageAlreadyValidated
     */
    public function revise(VitalSigns $vitals, array $symptoms, int $nurseId, DateTimeImmutable $now): self
    {
        if ($this->status === TriageStatus::Validated) {
            throw new TriageAlreadyValidated;
        }

        return new self(
            $this->id,
            $this->patientId,
            $this->nurseId,
            TriageMeasurement::take($vitals, $symptoms, $nurseId, $now),
            [...$this->history, $this->current],
            $this->status,
            $this->recordedAt,
        );
    }

    public function id(): TriageId
    {
        return $this->id;
    }

    public function patientId(): string
    {
        return $this->patientId;
    }

    /** Infirmière qui a ouvert le triage. */
    public function nurseId(): int
    {
        return $this->nurseId;
    }

    public function currentMeasurement(): TriageMeasurement
    {
        return $this->current;
    }

    /**
     * @return list<TriageMeasurement>
     */
    public function history(): array
    {
        return $this->history;
    }

    public function vitals(): VitalSigns
    {
        return $this->current->vitals;
    }

    /**
     * @return list<Symptom>
     */
    public function symptoms(): array
    {
        return $this->current->symptoms;
    }

    public function assessment(): PriorityAssessment
    {
        return $this->current->assessment;
    }

    public function priority(): Priority
    {
        return $this->current->assessment->priority;
    }

    /** Infirmière qui a pris la mesure actuelle. */
    public function measuredBy(): int
    {
        return $this->current->measuredBy;
    }

    public function measuredAt(): DateTimeImmutable
    {
        return $this->current->measuredAt;
    }

    public function status(): TriageStatus
    {
        return $this->status;
    }

    public function isInProgress(): bool
    {
        return $this->status === TriageStatus::InProgress;
    }

    /** Ouverture du triage. */
    public function recordedAt(): DateTimeImmutable
    {
        return $this->recordedAt;
    }
}
