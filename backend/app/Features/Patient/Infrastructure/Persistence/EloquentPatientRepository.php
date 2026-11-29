<?php

namespace App\Features\Patient\Infrastructure\Persistence;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;
use Illuminate\Database\UniqueConstraintViolationException;
use LogicException;

final readonly class EloquentPatientRepository implements PatientRepository
{
    public function __construct(private NamFingerprint $fingerprint) {}

    public function findByNam(Nam $nam): ?Patient
    {
        $model = PatientModel::query()
            ->where('nam_fingerprint', $this->fingerprint->of($nam))
            ->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function add(Patient $patient): void
    {
        try {
            PatientModel::query()->create([
                'id' => $patient->id()->value(),
                'last_name' => $patient->lastName(),
                'first_name' => $patient->firstName(),
                'birth_date' => $patient->birthDate()->format('Y-m-d'),
                'nam_encrypted' => $patient->nam()->value(),
                'nam_fingerprint' => $this->fingerprint->of($patient->nam()),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Deux enregistrements simultanés du même NAM : la contrainte
            // d'unicité a tranché, on propose le dossier créé par l'autre.
            throw new PatientAlreadyRegistered(
                $this->findByNam($patient->nam()) ?? throw new LogicException('Dossier introuvable après un doublon.'),
            );
        }
    }

    private function toDomain(PatientModel $model): Patient
    {
        return Patient::reconstitute(
            PatientId::fromString($model->id),
            $model->last_name,
            $model->first_name,
            $model->birth_date->toDateTimeImmutable(),
            Nam::fromString($model->nam_encrypted),
        );
    }
}
