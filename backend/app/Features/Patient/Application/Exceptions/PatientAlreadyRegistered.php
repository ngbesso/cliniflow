<?php

namespace App\Features\Patient\Application\Exceptions;

use App\Features\Patient\Domain\Patient;
use RuntimeException;

/**
 * Un dossier existe déjà pour ce NAM : on le propose au lieu d'en créer un second.
 */
final class PatientAlreadyRegistered extends RuntimeException
{
    public function __construct(public readonly Patient $existing)
    {
        parent::__construct('Un dossier existe déjà pour ce NAM.');
    }
}
