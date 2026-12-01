<?php

use App\Features\Triage\Domain\Exceptions\PatientAlreadyTakenInCharge;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Exceptions\TriageNotValidated;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use App\Features\Triage\Domain\TriageStatus;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

function waitingTriage(): Triage
{
    return Triage::record(
        TriageId::generate(),
        'aaaaaaaa-0000-4000-8000-000000000001',
        nurseId: 7,
        vitals: VitalSignsFactory::make(['pain' => 6]),
        symptoms: [],
        now: new DateTimeImmutable('2026-11-30 10:15'),
    )->validate(9, new DateTimeImmutable('2026-11-30 10:45'));
}

it('records the doctor and the time, and takes the patient out of the queue', function () {
    $taken = waitingTriage()->takeCharge(doctorId: 20, now: new DateTimeImmutable('2026-11-30 11:00'));

    expect($taken->status())->toBe(TriageStatus::TakenInCharge)
        ->and($taken->takenInChargeBy())->toBe(20)
        ->and($taken->takenInChargeAt()?->format('H:i'))->toBe('11:00')
        ->and($taken->isWaiting())->toBeFalse()
        ->and($taken->isOpen())->toBeFalse();
});

it('keeps the validation and the measurement', function () {
    $waiting = waitingTriage();
    $taken = $waiting->takeCharge(20, new DateTimeImmutable('2026-11-30 11:00'));

    expect($taken->validatedBy())->toBe(9)
        ->and($taken->validatedAt()?->format('H:i'))->toBe('10:45')
        ->and($taken->currentMeasurement())->toBe($waiting->currentMeasurement());
});

it('refuses a patient who is already taken in charge', function () {
    waitingTriage()
        ->takeCharge(20, new DateTimeImmutable('2026-11-30 11:00'))
        ->takeCharge(21, new DateTimeImmutable('2026-11-30 11:01'));
})->throws(PatientAlreadyTakenInCharge::class, 'Ce patient est déjà pris en charge.');

it('refuses a triage that is not validated yet', function () {
    Triage::record(
        TriageId::generate(),
        'aaaaaaaa-0000-4000-8000-000000000001',
        7,
        VitalSignsFactory::make(),
        [],
        new DateTimeImmutable('2026-11-30 10:15'),
    )->takeCharge(20, new DateTimeImmutable('2026-11-30 11:00'));
})->throws(TriageNotValidated::class, 'Ce triage n’est pas encore validé.');

it('stays locked once the patient is taken in charge', function (Closure $change) {
    $taken = waitingTriage()->takeCharge(20, new DateTimeImmutable('2026-11-30 11:00'));

    expect(fn () => $change($taken))->toThrow(TriageAlreadyValidated::class);
})->with([
    'no correction' => [fn (Triage $t) => $t->revise(VitalSignsFactory::make(), [], 9, new DateTimeImmutable)],
    'no second validation' => [fn (Triage $t) => $t->validate(9, new DateTimeImmutable)],
]);
