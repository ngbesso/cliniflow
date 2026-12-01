<?php

namespace App\Features\Triage\Application\RecordTriage;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Shared\Application\Clock;
use App\Features\Shared\Application\Transaction;
use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Ports\PatientDirectory;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;

final readonly class RecordTriage
{
    public function __construct(
        private TriageRepository $triages,
        private PatientDirectory $patients,
        private Clock $clock,
        private AuditLog $audit,
        private Transaction $transaction,
    ) {}

    /**
     * @throws PatientNotFound
     * @throws InvalidVitalSign
     * @throws TriageAlreadyInProgress
     */
    public function __invoke(RecordTriageInput $input): TriageOutput
    {
        try {
            return $this->record($input);
        } catch (TriageAlreadyInProgress $conflict) {
            // La réponse montre le triage existant : c'est un accès au
            // dossier. On le journalise ici, car la transaction du nouveau
            // triage a pu être annulée.
            $this->audit->record(AuditAction::TriageViewed, $conflict->existing->patientId());

            throw $conflict;
        }
    }

    private function record(RecordTriageInput $input): TriageOutput
    {
        if (! $this->patients->exists($input->patientId)) {
            throw new PatientNotFound;
        }

        $vitals = $input->measurement->vitals();
        $symptoms = $input->measurement->symptoms();

        $existing = $this->triages->findOpenForPatient($input->patientId);
        if ($existing !== null) {
            throw new TriageAlreadyInProgress($existing);
        }

        $triage = Triage::record(
            TriageId::generate(),
            $input->patientId,
            $input->nurseId,
            $vitals,
            $symptoms,
            $this->clock->now(),
        );

        $this->transaction->run(function () use ($triage) {
            $this->triages->add($triage);
            $this->audit->record(AuditAction::TriageRecorded, $triage->patientId());
        });

        return TriageOutput::fromTriage($triage);
    }
}
