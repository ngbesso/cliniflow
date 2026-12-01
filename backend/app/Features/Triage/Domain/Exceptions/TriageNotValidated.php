<?php

namespace App\Features\Triage\Domain\Exceptions;

use DomainException;

final class TriageNotValidated extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ce triage n’est pas encore validé.');
    }
}
