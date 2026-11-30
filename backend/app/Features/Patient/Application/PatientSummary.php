<?php

namespace App\Features\Patient\Application;

use App\Features\Patient\Domain\Patient;

/**
 * Ce que l'on montre d'un dossier dans une liste. Le NAM n'y figure pas.
 */
final readonly class PatientSummary
{
    public function __construct(
        public string $id,
        public string $lastName,
        public string $firstName,
        public string $birthDate,
    ) {}

    public static function fromPatient(Patient $patient): self
    {
        return new self(
            $patient->id()->value(),
            $patient->lastName(),
            $patient->firstName(),
            $patient->birthDate()->format('Y-m-d'),
        );
    }
}
