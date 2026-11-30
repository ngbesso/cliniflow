<?php

namespace App\Features\Patient\Application\SearchPatients;

use App\Features\Patient\Application\PatientSummary;

final readonly class SearchPatientsOutput
{
    /**
     * @param  list<PatientSummary>  $patients
     * @param  bool  $exactMatch  vrai quand la recherche était un NAM complet et connu
     */
    public function __construct(
        public array $patients,
        public bool $exactMatch,
    ) {}
}
