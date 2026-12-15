<?php

namespace App\Features\Lab\Application\Ports;

use App\Features\Lab\Application\ImportLabResults\StoreOutcome;
use App\Features\Lab\Domain\LabResult;

interface LabResultRepository
{
    /**
     * Enregistre le résultat dans le dossier du patient. S'il existe déjà
     * (même identifiant externe), il est mis à jour au lieu d'être dupliqué :
     * c'est ce qui arrive quand le laboratoire corrige une valeur.
     */
    public function store(LabResult $result, string $patientId): StoreOutcome;
}
