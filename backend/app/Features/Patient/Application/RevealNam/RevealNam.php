<?php

namespace App\Features\Patient\Application\RevealNam;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Patient\Application\Exceptions\PatientNotFound;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\PatientId;

/**
 * Affiche le NAM en clair, à la demande explicite du médecin. Chaque
 * révélation laisse sa propre trace dans le journal.
 */
final readonly class RevealNam
{
    public function __construct(
        private PatientRepository $patients,
        private AuditLog $audit,
    ) {}

    /**
     * @throws PatientNotFound
     */
    public function __invoke(string $patientId): string
    {
        $patient = $this->patients->findById(PatientId::fromString($patientId)) ?? throw new PatientNotFound;

        $this->audit->record(AuditAction::PatientNamRevealed, $patient->id()->value());

        return $patient->nam()->value();
    }
}
