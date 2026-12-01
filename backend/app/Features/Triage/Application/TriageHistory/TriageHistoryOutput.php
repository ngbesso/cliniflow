<?php

namespace App\Features\Triage\Application\TriageHistory;

final readonly class TriageHistoryOutput
{
    /**
     * @param  list<PastTriage>  $triages
     */
    public function __construct(
        public PatientIdentity $patient,
        public array $triages,
        public int $page,
        public int $lastPage,
        public int $perPage,
        public int $total,
    ) {}
}
