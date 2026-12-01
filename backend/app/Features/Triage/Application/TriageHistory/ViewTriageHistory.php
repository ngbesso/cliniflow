<?php

namespace App\Features\Triage\Application\TriageHistory;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\Ports\TriageHistory;

final readonly class ViewTriageHistory
{
    public const int PER_PAGE = 10;

    public function __construct(
        private TriageHistory $history,
        private AuditLog $audit,
    ) {}

    /**
     * @param  string|null  $beforeTriageId  triage de la visite en cours : on
     *                                       ne renvoie que ceux qui le précèdent
     *
     * @throws PatientNotFound
     * @throws TriageNotFound si la référence n'est pas un triage de ce patient
     */
    public function __invoke(string $patientId, ?string $beforeTriageId = null, int $page = 1): TriageHistoryOutput
    {
        $patient = $this->history->patient($patientId) ?? throw new PatientNotFound;

        if ($beforeTriageId !== null && ! $this->history->belongsToPatient($beforeTriageId, $patientId)) {
            throw new TriageNotFound;
        }

        $result = $this->history->page($patientId, $beforeTriageId, $page, self::PER_PAGE);

        // Avant de renvoyer les données : si l'audit échoue, rien n'est montré.
        $this->audit->record(AuditAction::TriageHistoryViewed, $patient->id);

        return new TriageHistoryOutput(
            patient: $patient,
            triages: $result->triages,
            page: $page,
            lastPage: max(1, (int) ceil($result->total / self::PER_PAGE)),
            perPage: self::PER_PAGE,
            total: $result->total,
        );
    }
}
