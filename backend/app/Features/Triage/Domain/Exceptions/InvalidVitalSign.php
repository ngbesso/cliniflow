<?php

namespace App\Features\Triage\Domain\Exceptions;

use DomainException;

/**
 * Valeur hors de la plage acceptée : c'est une erreur de saisie.
 */
final class InvalidVitalSign extends DomainException
{
    public function __construct(string $message, private readonly string $field)
    {
        parent::__construct($message);
    }

    public function field(): string
    {
        return $this->field;
    }
}
