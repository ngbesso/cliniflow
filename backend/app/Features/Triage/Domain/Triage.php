<?php

namespace App\Features\Triage\Domain;

use App\Features\Triage\Domain\Exceptions\PatientAlreadyTakenInCharge;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Exceptions\TriageNotValidated;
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
        private ?int $validatedBy = null,
        private ?DateTimeImmutable $validatedAt = null,
        private ?int $takenInChargeBy = null,
        private ?DateTimeImmutable $takenInChargeAt = null,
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
        ?int $validatedBy = null,
        ?DateTimeImmutable $validatedAt = null,
        ?int $takenInChargeBy = null,
        ?DateTimeImmutable $takenInChargeAt = null,
    ): self {
        return new self(
            $id,
            $patientId,
            $nurseId,
            $current,
            $history,
            $status,
            $recordedAt,
            $validatedBy,
            $validatedAt,
            $takenInChargeBy,
            $takenInChargeAt,
        );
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
        if (! $this->isInProgress()) {
            throw TriageAlreadyValidated::cannotBeModified();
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

    /**
     * Fige le triage : il ne peut plus être modifié et le patient entre dans
     * la file d'attente des médecins. L'heure et l'infirmière sont conservées.
     *
     * @throws TriageAlreadyValidated
     */
    public function validate(int $nurseId, DateTimeImmutable $now): self
    {
        if (! $this->isInProgress()) {
            throw TriageAlreadyValidated::cannotBeValidatedTwice();
        }

        return new self(
            $this->id,
            $this->patientId,
            $this->nurseId,
            $this->current,
            $this->history,
            TriageStatus::Validated,
            $this->recordedAt,
            $nurseId,
            $now,
        );
    }

    /**
     * Un médecin prend le patient en charge : il sort de la file. Le médecin
     * et l'heure sont conservés.
     *
     * @throws TriageNotValidated
     * @throws PatientAlreadyTakenInCharge
     */
    public function takeCharge(int $doctorId, DateTimeImmutable $now): self
    {
        match ($this->status) {
            TriageStatus::InProgress => throw new TriageNotValidated,
            TriageStatus::TakenInCharge => throw new PatientAlreadyTakenInCharge,
            TriageStatus::Validated => null,
        };

        return new self(
            $this->id,
            $this->patientId,
            $this->nurseId,
            $this->current,
            $this->history,
            TriageStatus::TakenInCharge,
            $this->recordedAt,
            $this->validatedBy,
            $this->validatedAt,
            $doctorId,
            $now,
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

    /** Validé : le patient attend un médecin dans la file. */
    public function isWaiting(): bool
    {
        return $this->status === TriageStatus::Validated;
    }

    /**
     * En cours ou en attente : tant que c'est le cas, le patient ne peut pas
     * recevoir un second triage.
     */
    public function isOpen(): bool
    {
        return $this->isInProgress() || $this->isWaiting();
    }

    /** Médecin qui a pris le patient en charge. */
    public function takenInChargeBy(): ?int
    {
        return $this->takenInChargeBy;
    }

    public function takenInChargeAt(): ?DateTimeImmutable
    {
        return $this->takenInChargeAt;
    }

    public function validatedBy(): ?int
    {
        return $this->validatedBy;
    }

    public function validatedAt(): ?DateTimeImmutable
    {
        return $this->validatedAt;
    }

    /** Ouverture du triage. */
    public function recordedAt(): DateTimeImmutable
    {
        return $this->recordedAt;
    }
}
