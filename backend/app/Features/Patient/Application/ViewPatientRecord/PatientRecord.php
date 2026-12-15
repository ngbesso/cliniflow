<?php

namespace App\Features\Patient\Application\ViewPatientRecord;

/**
 * Dossier d'un patient. Le NAM n'y figure que masqué : il se révèle à part.
 */
final readonly class PatientRecord
{
    public function __construct(
        public string $id,
        public string $lastName,
        public string $firstName,
        public string $birthDate,
        public int $age,
        public string $maskedNam,
        public ?CurrentTriage $currentTriage,
        public PastTriages $pastTriages,
        public LabResults $labResults,
    ) {}
}
