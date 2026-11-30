<?php

namespace App\Features\Triage\Application\Exceptions;

use RuntimeException;

final class PatientNotFound extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Patient introuvable.');
    }
}
