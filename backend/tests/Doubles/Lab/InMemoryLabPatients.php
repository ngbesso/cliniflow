<?php

namespace Tests\Doubles\Lab;

use App\Features\Lab\Application\Ports\LabPatients;

final class InMemoryLabPatients implements LabPatients
{
    /**
     * @param  array<string, string>  $idsByNam
     */
    public function __construct(private array $idsByNam = []) {}

    /** Le dossier est créé après coup, par exemple à l'inscription du patient. */
    public function register(string $nam, string $patientId): void
    {
        $this->idsByNam[$nam] = $patientId;
    }

    public function idByNam(string $nam): ?string
    {
        return $this->idsByNam[$nam] ?? null;
    }
}
