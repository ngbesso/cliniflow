<?php

namespace App\Features\Patient\Application\RegisterPatient;

use App\Features\Patient\Domain\Patient;

/**
 * Ce que l'on renvoie d'un dossier. Le NAM n'y figure pas : inutile de
 * faire circuler une donnée sensible que l'utilisateur vient de saisir.
 */
final readonly class RegisterPatientOutput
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
