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

    public function findById(PatientId $id): ?Patient
    {
        $model = PatientModel::query()->find($id->value());

        return $model === null ? null : $this->toDomain($model);
    }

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
                'search_name' => SearchName::of($patient->lastName(), $patient->firstName()),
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

    public function searchByName(string $term, int $limit): array
    {
        $query = PatientModel::query();

        foreach (explode(' ', SearchName::normalize($term)) as $word) {
            // « ! » comme caractère d'échappement : % et _ restent de simples
            // caractères, avec la même syntaxe sous MySQL et SQLite.
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word);
            $query->whereRaw("search_name LIKE ? ESCAPE '!'", ["%{$escaped}%"]);
        }

        return array_values($query->orderBy('search_name')
            ->limit($limit)
            ->get()
            ->map(fn (PatientModel $model) => $this->toDomain($model))
            ->all());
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
