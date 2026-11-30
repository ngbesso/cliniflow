<?php

namespace App\Features\Triage\Application\Exceptions;

use RuntimeException;

final class TriageNotFound extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Triage introuvable.');
    }
}
