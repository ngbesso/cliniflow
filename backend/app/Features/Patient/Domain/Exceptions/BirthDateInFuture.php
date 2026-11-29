<?php

namespace App\Features\Patient\Domain\Exceptions;

final class BirthDateInFuture extends PatientValidationError
{
    public function __construct()
    {
        parent::__construct('La date de naissance ne peut pas être dans le futur.');
    }

    public function field(): string
    {
        return 'birthDate';
    }
}
