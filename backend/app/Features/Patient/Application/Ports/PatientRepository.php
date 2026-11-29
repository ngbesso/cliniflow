<?php

namespace App\Features\Patient\Application\Ports;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;

interface PatientRepository
{
    public function findByNam(Nam $nam): ?Patient;

    /**
     * @throws PatientAlreadyRegistered si un dossier existe déjà pour ce NAM
     */
    public function add(Patient $patient): void;
}
