<?php

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\RegisterPatient\RegisterPatient;
use App\Features\Patient\Application\RegisterPatient\RegisterPatientInput;
use App\Features\Patient\Domain\Exceptions\BirthDateInFuture;
use App\Features\Patient\Domain\Exceptions\InvalidBirthDate;
use App\Features\Patient\Domain\Exceptions\InvalidNam;
use App\Features\Shared\Application\ClinicCalendar;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\FixedClock;
use Tests\Doubles\ImmediateTransaction;
use Tests\Doubles\Patient\InMemoryPatientRepository;

beforeEach(function () {
    $this->audit = new InMemoryAuditLog;
    $this->patients = new InMemoryPatientRepository;
    $this->registerPatient = new RegisterPatient(
        $this->patients,
        new ClinicCalendar(
            new FixedClock(new DateTimeImmutable('2026-11-29 10:00')),
            new DateTimeZone('America/Toronto'),
        ),
        $this->audit,
        new ImmediateTransaction,
    );
});

function input(string $nam = 'TREJ85120112', string $birthDate = '1985-12-01'): RegisterPatientInput
{
    return new RegisterPatientInput(
        lastName: 'Tremblay',
        firstName: 'Julie',
        birthDate: $birthDate,
        nam: $nam,
    );
}

it('opens a new patient record', function () {
    $output = ($this->registerPatient)(input());

    expect($output->id)->not->toBeEmpty()
        ->and($output->lastName)->toBe('Tremblay')
        ->and($output->firstName)->toBe('Julie')
        ->and($output->birthDate)->toBe('1985-12-01')
        ->and($this->patients->count())->toBe(1);
});

it('points to the existing record when the NAM is already known', function () {
    $first = ($this->registerPatient)(input());

    expect(fn () => ($this->registerPatient)(input(nam: 'trej 8512 0112')))
        ->toThrow(function (PatientAlreadyRegistered $exception) use ($first) {
            expect($exception->existing->id()->value())->toBe($first->id);
        });

    expect($this->patients->count())->toBe(1);
});

it('refuses an invalid NAM without saving anything', function () {
    expect(fn () => ($this->registerPatient)(input(nam: 'ABC123')))->toThrow(InvalidNam::class);

    expect($this->patients->count())->toBe(0);
});

it('refuses a birth date after today', function () {
    ($this->registerPatient)(input(birthDate: '2026-11-30'));
})->throws(BirthDateInFuture::class);

it('refuses a birth date that is not a real date', function (string $birthDate) {
    ($this->registerPatient)(input(birthDate: $birthDate));
})->throws(InvalidBirthDate::class, 'La date de naissance est invalide.')->with([
    'impossible day' => '2025-02-30',
    'wrong format' => '01/12/1985',
    'empty' => '',
]);
