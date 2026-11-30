<?php

use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use App\Features\Triage\Domain\TriageStatus;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

function triageToValidate(): Triage
{
    return Triage::record(
        TriageId::generate(),
        'aaaaaaaa-0000-4000-8000-000000000001',
        nurseId: 7,
        vitals: VitalSignsFactory::make(['pain' => 6]),
        symptoms: [],
        now: new DateTimeImmutable('2026-11-30 10:15'),
    );
}

it('is neither validated nor waiting before validation', function () {
    $triage = triageToValidate();

    expect($triage->validatedBy())->toBeNull()
        ->and($triage->validatedAt())->toBeNull()
        ->and($triage->isWaiting())->toBeFalse();
});

it('records the validation time and nurse, and puts the patient in the queue', function () {
    $validated = triageToValidate()->validate(nurseId: 9, now: new DateTimeImmutable('2026-11-30 10:45'));

    expect($validated->status())->toBe(TriageStatus::Validated)
        ->and($validated->validatedBy())->toBe(9)
        ->and($validated->validatedAt()?->format('H:i'))->toBe('10:45')
        ->and($validated->isWaiting())->toBeTrue()
        ->and($validated->isOpen())->toBeTrue();
});

it('keeps the measurement unchanged when validating', function () {
    $triage = triageToValidate();
    $validated = $triage->validate(9, new DateTimeImmutable('2026-11-30 10:45'));

    expect($validated->priority())->toBe($triage->priority())
        ->and($validated->currentMeasurement())->toBe($triage->currentMeasurement());
});

it('refuses to validate twice', function () {
    triageToValidate()
        ->validate(9, new DateTimeImmutable('2026-11-30 10:45'))
        ->validate(9, new DateTimeImmutable('2026-11-30 10:50'));
})->throws(TriageAlreadyValidated::class, 'Ce triage est déjà validé.');

it('refuses any correction once validated', function () {
    triageToValidate()
        ->validate(9, new DateTimeImmutable('2026-11-30 10:45'))
        ->revise(VitalSignsFactory::make(), [], 9, new DateTimeImmutable('2026-11-30 10:50'));
})->throws(TriageAlreadyValidated::class, 'Ce triage est validé : il ne peut plus être modifié.');
