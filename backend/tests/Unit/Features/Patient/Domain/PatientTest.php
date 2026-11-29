<?php

use App\Features\Patient\Domain\Exceptions\BirthDateInFuture;
use App\Features\Patient\Domain\Exceptions\InvalidPatientName;
use App\Features\Patient\Domain\Exceptions\PatientValidationError;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;

function registerPatient(
    string $lastName = 'Tremblay',
    string $firstName = 'Julie',
    string $birthDate = '1985-12-01',
    string $today = '2026-11-29',
): Patient {
    return Patient::register(
        PatientId::generate(),
        $lastName,
        $firstName,
        new DateTimeImmutable($birthDate),
        Nam::fromString('TREJ85120112'),
        new DateTimeImmutable($today),
    );
}

it('registers a patient with trimmed names', function () {
    $patient = registerPatient(lastName: '  Tremblay ', firstName: ' Julie ');

    expect($patient->lastName())->toBe('Tremblay')
        ->and($patient->firstName())->toBe('Julie')
        ->and($patient->birthDate()->format('Y-m-d'))->toBe('1985-12-01')
        ->and($patient->nam()->value())->toBe('TREJ85120112');
});

it('accepts a baby born today', function () {
    $patient = registerPatient(birthDate: '2026-11-29', today: '2026-11-29 23:59');

    expect($patient->birthDate()->format('Y-m-d'))->toBe('2026-11-29');
});

it('refuses a birth date in the future', function () {
    registerPatient(birthDate: '2026-11-30', today: '2026-11-29 23:59');
})->throws(BirthDateInFuture::class, 'La date de naissance ne peut pas être dans le futur.');

it('refuses an empty last name', function () {
    registerPatient(lastName: '   ');
})->throws(InvalidPatientName::class, 'Le nom est obligatoire.');

it('refuses an empty first name', function () {
    registerPatient(firstName: '');
})->throws(InvalidPatientName::class, 'Le prénom est obligatoire.');

it('tells which field is wrong', function (Closure $register, string $field) {
    expect($register)
        ->toThrow(fn (PatientValidationError $exception) => expect($exception->field())->toBe($field));
})->with([
    'last name' => [fn () => registerPatient(lastName: ''), 'lastName'],
    'first name' => [fn () => registerPatient(firstName: ''), 'firstName'],
    'birth date' => [fn () => registerPatient(birthDate: '2030-01-01'), 'birthDate'],
]);

it('generates distinct identifiers', function () {
    expect(PatientId::generate()->value())
        ->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/')
        ->not->toBe(PatientId::generate()->value());
});
