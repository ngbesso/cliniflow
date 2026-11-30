<?php

namespace App\Features\Triage\Infrastructure\Persistence;

use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Domain\Consciousness;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\PriorityAssessment;
use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use App\Features\Triage\Domain\TriageStatus;
use App\Features\Triage\Domain\VitalSigns;
use Illuminate\Support\Facades\DB;

final class EloquentTriageRepository implements TriageRepository
{
    public function findInProgressForPatient(string $patientId): ?Triage
    {
        $model = TriageModel::query()
            ->where('patient_id', $patientId)
            ->where('status', TriageStatus::InProgress->value)
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function add(Triage $triage): void
    {
        DB::transaction(function () use ($triage) {
            // Verrou sur la ligne du patient : deux infirmières qui trient le
            // même patient au même moment passent l'une après l'autre, et la
            // seconde voit le triage de la première.
            DB::table('patients')->where('id', $triage->patientId())->lockForUpdate()->first();

            $existing = $this->findInProgressForPatient($triage->patientId());
            if ($existing !== null) {
                throw new TriageAlreadyInProgress($existing);
            }

            $vitals = $triage->vitals();

            TriageModel::query()->create([
                'id' => $triage->id()->value(),
                'patient_id' => $triage->patientId(),
                'nurse_id' => $triage->nurseId(),
                'spo2' => $vitals->spo2(),
                'heart_rate' => $vitals->heartRate(),
                'respiratory_rate' => $vitals->respiratoryRate(),
                'systolic_blood_pressure' => $vitals->systolicBloodPressure(),
                'temperature_tenths' => $vitals->temperatureTenths(),
                'pain' => $vitals->pain(),
                'consciousness' => $vitals->consciousness()->value,
                'symptoms' => array_map(fn (Symptom $symptom) => $symptom->value, $triage->symptoms()),
                'priority' => $triage->priority()->value,
                'reasons' => $triage->assessment()->reasons,
                'status' => $triage->status()->value,
                'recorded_at' => $triage->recordedAt(),
            ]);
        });
    }

    private function toDomain(TriageModel $model): Triage
    {
        return Triage::reconstitute(
            TriageId::fromString($model->id),
            $model->patient_id,
            $model->nurse_id,
            VitalSigns::create(
                spo2: $model->spo2,
                heartRate: $model->heart_rate,
                respiratoryRate: $model->respiratory_rate,
                systolicBloodPressure: $model->systolic_blood_pressure,
                temperature: $model->temperature_tenths / 10,
                pain: $model->pain,
                consciousness: Consciousness::from($model->consciousness),
            ),
            array_map(fn (string $code) => Symptom::from($code), $model->symptoms),
            new PriorityAssessment(Priority::from($model->priority), $model->reasons),
            TriageStatus::from($model->status),
            $model->recorded_at->toDateTimeImmutable(),
        );
    }
}
