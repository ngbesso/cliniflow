<?php

use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\MeasurementInput;
use App\Features\Triage\Application\RecordTriage\RecordTriage;
use App\Features\Triage\Application\RecordTriage\RecordTriageInput;
use App\Features\Triage\Application\ValidateTriage\ValidateTriage;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\FixedClock;
use Tests\Doubles\ImmediateTransaction;
use Tests\Doubles\Triage\InMemoryPatientDirectory;
use Tests\Doubles\Triage\InMemoryTriageRepository;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

function inProgressTriage(string $patientId, array $vitals = []): Triage
{
    return Triage::record(
        TriageId::generate(),
        $patientId,
        7,
        VitalSignsFactory::make($vitals),
        [],
        new DateTimeImmutable('2026-11-30T10:15:00-05:00'),
    );
}

beforeEach(function () {
    $this->audit = new InMemoryAuditLog;
    $this->triages = new InMemoryTriageRepository;
    $this->triage = inProgressTriage('aaaaaaaa-0000-4000-8000-000000000001', ['pain' => 6]);
    $this->triages->add($this->triage);
    $this->validateTriage = new ValidateTriage(
        $this->triages,
        new FixedClock(new DateTimeImmutable('2026-11-30T10:45:00-05:00')),
        $this->audit,
        new ImmediateTransaction,
    );
});

it('validates the triage and records the time and the nurse', function () {
    $output = ($this->validateTriage)($this->triage->id()->value(), 9);

    expect($output->status)->toBe('validated')
        ->and($output->validatedBy)->toBe(9)
        ->and($output->validatedAt)->toBe('2026-11-30T10:45:00-05:00')
        ->and($output->priority)->toBe(3);
});

it('puts the patient in the queue', function () {
    expect($this->triages->findWaiting())->toBe([]);

    ($this->validateTriage)($this->triage->id()->value(), 9);

    expect(array_map(fn (Triage $t) => $t->id()->value(), $this->triages->findWaiting()))
        ->toBe([$this->triage->id()->value()]);
});

it('refuses to validate twice', function () {
    ($this->validateTriage)($this->triage->id()->value(), 9);
    ($this->validateTriage)($this->triage->id()->value(), 9);
})->throws(TriageAlreadyValidated::class, 'Ce triage est déjà validé.');

it('refuses an unknown triage', function () {
    ($this->validateTriage)('bbbbbbbb-0000-4000-8000-000000000002', 9);
})->throws(TriageNotFound::class);

it('refuses a new triage for a patient waiting in the queue', function () {
    ($this->validateTriage)($this->triage->id()->value(), 9);
    $recordTriage = new RecordTriage(
        $this->triages,
        new InMemoryPatientDirectory(['aaaaaaaa-0000-4000-8000-000000000001']),
        new FixedClock(new DateTimeImmutable('2026-11-30T11:00:00-05:00')),
        $this->audit,
        new ImmediateTransaction,
    );

    expect(fn () => $recordTriage(new RecordTriageInput(
        'aaaaaaaa-0000-4000-8000-000000000001',
        7,
        new MeasurementInput(98, 80, 16, 120, 37.0, 0, 'alert'),
    )))->toThrow(TriageAlreadyInProgress::class, 'Ce patient est déjà trié et attend un médecin.');
});
