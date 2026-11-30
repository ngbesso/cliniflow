<?php

namespace App\Features\Triage\Domain\Exceptions;

use DomainException;

final class TriageAlreadyValidated extends DomainException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    public static function cannotBeModified(): self
    {
        return new self('Ce triage est validé : il ne peut plus être modifié.');
    }

    public static function cannotBeValidatedTwice(): self
    {
        return new self('Ce triage est déjà validé.');
    }
}
