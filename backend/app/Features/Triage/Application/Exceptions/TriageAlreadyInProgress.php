<?php

namespace App\Features\Triage\Application\Exceptions;

use App\Features\Triage\Domain\Triage;
use RuntimeException;

final class TriageAlreadyInProgress extends RuntimeException
{
    public function __construct(public readonly Triage $existing)
    {
        parent::__construct('Un triage est déjà en cours pour ce patient.');
    }
}
