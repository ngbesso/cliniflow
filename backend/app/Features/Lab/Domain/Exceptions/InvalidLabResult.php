<?php

namespace App\Features\Lab\Domain\Exceptions;

use DomainException;

final class InvalidLabResult extends DomainException
{
    public static function missing(string $field): self
    {
        return new self("Résultat de laboratoire invalide : « {$field} » est vide.");
    }

    public static function invertedRange(): self
    {
        return new self('Intervalle de référence invalide : la borne basse dépasse la borne haute.');
    }
}
