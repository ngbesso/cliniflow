<?php

namespace App\Features\Lab\Application\Ports;

/**
 * Ce que l'import a besoin de savoir des patients, sans dépendre de la
 * feature Patient.
 */
interface LabPatients
{
    /**
     * Dossier qui porte ce NAM, ou null si aucun (NAM inconnu ou mal formé).
     */
    public function idByNam(string $nam): ?string;
}
