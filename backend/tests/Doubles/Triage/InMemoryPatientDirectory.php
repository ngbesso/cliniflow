<?php

namespace Tests\Doubles\Triage;

use App\Features\Triage\Application\Ports\PatientDirectory;

final class InMemoryPatientDirectory implements PatientDirectory
{
    /**
     * @param  list<string>  $patientIds
     */
    public function __construct(private array $patientIds = []) {}

    public function exists(string $patientId): bool
    {
        return in_array($patientId, $this->patientIds, true);
    }
}
