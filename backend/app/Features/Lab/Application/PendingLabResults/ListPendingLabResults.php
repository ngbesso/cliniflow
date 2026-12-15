<?php

namespace App\Features\Lab\Application\PendingLabResults;

use App\Features\Lab\Application\Ports\PendingLabResults;

/**
 * La liste « à rapprocher » : les résultats reçus sans dossier au même NAM.
 *
 * Pas d'entrée au journal d'audit : il trace les accès aux dossiers, et ces
 * résultats ne sont rattachés à aucun.
 */
final readonly class ListPendingLabResults
{
    public const int LIMIT = 100;

    public function __construct(private PendingLabResults $pending) {}

    public function __invoke(): PendingLabResultList
    {
        return $this->pending->latest(self::LIMIT);
    }
}
