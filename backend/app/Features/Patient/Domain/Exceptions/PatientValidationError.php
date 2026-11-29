<?php

namespace App\Features\Patient\Domain\Exceptions;

use DomainException;

/**
 * Règle métier violée sur une donnée saisie. Le champ concerné permet
 * d'afficher l'erreur sous le bon champ du formulaire.
 */
abstract class PatientValidationError extends DomainException
{
    abstract public function field(): string;
}
