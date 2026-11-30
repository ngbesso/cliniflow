<?php

use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use App\Features\Triage\Domain\TriageStatus;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

function recordedTriage(): Triage
{
    return Triage::record(
        TriageId::generate(),
        'aaaaaaaa-0000-4000-8000-000000000001',
        nurseId: 7,
        vitals: VitalSignsFactory::make(),
        symptoms: [],
        now: new DateTimeImmutable('2026-11-30 10:15'),
    );
}

it('starts with a single measurement taken by the nurse who recorded it', function () {
    $triage = recordedTriage();

    expect($triage->priority())->toBe(Priority::P5)
        ->and($triage->measuredBy())->toBe(7)
        ->and($triage->measuredAt()->format('H:i'))->toBe('10:15')
        ->and($triage->history())->toBe([]);
});

it('recomputes the priority when the vital signs change (P5, then pain 6 → P3)', function () {
    $revised = recordedTriage()->revise(
        VitalSignsFactory::make(['pain' => 6]),
        [],
        nurseId: 9,
        now: new DateTimeImmutable('2026-11-30 10:40'),
    );

    expect($revised->priority())->toBe(Priority::P3)
        ->and($revised->assessment()->reasons)->toBe(['Douleur 6/10 → P3'])
        ->and($revised->vitals()->pain())->toBe(6)
        ->and($revised->measuredBy())->toBe(9)
        ->and($revised->measuredAt()->format('H:i'))->toBe('10:40');
});

it('keeps the previous values in the history, oldest first', function () {
    $triage = recordedTriage()
        ->revise(VitalSignsFactory::make(['pain' => 6]), [], 9, new DateTimeImmutable('2026-11-30 10:40'))
        ->revise(VitalSignsFactory::make(['pain' => 6]), [Symptom::Poisoning], 9, new DateTimeImmutable('2026-11-30 10:50'));

    $history = $triage->history();

    expect($history)->toHaveCount(2)
        ->and($history[0]->vitals->pain())->toBe(0)
        ->and($history[0]->assessment->priority)->toBe(Priority::P5)
        ->and($history[0]->measuredBy)->toBe(7)
        ->and($history[0]->measuredAt->format('H:i'))->toBe('10:15')
        ->and($history[1]->assessment->priority)->toBe(Priority::P3)
        ->and($history[1]->measuredAt->format('H:i'))->toBe('10:40')
        ->and($triage->priority())->toBe(Priority::P2);
});

it('keeps who recorded the triage and when, even after a revision', function () {
    $revised = recordedTriage()->revise(VitalSignsFactory::make(['pain' => 6]), [], 9, new DateTimeImmutable('2026-11-30 10:40'));

    expect($revised->nurseId())->toBe(7)
        ->and($revised->recordedAt()->format('H:i'))->toBe('10:15')
        ->and($revised->status())->toBe(TriageStatus::InProgress);
});

it('refuses to revise a validated triage', function () {
    $triage = recordedTriage();
    $validated = Triage::reconstitute(
        $triage->id(),
        $triage->patientId(),
        $triage->nurseId(),
        $triage->currentMeasurement(),
        [],
        TriageStatus::Validated,
        $triage->recordedAt(),
    );

    $validated->revise(VitalSignsFactory::make(['pain' => 6]), [], 9, new DateTimeImmutable('2026-11-30 10:40'));
})->throws(TriageAlreadyValidated::class, 'Ce triage est validé : il ne peut plus être modifié.');
