<?php

use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\MeasurementInput;
use App\Features\Triage\Application\RecordTriage\RecordTriage;
use App\Features\Triage\Application\RecordTriage\RecordTriageInput;
use App\Features\Triage\Application\TakeCharge\TakeCharge;
use App\Features\Triage\Domain\Exceptions\PatientAlreadyTakenInCharge;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\FixedClock;
use Tests\Doubles\ImmediateTransaction;
use Tests\Doubles\Triage\InMemoryPatientDirectory;
use Tests\Doubles\Triage\InMemoryTriageRepository;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

beforeEach(function () {
    $this->clock = new FixedClock(new DateTimeImmutable('2026-11-30T11:00:00-05:00'));
    $this->audit = new InMemoryAuditLog;
    $this->triages = new InMemoryTriageRepository;
    $this->triage = Triage::record(
        TriageId::generate(),
        'aaaaaaaa-0000-4000-8000-000000000001',
        7,
        VitalSignsFactory::make(),
        [],
        new DateTimeImmutable('2026-11-30T10:15:00-05:00'),
    )->validate(9, new DateTimeImmutable('2026-11-30T10:45:00-05:00'));
    $this->triages->add($this->triage);
    $this->takeCharge = new TakeCharge($this->triages, $this->clock, $this->audit, new ImmediateTransaction);
});

it('takes the patient out of the queue and records the doctor and the time', function () {
    $output = ($this->takeCharge)($this->triage->id()->value(), 20);

    expect($output->status)->toBe('taken_in_charge')
        ->and($output->takenInChargeBy)->toBe(20)
        ->and($output->takenInChargeAt)->toBe('2026-11-30T11:00:00-05:00')
        ->and($this->triages->findWaiting())->toBe([]);
});

it('refuses the second doctor and keeps the first one', function () {
    $id = $this->triage->id()->value();
    ($this->takeCharge)($id, 20);

    expect(fn () => ($this->takeCharge)($id, 21))->toThrow(PatientAlreadyTakenInCharge::class)
        ->and($this->triages->findById($id)?->takenInChargeBy())->toBe(20);
});

it('refuses an unknown triage', function () {
    ($this->takeCharge)('bbbbbbbb-0000-4000-8000-000000000002', 20);
})->throws(TriageNotFound::class);

it('allows a new triage once the patient has been taken in charge', function () {
    ($this->takeCharge)($this->triage->id()->value(), 20);
    $recordTriage = new RecordTriage(
        $this->triages,
        new InMemoryPatientDirectory([$this->triage->patientId()]),
        $this->clock,
        $this->audit,
        new ImmediateTransaction,
    );

    $output = $recordTriage(new RecordTriageInput(
        $this->triage->patientId(),
        7,
        new MeasurementInput(98, 80, 16, 120, 37.0, 0, 'alert'),
    ));

    expect($output->status)->toBe('in_progress')
        ->and($this->triages->count())->toBe(2);
});
