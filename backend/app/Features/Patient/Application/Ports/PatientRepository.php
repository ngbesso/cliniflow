<?php

namespace App\Features\Patient\Application\Ports;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;

interface PatientRepository
{
    public function findById(PatientId $id): ?Patient;

    public function findByNam(Nam $nam): ?Patient;

    /**
     * @throws PatientAlreadyRegistered si un dossier existe déjà pour ce NAM
     */
    public function add(Patient $patient): void;

    /**
     * Dossiers dont le nom ou le prénom contient chacun des mots cherchés,
     * sans tenir compte des accents ni de la casse, triés par nom.
     *
     * @return list<Patient>
     */
    public function searchByName(string $term, int $limit): array;
}
