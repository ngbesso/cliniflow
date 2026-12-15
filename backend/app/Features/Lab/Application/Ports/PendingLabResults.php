<?php

namespace App\Features\Lab\Application\Ports;

use App\Features\Lab\Application\PendingLabResults\PendingLabResult;
use App\Features\Lab\Application\PendingLabResults\PendingLabResultList;
use App\Features\Lab\Domain\LabResult;

/**
 * Les résultats à rapprocher : reçus du DME sans dossier au même NAM.
 */
interface PendingLabResults
{
    /**
     * Met le résultat de côté. S'il l'est déjà (même identifiant externe), le
     * remplace par sa dernière version : jamais de doublon.
     */
    public function setAside(LabResult $result): void;

    /**
     * Tous, pour réessayer de les rattacher.
     *
     * @return list<PendingLabResult>
     */
    public function all(): array;

    /** Les plus récents d'abord (date de prélèvement), limités à $limit. */
    public function latest(int $limit): PendingLabResultList;

    /** Retire de la liste un résultat désormais rattaché. Sans effet s'il n'y est pas. */
    public function remove(string $externalId): void;
}
