<?php

namespace App\Features\Patient\Application\SearchPatients;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Patient\Application\Exceptions\SearchTermTooShort;
use App\Features\Patient\Application\PatientSummary;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\Exceptions\InvalidNam;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;

final readonly class SearchPatients
{
    public const int MINIMUM_LENGTH = 2;

    public const int MAXIMUM_RESULTS = 20;

    public function __construct(
        private PatientRepository $patients,
        private AuditLog $audit,
    ) {}

    /**
     * @throws SearchTermTooShort
     */
    public function __invoke(string $term): SearchPatientsOutput
    {
        $output = $this->search($term);

        // Une entrée par patient affiché, jamais le texte cherché : il peut
        // contenir un nom ou un NAM.
        $this->audit->record(
            AuditAction::PatientIdentityViewed,
            ...array_map(fn (PatientSummary $patient) => $patient->id, $output->patients),
        );

        return $output;
    }

    private function search(string $term): SearchPatientsOutput
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MINIMUM_LENGTH) {
            throw new SearchTermTooShort(self::MINIMUM_LENGTH);
        }

        $nam = $this->asNam($term);

        // Un NAM complet désigne un seul dossier : on le cherche par
        // son empreinte, jamais en comparant des noms.
        if ($nam !== null) {
            $patient = $this->patients->findByNam($nam);

            return new SearchPatientsOutput(
                $patient === null ? [] : [PatientSummary::fromPatient($patient)],
                exactMatch: $patient !== null,
            );
        }

        $found = $this->patients->searchByName($term, self::MAXIMUM_RESULTS);

        return new SearchPatientsOutput(
            array_map(fn (Patient $patient) => PatientSummary::fromPatient($patient), $found),
            exactMatch: false,
        );
    }

    private function asNam(string $term): ?Nam
    {
        try {
            return Nam::fromString($term);
        } catch (InvalidNam) {
            return null;
        }
    }
}
