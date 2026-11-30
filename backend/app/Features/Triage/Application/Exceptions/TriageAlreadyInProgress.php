<?php

namespace App\Features\Triage\Application\Exceptions;

use App\Features\Triage\Domain\Triage;
use RuntimeException;

final class TriageAlreadyInProgress extends RuntimeException
{
    public function __construct(public readonly Triage $existing)
    {
        parent::__construct($existing->isWaiting()
            ? 'Ce patient est déjà trié et attend un médecin.'
            : 'Un triage est déjà en cours pour ce patient.');
    }
}
