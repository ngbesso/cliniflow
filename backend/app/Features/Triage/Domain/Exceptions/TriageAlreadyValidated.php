<?php

namespace App\Features\Triage\Domain\Exceptions;

use DomainException;

final class TriageAlreadyValidated extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ce triage est validé : il ne peut plus être modifié.');
    }
}
