<?php

namespace App\Features\Triage\Infrastructure\Persistence;

use App\Features\Triage\Application\Ports\TriageHistory;
use App\Features\Triage\Application\TriageHistory\PastTriage;
use App\Features\Triage\Application\TriageHistory\PatientIdentity;
use App\Features\Triage\Application\TriageHistory\TriageHistoryPage;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\TriageStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DatabaseTriageHistory implements TriageHistory
{
    public function patient(string $patientId): ?PatientIdentity
    {
        $row = DB::table('patients')->where('id', $patientId)->first(['id', 'last_name', 'first_name']);

        return $row === null
            ? null
            : new PatientIdentity((string) $row->id, (string) $row->last_name, (string) $row->first_name);
    }

    public function belongsToPatient(string $triageId, string $patientId): bool
    {
        return DB::table('triages')->where('id', $triageId)->where('patient_id', $patientId)->exists();
    }

    public function page(string $patientId, ?string $beforeTriageId, int $page, int $perPage): TriageHistoryPage
    {
        $query = DB::table('triages')
            ->where('triages.patient_id', $patientId)
            ->where('triages.status', TriageStatus::TakenInCharge->value);

        if ($beforeTriageId !== null) {
            $this->keepOnlyBefore($query, $beforeTriageId);
        }

        $total = $query->count();

        $triages = $query
            ->join('users', 'users.id', '=', 'triages.nurse_id')
            ->orderByDesc('triages.recorded_at')
            // À la même seconde, l'identifiant garde un ordre stable : aucun
            // triage n'est répété ni oublié d'une page à l'autre.
            ->orderByDesc('triages.id')
            ->forPage($page, $perPage)
            ->get(['triages.id', 'triages.recorded_at', 'triages.priority', 'users.name as nurse_name'])
            ->map(fn (object $row) => new PastTriage(
                triageId: (string) $row->id,
                recordedAt: CarbonImmutable::parse((string) $row->recorded_at)->toDateTimeImmutable(),
                priority: Priority::from((int) $row->priority),
                nurseName: (string) $row->nurse_name,
            ))
            ->all();

        return new TriageHistoryPage(array_values($triages), $total);
    }

    /**
     * Suit exactement l'ordre d'affichage (date, puis identifiant).
     */
    private function keepOnlyBefore(Builder $query, string $triageId): void
    {
        $recordedAt = DB::table('triages')->where('id', $triageId)->value('recorded_at');

        $query->where(fn (Builder $before) => $before
            ->where('triages.recorded_at', '<', $recordedAt)
            ->orWhere(fn (Builder $sameSecond) => $sameSecond
                ->where('triages.recorded_at', $recordedAt)
                ->where('triages.id', '<', $triageId)));
    }
}
