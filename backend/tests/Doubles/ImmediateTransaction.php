<?php

namespace Tests\Doubles;

use App\Features\Shared\Application\Transaction;
use Closure;

/**
 * Exécute le travail sans pouvoir l'annuler : l'annulation est vérifiée
 * avec une vraie base dans les tests Feature.
 */
final class ImmediateTransaction implements Transaction
{
    public function run(Closure $work): mixed
    {
        return $work();
    }
}
