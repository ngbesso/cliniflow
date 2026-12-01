<?php

namespace App\Features\Triage\Infrastructure\Persistence;

use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Domain\Consciousness;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\PriorityAssessment;
use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use App\Features\Triage\Domain\TriageMeasurement;
use App\Features\Triage\Domain\TriageStatus;
use App\Features\Triage\Domain\VitalSigns;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class EloquentTriageRepository implements TriageRepository
{
    private const string HISTORY_TABLE = 'triage_measurements';

    public function findOpenForPatient(string $patientId): ?Triage
    {
        $model = TriageModel::query()
            ->where('patient_id', $patientId)
            ->whereIn('status', [TriageStatus::InProgress->value, TriageStatus::Validated->value])
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function findWaiting(): array
    {
        return array_values(TriageModel::query()
            ->where('status', TriageStatus::Validated->value)
            ->orderBy('priority')
            ->orderBy('validated_at')
            ->orderBy('id')
            ->get()
            ->map(fn (TriageModel $model) => $this->toDomain($model))
            ->all());
    }

    public function findById(string $triageId): ?Triage
    {
        $model = TriageModel::query()->find($triageId);

        return $model === null ? null : $this->toDomain($model);
    }

    public function add(Triage $triage): void
    {
        DB::transaction(function () use ($triage) {
            // Verrou sur la ligne du patient : deux infirmières qui trient le
            // même patient au même moment passent l'une après l'autre, et la
            // seconde voit le triage de la première.
            DB::table('patients')->where('id', $triage->patientId())->lockForUpdate()->first();

            $existing = $this->findOpenForPatient($triage->patientId());
            if ($existing !== null) {
                throw new TriageAlreadyInProgress($existing);
            }

            TriageModel::query()->create([
                'id' => $triage->id()->value(),
                'patient_id' => $triage->patientId(),
                'nurse_id' => $triage->nurseId(),
                'status' => $triage->status()->value,
                'recorded_at' => $triage->recordedAt(),
                ...$this->measurementColumns($triage->currentMeasurement()),
            ]);
        });
    }

    public function save(Triage $triage): void
    {
        DB::transaction(function () use ($triage) {
            // Le triage a pu être validé, ou le patient pris en charge, depuis
            // la lecture : sans ce contrôle sous verrou, on écraserait le
            // nouveau statut et le patient pourrait revenir dans la file.
            $status = DB::table('triages')->where('id', $triage->id()->value())->lockForUpdate()->value('status');

            if ($status !== TriageStatus::InProgress->value) {
                throw $triage->isInProgress()
                    ? TriageAlreadyValidated::cannotBeModified()
                    : TriageAlreadyValidated::cannotBeValidatedTwice();
            }

            TriageModel::query()->whereKey($triage->id()->value())->update([
                'status' => $triage->status()->value,
                'validated_by' => $triage->validatedBy(),
                'validated_at' => $triage->validatedAt(),
                ...$this->measurementColumns($triage->currentMeasurement()),
            ]);

            // L'historique ne fait que s'allonger : on n'écrit que les
            // mesures qui ne sont pas encore en base.
            $saved = DB::table(self::HISTORY_TABLE)->where('triage_id', $triage->id()->value())->count();

            foreach (array_slice($triage->history(), $saved, preserve_keys: true) as $position => $measurement) {
                DB::table(self::HISTORY_TABLE)->insert([
                    'triage_id' => $triage->id()->value(),
                    'position' => $position,
                    ...$this->measurementColumns($measurement, json: true),
                ]);
            }
        });
    }

    public function claim(Triage $triage): bool
    {
        // Une seule requête qui vérifie et modifie à la fois : la base traite
        // les deux médecins l'un après l'autre, et le second ne trouve plus
        // de ligne « validated ».
        $updated = TriageModel::query()
            ->whereKey($triage->id()->value())
            ->where('status', TriageStatus::Validated->value)
            ->update([
                'status' => $triage->status()->value,
                'taken_in_charge_by' => $triage->takenInChargeBy(),
                'taken_in_charge_at' => $triage->takenInChargeAt(),
            ]);

        return $updated === 1;
    }

    /**
     * @return array<string, mixed>
     */
    private function measurementColumns(TriageMeasurement $measurement, bool $json = false): array
    {
        $vitals = $measurement->vitals;
        $symptoms = array_map(fn (Symptom $symptom) => $symptom->value, $measurement->symptoms);

        return [
            'spo2' => $vitals->spo2(),
            'heart_rate' => $vitals->heartRate(),
            'respiratory_rate' => $vitals->respiratoryRate(),
            'systolic_blood_pressure' => $vitals->systolicBloodPressure(),
            'temperature_tenths' => $vitals->temperatureTenths(),
            'pain' => $vitals->pain(),
            'consciousness' => $vitals->consciousness()->value,
            // Le modèle Eloquent encode le JSON lui-même ; une insertion
            // directe en base doit le faire à la main.
            'symptoms' => $json ? json_encode($symptoms, JSON_THROW_ON_ERROR) : $symptoms,
            'priority' => $measurement->assessment->priority->value,
            'reasons' => $json ? json_encode($measurement->assessment->reasons, JSON_THROW_ON_ERROR) : $measurement->assessment->reasons,
            'measured_by' => $measurement->measuredBy,
            'measured_at' => $measurement->measuredAt,
        ];
    }

    private function toDomain(TriageModel $model): Triage
    {
        $current = $this->measurement(
            row: $model->getAttributes(),
            symptoms: $model->symptoms,
            reasons: $model->reasons,
            measuredBy: $model->measured_by ?? $model->nurse_id,
            measuredAt: ($model->measured_at ?? $model->recorded_at)->toDateTimeImmutable(),
        );

        $history = DB::table(self::HISTORY_TABLE)
            ->where('triage_id', $model->id)
            ->orderBy('position')
            ->get()
            ->map(function (object $row) {
                $columns = (array) $row;

                /** @var list<string> $symptoms */
                $symptoms = json_decode((string) $columns['symptoms'], true, flags: JSON_THROW_ON_ERROR);
                /** @var list<string> $reasons */
                $reasons = json_decode((string) $columns['reasons'], true, flags: JSON_THROW_ON_ERROR);

                return $this->measurement(
                    $columns,
                    $symptoms,
                    $reasons,
                    (int) $columns['measured_by'],
                    CarbonImmutable::parse((string) $columns['measured_at'])->toDateTimeImmutable(),
                );
            })
            ->values()
            ->all();

        return Triage::reconstitute(
            TriageId::fromString($model->id),
            $model->patient_id,
            $model->nurse_id,
            $current,
            array_values($history),
            TriageStatus::from($model->status),
            $model->recorded_at->toDateTimeImmutable(),
            $model->validated_by,
            $model->validated_at?->toDateTimeImmutable(),
            $model->taken_in_charge_by,
            $model->taken_in_charge_at?->toDateTimeImmutable(),
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $symptoms
     * @param  list<string>  $reasons
     */
    private function measurement(array $row, array $symptoms, array $reasons, int $measuredBy, \DateTimeImmutable $measuredAt): TriageMeasurement
    {
        return new TriageMeasurement(
            VitalSigns::create(
                spo2: (int) $row['spo2'],
                heartRate: (int) $row['heart_rate'],
                respiratoryRate: (int) $row['respiratory_rate'],
                systolicBloodPressure: (int) $row['systolic_blood_pressure'],
                temperature: ((int) $row['temperature_tenths']) / 10,
                pain: (int) $row['pain'],
                consciousness: Consciousness::from((string) $row['consciousness']),
            ),
            array_map(fn (string $code) => Symptom::from($code), $symptoms),
            new PriorityAssessment(Priority::from((int) $row['priority']), $reasons),
            $measuredBy,
            $measuredAt,
        );
    }
}
