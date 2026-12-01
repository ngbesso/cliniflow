<?php

namespace Tests\Doubles\Triage;

use App\Features\Triage\Application\Ports\TriageHistory;
use App\Features\Triage\Application\TriageHistory\PastTriage;
use App\Features\Triage\Application\TriageHistory\PatientIdentity;
use App\Features\Triage\Application\TriageHistory\TriageHistoryPage;

/**
 * Historique d'un seul patient, déjà trié du plus récent au plus ancien.
 */
final readonly class InMemoryTriageHistory implements TriageHistory
{
    /**
     * @param  list<PastTriage>  $triages
     */
    public function __construct(private PatientIdentity $patient, private array $triages = []) {}

    public function patient(string $patientId): ?PatientIdentity
    {
        return $this->patient->id === $patientId ? $this->patient : null;
    }

    public function belongsToPatient(string $triageId, string $patientId): bool
    {
        return $this->patient->id === $patientId
            && in_array($triageId, array_column($this->triages, 'triageId'), true);
    }

    public function page(string $patientId, ?string $beforeTriageId, int $page, int $perPage): TriageHistoryPage
    {
        $triages = $this->triages;

        if ($beforeTriageId !== null) {
            $position = array_search($beforeTriageId, array_column($triages, 'triageId'), true);
            $triages = array_slice($triages, (int) $position + 1);
        }

        return new TriageHistoryPage(
            array_slice($triages, ($page - 1) * $perPage, $perPage),
            count($triages),
        );
    }
}
