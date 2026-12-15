<?php

namespace App\Features\Lab\Application\Ports;

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Domain\LabResult;
use DateTimeImmutable;

/**
 * Accès au DME (dossier médical électronique) qui produit les résultats de
 * laboratoire.
 */
interface EmrGateway
{
    /**
     * Résultats définitifs créés ou modifiés après $since (tous si null),
     * du plus ancien au plus récent. Un résultat illisible est ignoré : il
     * ne bloque pas les autres.
     *
     * @return list<LabResult>
     *
     * @throws EmrUnavailable
     */
    public function resultsUpdatedSince(?DateTimeImmutable $since): array;
}
