<?php

namespace App\Features\Patient\Domain\Exceptions;

final class InvalidBirthDate extends PatientValidationError
{
    public function __construct()
    {
        parent::__construct('La date de naissance est invalide.');
    }

    public function field(): string
    {
        return 'birthDate';
    }
}
