<?php

namespace App\Features\Lab\Application\ImportLabResults;

/**
 * Bilan d'un import : des nombres seulement, jamais de donnée médicale.
 */
final readonly class ImportReport
{
    /**
     * @param  list<string>  $unmatched  identifiants externes des résultats dont le NAM ne correspond à aucun dossier
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $unchanged,
        public array $unmatched,
    ) {}

    public function read(): int
    {
        return $this->created + $this->updated + $this->unchanged + count($this->unmatched);
    }
}
