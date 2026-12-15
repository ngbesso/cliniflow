<?php

namespace App\Features\Patient\Application\Exceptions;

use RuntimeException;

final class PatientNotFound extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Patient introuvable.');
    }
}
