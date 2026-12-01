<?php

namespace Tests\Doubles\Triage;

use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Domain\Triage;

final class InMemoryTriageRepository implements TriageRepository
{
    /** @var array<string, Triage> */
    private array $triages = [];

    public function findOpenForPatient(string $patientId): ?Triage
    {
        foreach ($this->triages as $triage) {
            if ($triage->patientId() === $patientId && $triage->isOpen()) {
                return $triage;
            }
        }

        return null;
    }

    public function add(Triage $triage): void
    {
        $existing = $this->findOpenForPatient($triage->patientId());
        if ($existing !== null) {
            throw new TriageAlreadyInProgress($existing);
        }

        $this->triages[$triage->id()->value()] = $triage;
    }

    public function findWaiting(): array
    {
        $waiting = array_values(array_filter($this->triages, fn (Triage $triage) => $triage->isWaiting()));

        usort($waiting, fn (Triage $a, Triage $b) => [$a->priority()->value, $a->validatedAt(), $a->id()->value()]
            <=> [$b->priority()->value, $b->validatedAt(), $b->id()->value()]);

        return $waiting;
    }

    public function findById(string $triageId): ?Triage
    {
        return $this->triages[$triageId] ?? null;
    }

    public function save(Triage $triage): void
    {
        $this->triages[$triage->id()->value()] = $triage;
    }

    public function claim(Triage $triage): bool
    {
        $id = $triage->id()->value();

        if (! isset($this->triages[$id]) || ! $this->triages[$id]->isWaiting()) {
            return false;
        }

        $this->triages[$id] = $triage;

        return true;
    }

    public function count(): int
    {
        return count($this->triages);
    }
}
