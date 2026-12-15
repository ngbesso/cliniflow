<?php

namespace Tests\Doubles\Patient;

use App\Features\Patient\Application\Ports\PatientLabResults;
use App\Features\Patient\Application\ViewPatientRecord\LabResult;
use App\Features\Patient\Application\ViewPatientRecord\LabResults;

final readonly class InMemoryPatientLabResults implements PatientLabResults
{
    /**
     * @param  list<LabResult>  $results  du plus récent au plus ancien
     */
    public function __construct(private array $results = []) {}

    public function recent(string $patientId, int $limit): LabResults
    {
        return new LabResults(array_slice($this->results, 0, $limit), count($this->results));
    }
}
