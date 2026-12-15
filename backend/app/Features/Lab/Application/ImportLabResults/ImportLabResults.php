<?php

namespace App\Features\Lab\Application\ImportLabResults;

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Application\Ports\LabPatients;
use App\Features\Lab\Application\Ports\LabResultRepository;
use DateTimeImmutable;

/**
 * Importe les résultats du DME et les rattache au dossier dont le NAM
 * correspond. Relancer l'import ne crée jamais de doublon.
 */
final readonly class ImportLabResults
{
    public function __construct(
        private EmrGateway $emr,
        private LabPatients $patients,
        private LabResultRepository $results,
    ) {}

    /**
     * @throws EmrUnavailable rien n'est importé
     */
    public function __invoke(?DateTimeImmutable $since = null): ImportReport
    {
        $outcomes = [StoreOutcome::Created->name => 0, StoreOutcome::Updated->name => 0, StoreOutcome::Unchanged->name => 0];
        $unmatched = [];

        // Chaque résultat est enregistré seul : un échec n'annule pas les
        // précédents, et le relancer ne les duplique pas.
        foreach ($this->emr->resultsUpdatedSince($since) as $result) {
            $patientId = $this->patients->idByNam($result->patientNam);

            if ($patientId === null) {
                // Mis de côté, sans bloquer les autres (à rapprocher : LAB-1c).
                $unmatched[] = $result->externalId;

                continue;
            }

            $outcomes[$this->results->store($result, $patientId)->name]++;
        }

        return new ImportReport(
            created: $outcomes[StoreOutcome::Created->name],
            updated: $outcomes[StoreOutcome::Updated->name],
            unchanged: $outcomes[StoreOutcome::Unchanged->name],
            unmatched: $unmatched,
        );
    }
}
