<?php

namespace App\Features\Triage\Infrastructure\Persistence;

use App\Features\Triage\Application\DoctorPatients\DoctorPatientEntry;
use App\Features\Triage\Application\Ports\DoctorPatients;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\TriageStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class DatabaseDoctorPatients implements DoctorPatients
{
    public function ofDoctor(int $doctorId): array
    {
        return array_values(DB::table('triages')
            ->join('patients', 'patients.id', '=', 'triages.patient_id')
            ->where('triages.taken_in_charge_by', $doctorId)
            ->where('triages.status', TriageStatus::TakenInCharge->value)
            ->orderBy('triages.priority')
            ->orderBy('triages.taken_in_charge_at')
            ->orderBy('triages.id')
            ->get([
                'triages.id as triage_id',
                'triages.patient_id',
                'triages.priority',
                'triages.taken_in_charge_at',
                'patients.last_name',
                'patients.first_name',
                'patients.birth_date',
            ])
            ->map(fn (object $row) => new DoctorPatientEntry(
                triageId: (string) $row->triage_id,
                patientId: (string) $row->patient_id,
                lastName: (string) $row->last_name,
                firstName: (string) $row->first_name,
                birthDate: CarbonImmutable::parse((string) $row->birth_date)->toDateTimeImmutable(),
                priority: Priority::from((int) $row->priority),
                takenInChargeAt: CarbonImmutable::parse((string) $row->taken_in_charge_at)->toDateTimeImmutable(),
            ))
            ->all());
    }
}
