<?php

namespace App\Features\Triage\Infrastructure\Persistence;

use App\Features\Triage\Application\Ports\WaitingQueue;
use App\Features\Triage\Application\WaitingQueue\QueueEntry;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\TriageStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Lit la file en une seule requête : triages validés et identité des
 * patients. L'ordre s'appuie sur l'index triages_queue_index.
 */
final class DatabaseWaitingQueue implements WaitingQueue
{
    public function entries(): array
    {
        return array_values(DB::table('triages')
            ->join('patients', 'patients.id', '=', 'triages.patient_id')
            ->where('triages.status', TriageStatus::Validated->value)
            ->orderBy('triages.priority')
            ->orderBy('triages.validated_at')
            // Deux validations à la même seconde : l'identifiant départage,
            // pour un ordre stable d'un rafraîchissement à l'autre.
            ->orderBy('triages.id')
            ->get([
                'triages.id as triage_id',
                'triages.patient_id',
                'triages.priority',
                'triages.validated_at',
                'patients.last_name',
                'patients.first_name',
                'patients.birth_date',
            ])
            ->map(fn (object $row) => new QueueEntry(
                triageId: (string) $row->triage_id,
                patientId: (string) $row->patient_id,
                lastName: (string) $row->last_name,
                firstName: (string) $row->first_name,
                birthDate: CarbonImmutable::parse((string) $row->birth_date)->toDateTimeImmutable(),
                priority: Priority::from((int) $row->priority),
                validatedAt: CarbonImmutable::parse((string) $row->validated_at)->toDateTimeImmutable(),
            ))
            ->all());
    }
}
