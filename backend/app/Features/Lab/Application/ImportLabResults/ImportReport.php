<?php

namespace App\Features\Lab\Application\ImportLabResults;

/**
 * Bilan d'un import : des nombres et des identifiants externes seulement,
 * jamais de donnée médicale.
 */
final readonly class ImportReport
{
    /**
     * @param  list<string>  $setAside  identifiants externes des résultats lus sans dossier au même NAM, mis de côté
     * @param  int  $attached  résultats mis de côté lors d'un import précédent, rattachés à un dossier cette fois
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $unchanged,
        public array $setAside,
        public int $attached = 0,
    ) {}

    /** Résultats lus dans le DME. */
    public function read(): int
    {
        return $this->created + $this->updated + $this->unchanged + count($this->setAside);
    }
}
