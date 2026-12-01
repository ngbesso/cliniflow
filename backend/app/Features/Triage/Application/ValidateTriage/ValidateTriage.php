<?php

namespace App\Features\Triage\Application\ValidateTriage;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Shared\Application\Clock;
use App\Features\Shared\Application\Transaction;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;

final readonly class ValidateTriage
{
    public function __construct(
        private TriageRepository $triages,
        private Clock $clock,
        private AuditLog $audit,
        private Transaction $transaction,
    ) {}

    /**
     * @throws TriageNotFound
     * @throws TriageAlreadyValidated
     */
    public function __invoke(string $triageId, int $nurseId): TriageOutput
    {
        $triage = $this->triages->findById($triageId) ?? throw new TriageNotFound;

        $validated = $triage->validate($nurseId, $this->clock->now());

        $this->transaction->run(function () use ($validated) {
            $this->triages->save($validated);
            $this->audit->record(AuditAction::TriageValidated, $validated->patientId());
        });

        return TriageOutput::fromTriage($validated);
    }
}
