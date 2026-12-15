<?php

namespace Tests\Doubles\Lab;

use App\Features\Lab\Application\PendingLabResults\PendingLabResult;
use App\Features\Lab\Application\PendingLabResults\PendingLabResultList;
use App\Features\Lab\Application\Ports\PendingLabResults;
use App\Features\Lab\Domain\LabResult;
use DateTimeImmutable;

final class InMemoryPendingLabResults implements PendingLabResults
{
    /** @var array<string, PendingLabResult> par identifiant externe */
    public array $pending = [];

    public function setAside(LabResult $result): void
    {
        $this->pending[$result->externalId] = new PendingLabResult(
            "pending-{$result->externalId}",
            $result,
            $this->pending[$result->externalId]->receivedAt ?? new DateTimeImmutable('2026-12-15 12:00'),
        );
    }

    public function all(): array
    {
        return array_values($this->pending);
    }

    public function latest(int $limit): PendingLabResultList
    {
        $all = $this->all();
        usort($all, fn (PendingLabResult $a, PendingLabResult $b) => $b->result->observedAt <=> $a->result->observedAt);

        return new PendingLabResultList(array_slice($all, 0, $limit), count($all));
    }

    public function remove(string $externalId): void
    {
        unset($this->pending[$externalId]);
    }
}
