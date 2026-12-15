<?php

namespace App\Features\Lab\Application\PendingLabResults;

final readonly class PendingLabResultList
{
    /**
     * @param  list<PendingLabResult>  $results  les plus récents (date de prélèvement)
     * @param  int  $total  nombre de résultats à rapprocher, y compris ceux non renvoyés
     */
    public function __construct(
        public array $results,
        public int $total,
    ) {}
}
