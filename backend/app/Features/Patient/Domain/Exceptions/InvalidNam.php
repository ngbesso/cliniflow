<?php

namespace App\Features\Patient\Domain\Exceptions;

final class InvalidNam extends PatientValidationError
{
    public function __construct()
    {
        parent::__construct('Le NAM doit contenir 4 lettres suivies de 8 chiffres.');
    }

    public function field(): string
    {
        return 'nam';
    }
}
