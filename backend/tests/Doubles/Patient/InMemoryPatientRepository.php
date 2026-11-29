<?php

namespace Tests\Doubles\Patient;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;

final class InMemoryPatientRepository implements PatientRepository
{
    /** @var array<string, Patient> */
    private array $patients = [];

    public function findByNam(Nam $nam): ?Patient
    {
        foreach ($this->patients as $patient) {
            if ($patient->nam()->equals($nam)) {
                return $patient;
            }
        }

        return null;
    }

    public function add(Patient $patient): void
    {
        $existing = $this->findByNam($patient->nam());

        if ($existing !== null) {
            throw new PatientAlreadyRegistered($existing);
        }

        $this->patients[$patient->id()->value()] = $patient;
    }

    public function count(): int
    {
        return count($this->patients);
    }
}
