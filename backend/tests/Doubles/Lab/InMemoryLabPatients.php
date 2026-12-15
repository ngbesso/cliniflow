<?php

namespace Tests\Doubles\Lab;

use App\Features\Lab\Application\Ports\LabPatients;

final readonly class InMemoryLabPatients implements LabPatients
{
    /**
     * @param  array<string, string>  $idsByNam
     */
    public function __construct(private array $idsByNam = []) {}

    public function idByNam(string $nam): ?string
    {
        return $this->idsByNam[$nam] ?? null;
    }
}
