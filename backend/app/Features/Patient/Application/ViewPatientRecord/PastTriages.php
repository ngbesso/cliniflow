<?php

namespace App\Features\Patient\Application\ViewPatientRecord;

final readonly class PastTriages
{
    /**
     * @param  list<PastTriage>  $triages  les plus récents
     * @param  int  $total  nombre de triages passés, y compris ceux non renvoyés
     */
    public function __construct(
        public array $triages,
        public int $total,
    ) {}

    public static function none(): self
    {
        return new self([], 0);
    }
}
