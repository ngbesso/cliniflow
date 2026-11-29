<?php

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;
use Illuminate\Support\Facades\DB;

function patientWithNam(string $nam): Patient
{
    return Patient::register(
        PatientId::generate(),
        'Tremblay',
        'Julie',
        new DateTimeImmutable('1985-12-01'),
        Nam::fromString($nam),
        new DateTimeImmutable('2026-11-29'),
    );
}

beforeEach(function () {
    $this->repository = app(PatientRepository::class);
});

it('saves a patient and finds it again by NAM', function () {
    $patient = patientWithNam('TREJ85120112');

    $this->repository->add($patient);

    $found = $this->repository->findByNam(Nam::fromString('TREJ85120112'));

    expect($found)->not->toBeNull()
        ->and($found->id()->value())->toBe($patient->id()->value())
        ->and($found->lastName())->toBe('Tremblay')
        ->and($found->firstName())->toBe('Julie')
        ->and($found->birthDate()->format('Y-m-d'))->toBe('1985-12-01')
        ->and($found->nam()->value())->toBe('TREJ85120112');
});

it('returns null for an unknown NAM', function () {
    expect($this->repository->findByNam(Nam::fromString('TREJ85120112')))->toBeNull();
});

it('never stores the NAM in clear text', function () {
    $this->repository->add(patientWithNam('TREJ85120112'));

    $row = (array) DB::table('patients')->first();

    expect(implode('|', array_map('strval', $row)))->not->toContain('TREJ85120112')
        ->and($row['nam_fingerprint'])->toHaveLength(64);
});

it('refuses a second record with the same NAM at the database level', function () {
    $first = patientWithNam('TREJ85120112');
    $this->repository->add($first);

    expect(fn () => $this->repository->add(patientWithNam('TREJ85120112')))
        ->toThrow(function (PatientAlreadyRegistered $exception) use ($first) {
            expect($exception->existing->id()->value())->toBe($first->id()->value());
        });

    expect(DB::table('patients')->count())->toBe(1);
});
