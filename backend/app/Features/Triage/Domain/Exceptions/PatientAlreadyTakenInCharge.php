<?php

namespace App\Features\Triage\Domain\Exceptions;

use DomainException;

final class PatientAlreadyTakenInCharge extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ce patient est déjà pris en charge.');
    }
}
