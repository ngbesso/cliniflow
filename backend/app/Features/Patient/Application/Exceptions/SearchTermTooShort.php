<?php

namespace App\Features\Patient\Application\Exceptions;

use RuntimeException;

final class SearchTermTooShort extends RuntimeException
{
    public function __construct(public readonly int $minimumLength)
    {
        parent::__construct("Saisissez au moins {$minimumLength} caractères.");
    }
}
