<?php

namespace Tests\Doubles\Lab;

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Domain\LabResult;
use DateTimeImmutable;

/**
 * Faux DME pour les tests : renvoie les résultats donnés, ou tombe en panne
 * à la demande.
 */
final class InMemoryEmrGateway implements EmrGateway
{
    /** @var list<?DateTimeImmutable> dates demandées, dans l'ordre des appels */
    public array $calls = [];

    private bool $unavailable = false;

    /**
     * @param  list<array{LabResult, DateTimeImmutable}>  $results  chaque résultat et sa date de mise à jour dans le DME
     */
    public function __construct(private array $results = []) {}

    public function add(LabResult $result, DateTimeImmutable $updatedAt): void
    {
        $this->results[] = [$result, $updatedAt];
    }

    public function breakDown(): void
    {
        $this->unavailable = true;
    }

    public function resultsUpdatedSince(?DateTimeImmutable $since): array
    {
        $this->calls[] = $since;

        if ($this->unavailable) {
            throw new EmrUnavailable('panne simulée.');
        }

        $results = array_filter($this->results, fn (array $entry) => $since === null || $entry[1] > $since);
        usort($results, fn (array $a, array $b) => $a[1] <=> $b[1]);

        return array_map(fn (array $entry) => $entry[0], $results);
    }
}
