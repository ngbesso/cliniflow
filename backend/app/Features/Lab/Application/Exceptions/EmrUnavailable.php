<?php

namespace App\Features\Lab\Application\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Le DME n'a pas pu fournir les résultats : injoignable, en erreur, ou
 * réponse illisible. Les résultats seront redemandés plus tard.
 */
final class EmrUnavailable extends RuntimeException
{
    public function __construct(string $reason, ?Throwable $previous = null)
    {
        parent::__construct("DME indisponible : {$reason}", previous: $previous);
    }
}
