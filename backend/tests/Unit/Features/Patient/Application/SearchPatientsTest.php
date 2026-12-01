<?php

use App\Features\Audit\Domain\AuditAction;
use App\Features\Patient\Application\Exceptions\SearchTermTooShort;
use App\Features\Patient\Application\SearchPatients\SearchPatients;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\Patient\InMemoryPatientRepository;

function addPatient(InMemoryPatientRepository $patients, string $lastName, string $firstName, string $nam): Patient
{
    $patient = Patient::register(
        PatientId::generate(),
        $lastName,
        $firstName,
        new DateTimeImmutable('1985-12-01'),
        Nam::fromString($nam),
        new DateTimeImmutable('2026-11-30'),
    );
    $patients->add($patient);

    return $patient;
}

beforeEach(function () {
    $this->patients = new InMemoryPatientRepository;
    $this->audit = new InMemoryAuditLog;
    $this->search = new SearchPatients($this->patients, $this->audit);
});

it('finds patients by last or first name, sorted by name', function () {
    addPatient($this->patients, 'Tremblay', 'Julie', 'TREJ85120112');
    addPatient($this->patients, 'Gagnon', 'Julien', 'GAGJ85120112');
    addPatient($this->patients, 'Roy', 'Marc', 'ROYM85120112');

    $output = ($this->search)('jul');

    expect(array_map(fn ($p) => $p->lastName, $output->patients))->toBe(['Gagnon', 'Tremblay'])
        ->and($output->exactMatch)->toBeFalse();
});

it('ignores accents and case', function () {
    addPatient($this->patients, 'Bérubé', 'Hélène', 'BERH85120112');

    expect(($this->search)('BERUBE helene')->patients)->toHaveCount(1)
        ->and(($this->search)('hél')->patients)->toHaveCount(1);
});

it('returns at most 20 results', function () {
    foreach (range(1, 25) as $i) {
        addPatient($this->patients, 'Tremblay', "Patient{$i}", sprintf('TREP%08d', $i));
    }

    expect(($this->search)('tremblay')->patients)->toHaveCount(20);
});

it('shows the patient directly for a complete NAM', function () {
    $julie = addPatient($this->patients, 'Tremblay', 'Julie', 'TREJ85120112');
    addPatient($this->patients, 'Tremblay', 'Marc', 'TREM85120112');

    $output = ($this->search)('trej 8512 0112');

    expect($output->exactMatch)->toBeTrue()
        ->and($output->patients)->toHaveCount(1)
        ->and($output->patients[0]->id)->toBe($julie->id()->value());
});

it('finds nothing for an unknown NAM', function () {
    addPatient($this->patients, 'Tremblay', 'Julie', 'TREJ85120112');

    $output = ($this->search)('ABCD12345678');

    expect($output->patients)->toBe([])
        ->and($output->exactMatch)->toBeFalse();
});

it('requires at least 2 characters', function (string $term) {
    ($this->search)($term);
})->throws(SearchTermTooShort::class, 'Saisissez au moins 2 caractères.')->with(['', 'a', '  b  ']);

it('records one access per patient shown, and nothing without a result', function () {
    $julie = addPatient($this->patients, 'Tremblay', 'Julie', 'TREJ85120112');
    $julien = addPatient($this->patients, 'Gagnon', 'Julien', 'GAGJ85120112');
    addPatient($this->patients, 'Roy', 'Marc', 'ROYM85120112');

    ($this->search)('inconnu');
    expect($this->audit->entries)->toBe([]);

    ($this->search)('jul');
    ($this->search)('TREJ85120112');

    expect($this->audit->entries)->toBe([
        [AuditAction::PatientIdentityViewed, $julien->id()->value()],
        [AuditAction::PatientIdentityViewed, $julie->id()->value()],
        [AuditAction::PatientIdentityViewed, $julie->id()->value()],
    ]);
});
