<?php

namespace Tests\Doubles\Triage;

use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Domain\Triage;

final class InMemoryTriageRepository implements TriageRepository
{
    /** @var array<string, Triage> */
    private array $triages = [];

    public function findInProgressForPatient(string $patientId): ?Triage
    {
        foreach ($this->triages as $triage) {
            if ($triage->patientId() === $patientId && $triage->isInProgress()) {
                return $triage;
            }
        }

        return null;
    }

    public function add(Triage $triage): void
    {
        $existing = $this->findInProgressForPatient($triage->patientId());
        if ($existing !== null) {
            throw new TriageAlreadyInProgress($existing);
        }

        $this->triages[$triage->id()->value()] = $triage;
    }

    public function findById(string $triageId): ?Triage
    {
        return $this->triages[$triageId] ?? null;
    }

    public function save(Triage $triage): void
    {
        $this->triages[$triage->id()->value()] = $triage;
    }

    public function count(): int
    {
        return count($this->triages);
    }
}
