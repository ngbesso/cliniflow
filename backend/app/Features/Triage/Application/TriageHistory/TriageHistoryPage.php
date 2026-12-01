<?php

namespace App\Features\Triage\Application\TriageHistory;

final readonly class TriageHistoryPage
{
    /**
     * @param  list<PastTriage>  $triages  ceux de la page demandée
     * @param  int  $total  nombre de triages, toutes pages confondues
     */
    public function __construct(
        public array $triages,
        public int $total,
    ) {}
}
