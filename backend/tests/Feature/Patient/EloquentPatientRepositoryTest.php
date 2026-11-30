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

function patientNamed(string $lastName, string $firstName, string $nam): Patient
{
    return Patient::register(
        PatientId::generate(),
        $lastName,
        $firstName,
        new DateTimeImmutable('1985-12-01'),
        Nam::fromString($nam),
        new DateTimeImmutable('2026-11-30'),
    );
}

it('searches by name without caring about accents or case, sorted by name', function () {
    $this->repository->add(patientNamed('Tremblay', 'Hélène', 'TREH85120112'));
    $this->repository->add(patientNamed('Bérubé', 'Hélène', 'BERH85120112'));
    $this->repository->add(patientNamed('Roy', 'Marc', 'ROYM85120112'));

    $found = $this->repository->searchByName('HELENE', 20);

    expect(array_map(fn (Patient $p) => $p->lastName(), $found))->toBe(['Bérubé', 'Tremblay']);
});

it('requires every word to match', function () {
    $this->repository->add(patientNamed('Tremblay', 'Julie', 'TREJ85120112'));
    $this->repository->add(patientNamed('Tremblay', 'Marc', 'TREM85120112'));

    expect($this->repository->searchByName('tremblay jul', 20))->toHaveCount(1);
});

it('treats % and _ as plain characters', function () {
    $this->repository->add(patientNamed('Tremblay', 'Julie', 'TREJ85120112'));
    $this->repository->add(patientNamed('Pour_cent', 'Marc', 'POUM85120112'));

    expect($this->repository->searchByName('r_c', 20))->toHaveCount(1)
        ->and($this->repository->searchByName('%%', 20))->toBe([])
        ->and($this->repository->searchByName('__', 20))->toBe([]);
});

it('limits the number of results', function () {
    foreach (range(1, 5) as $i) {
        $this->repository->add(patientNamed('Tremblay', "Patient{$i}", sprintf('TREP%08d', $i)));
    }

    expect($this->repository->searchByName('tremblay', 3))->toHaveCount(3);
});
