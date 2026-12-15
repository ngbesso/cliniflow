<?php

namespace App\Features\Patient\Application\ViewPatientRecord;

final readonly class LabResults
{
    /**
     * @param  list<LabResult>  $results  les plus récents
     * @param  int  $total  nombre de résultats du patient, y compris ceux non renvoyés
     */
    public function __construct(
        public array $results,
        public int $total,
    ) {}

    public static function none(): self
    {
        return new self([], 0);
    }
}
