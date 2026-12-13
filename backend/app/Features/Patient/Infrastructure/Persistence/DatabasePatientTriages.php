<?php

namespace App\Features\Patient\Infrastructure\Persistence;

use App\Features\Patient\Application\Ports\PatientTriages;
use App\Features\Patient\Application\ViewPatientRecord\CurrentTriage;
use App\Features\Patient\Application\ViewPatientRecord\PastTriage;
use App\Features\Patient\Application\ViewPatientRecord\PastTriages;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\TriageStatus;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DatabasePatientTriages implements PatientTriages
{
    public function latest(string $patientId): ?CurrentTriage
    {
        $row = DB::table('triages')
            ->join('users as nurses', 'nurses.id', '=', 'triages.nurse_id')
            ->leftJoin('users as doctors', 'doctors.id', '=', 'triages.taken_in_charge_by')
            ->where('triages.patient_id', $patientId)
            // Même ordre que l'historique des triages : date, puis identifiant.
            ->orderByDesc('triages.recorded_at')
            ->orderByDesc('triages.id')
            ->first([
                'triages.*',
                'nurses.name as nurse_name',
                'doctors.name as doctor_name',
            ]);

        if ($row === null) {
            return null;
        }

        $priority = Priority::from((int) $row->priority);

        return new CurrentTriage(
            id: (string) $row->id,
            status: (string) $row->status,
            priority: $priority->value,
            priorityLabel: $priority->label(),
            reasons: $this->strings((string) $row->reasons),
            vitals: [
                'spo2' => (int) $row->spo2,
                'heartRate' => (int) $row->heart_rate,
                'respiratoryRate' => (int) $row->respiratory_rate,
                'systolicBloodPressure' => (int) $row->systolic_blood_pressure,
                'temperature' => ((int) $row->temperature_tenths) / 10,
                'pain' => (int) $row->pain,
                'consciousness' => (string) $row->consciousness,
            ],
            symptoms: $this->strings((string) $row->symptoms),
            recordedAt: $this->date($row->recorded_at),
            nurseName: (string) $row->nurse_name,
            validatedAt: $row->validated_at === null ? null : $this->date($row->validated_at),
            takenInChargeAt: $row->taken_in_charge_at === null ? null : $this->date($row->taken_in_charge_at),
            doctorName: $row->doctor_name === null ? null : (string) $row->doctor_name,
        );
    }

    public function before(string $patientId, string $triageId, int $limit): PastTriages
    {
        $recordedAt = DB::table('triages')->where('id', $triageId)->value('recorded_at');

        $query = DB::table('triages')
            ->where('triages.patient_id', $patientId)
            ->where('triages.status', TriageStatus::TakenInCharge->value)
            ->where(fn (Builder $before) => $before
                ->where('triages.recorded_at', '<', $recordedAt)
                ->orWhere(fn (Builder $sameSecond) => $sameSecond
                    ->where('triages.recorded_at', $recordedAt)
                    ->where('triages.id', '<', $triageId)));

        $total = $query->count();

        $triages = $query
            ->join('users', 'users.id', '=', 'triages.nurse_id')
            ->orderByDesc('triages.recorded_at')
            ->orderByDesc('triages.id')
            ->limit($limit)
            ->get(['triages.id', 'triages.recorded_at', 'triages.priority', 'users.name as nurse_name'])
            ->map(function (object $row) {
                $priority = Priority::from((int) $row->priority);

                return new PastTriage(
                    id: (string) $row->id,
                    recordedAt: $this->date($row->recorded_at),
                    priority: $priority->value,
                    priorityLabel: $priority->label(),
                    nurseName: (string) $row->nurse_name,
                );
            })
            ->all();

        return new PastTriages(array_values($triages), $total);
    }

    private function date(mixed $value): DateTimeImmutable
    {
        return CarbonImmutable::parse((string) $value)->toDateTimeImmutable();
    }

    /**
     * @return list<string>
     */
    private function strings(string $json): array
    {
        $values = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return array_values(array_map(strval(...), is_array($values) ? $values : []));
    }
}
