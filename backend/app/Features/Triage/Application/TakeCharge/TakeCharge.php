<?php

namespace App\Features\Triage\Application\TakeCharge;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Shared\Application\Clock;
use App\Features\Shared\Application\Transaction;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Exceptions\PatientAlreadyTakenInCharge;
use App\Features\Triage\Domain\Exceptions\TriageNotValidated;

final readonly class TakeCharge
{
    public function __construct(
        private TriageRepository $triages,
        private Clock $clock,
        private AuditLog $audit,
        private Transaction $transaction,
    ) {}

    /**
     * @throws TriageNotFound
     * @throws TriageNotValidated
     * @throws PatientAlreadyTakenInCharge
     */
    public function __invoke(string $triageId, int $doctorId): TriageOutput
    {
        $triage = $this->triages->findById($triageId) ?? throw new TriageNotFound;

        $taken = $triage->takeCharge($doctorId, $this->clock->now());

        $this->transaction->run(function () use ($taken) {
            // Un collègue a pu prendre le patient depuis la lecture : c'est
            // l'écriture, atomique, qui décide.
            if (! $this->triages->claim($taken)) {
                throw new PatientAlreadyTakenInCharge;
            }

            $this->audit->record(AuditAction::PatientTakenInCharge, $taken->patientId());
        });

        return TriageOutput::fromTriage($taken);
    }
}
