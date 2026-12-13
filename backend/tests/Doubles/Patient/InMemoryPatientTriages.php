<?php

namespace Tests\Doubles\Patient;

use App\Features\Patient\Application\Ports\PatientTriages;
use App\Features\Patient\Application\ViewPatientRecord\CurrentTriage;
use App\Features\Patient\Application\ViewPatientRecord\PastTriage;
use App\Features\Patient\Application\ViewPatientRecord\PastTriages;

final class InMemoryPatientTriages implements PatientTriages
{
    /** @var list<array{string, int}> appels à before() : triage de référence et limite */
    public array $beforeCalls = [];

    /**
     * @param  list<PastTriage>  $past  du plus récent au plus ancien
     */
    public function __construct(
        private readonly ?CurrentTriage $current = null,
        private readonly array $past = [],
    ) {}

    public function latest(string $patientId): ?CurrentTriage
    {
        return $this->current;
    }

    public function before(string $patientId, string $triageId, int $limit): PastTriages
    {
        $this->beforeCalls[] = [$triageId, $limit];

        return new PastTriages(array_slice($this->past, 0, $limit), count($this->past));
    }
}
