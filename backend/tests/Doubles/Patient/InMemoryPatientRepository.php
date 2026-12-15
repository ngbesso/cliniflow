<?php

namespace Tests\Doubles\Patient;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;
use Illuminate\Support\Str;

final class InMemoryPatientRepository implements PatientRepository
{
    /** @var array<string, Patient> */
    private array $patients = [];

    public function findById(PatientId $id): ?Patient
    {
        return $this->patients[$id->value()] ?? null;
    }

    public function findByNam(Nam $nam): ?Patient
    {
        foreach ($this->patients as $patient) {
            if ($patient->nam()->equals($nam)) {
                return $patient;
            }
        }

        return null;
    }

    public function add(Patient $patient): void
    {
        $existing = $this->findByNam($patient->nam());

        if ($existing !== null) {
            throw new PatientAlreadyRegistered($existing);
        }

        $this->patients[$patient->id()->value()] = $patient;
    }

    public function searchByName(string $term, int $limit): array
    {
        $words = explode(' ', $this->normalize($term));

        $found = array_filter($this->patients, function (Patient $patient) use ($words) {
            $name = $this->normalize("{$patient->lastName()} {$patient->firstName()}");

            foreach ($words as $word) {
                if (! str_contains($name, $word)) {
                    return false;
                }
            }

            return true;
        });

        usort($found, fn (Patient $a, Patient $b) => strcmp(
            $this->normalize("{$a->lastName()} {$a->firstName()}"),
            $this->normalize("{$b->lastName()} {$b->firstName()}"),
        ));

        return array_slice($found, 0, $limit);
    }

    private function normalize(string $text): string
    {
        return Str::of($text)->ascii()->lower()->squish()->toString();
    }

    public function count(): int
    {
        return count($this->patients);
    }
}
