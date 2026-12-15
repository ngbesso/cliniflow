<?php

namespace App\Features\Lab\Application\ImportLabResults;

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Application\Ports\LabPatients;
use App\Features\Lab\Application\Ports\LabResultRepository;
use App\Features\Lab\Application\Ports\PendingLabResults;
use DateTimeImmutable;

/**
 * Importe les résultats du DME et les rattache au dossier dont le NAM
 * correspond. Relancer l'import ne crée jamais de doublon.
 *
 * Un résultat sans dossier au même NAM est mis de côté, sans bloquer les
 * autres. À chaque import, les résultats mis de côté sont réessayés : ils
 * rejoignent leur dossier dès qu'il existe.
 */
final readonly class ImportLabResults
{
    public function __construct(
        private EmrGateway $emr,
        private LabPatients $patients,
        private LabResultRepository $results,
        private PendingLabResults $pending,
    ) {}

    /**
     * @throws EmrUnavailable rien n'est importé ni rattaché
     */
    public function __invoke(?DateTimeImmutable $since = null): ImportReport
    {
        // Lu en premier : si le DME est indisponible, rien ne change.
        $fromEmr = $this->emr->resultsUpdatedSince($since);

        $attached = 0;
        foreach ($this->pending->all() as $pending) {
            $patientId = $this->patients->idByNam($pending->result->patientNam);

            if ($patientId !== null) {
                $this->results->store($pending->result, $patientId);
                $this->pending->remove($pending->result->externalId);
                $attached++;
            }
        }

        $outcomes = [StoreOutcome::Created->name => 0, StoreOutcome::Updated->name => 0, StoreOutcome::Unchanged->name => 0];
        $setAside = [];

        // Chaque résultat est enregistré seul : un échec n'annule pas les
        // précédents, et le relancer ne les duplique pas.
        foreach ($fromEmr as $result) {
            $patientId = $this->patients->idByNam($result->patientNam);

            if ($patientId === null) {
                $this->pending->setAside($result);
                $setAside[] = $result->externalId;

                continue;
            }

            $outcomes[$this->results->store($result, $patientId)->name]++;
            // Le DME a pu corriger le NAM d'un résultat mis de côté.
            $this->pending->remove($result->externalId);
        }

        return new ImportReport(
            created: $outcomes[StoreOutcome::Created->name],
            updated: $outcomes[StoreOutcome::Updated->name],
            unchanged: $outcomes[StoreOutcome::Unchanged->name],
            setAside: $setAside,
            attached: $attached,
        );
    }
}
