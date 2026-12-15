<?php

namespace Tests\Doubles\Lab;

use App\Features\Lab\Application\ImportLabResults\StoreOutcome;
use App\Features\Lab\Application\Ports\LabResultRepository;
use App\Features\Lab\Domain\LabResult;

final class InMemoryLabResultRepository implements LabResultRepository
{
    /** @var array<string, array{LabResult, string}> par identifiant externe */
    public array $stored = [];

    public function store(LabResult $result, string $patientId): StoreOutcome
    {
        $existing = $this->stored[$result->externalId] ?? null;
        $this->stored[$result->externalId] = [$result, $patientId];

        return match (true) {
            $existing === null => StoreOutcome::Created,
            $existing == [$result, $patientId] => StoreOutcome::Unchanged,
            default => StoreOutcome::Updated,
        };
    }
}
