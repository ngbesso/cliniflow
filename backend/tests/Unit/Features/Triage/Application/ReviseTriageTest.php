<?php

use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\MeasurementInput;
use App\Features\Triage\Application\ReviseTriage\ReviseTriage;
use App\Features\Triage\Application\ReviseTriage\ReviseTriageInput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use App\Features\Triage\Domain\TriageStatus;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\FixedClock;
use Tests\Doubles\ImmediateTransaction;
use Tests\Doubles\Triage\InMemoryTriageRepository;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

/**
 * @param  array<string, mixed>  $overrides
 */
function revision(string $triageId, array $overrides = []): ReviseTriageInput
{
    return new ReviseTriageInput($triageId, 9, new MeasurementInput(...array_merge([
        'spo2' => 98,
        'heartRate' => 80,
        'respiratoryRate' => 16,
        'systolicBloodPressure' => 120,
        'temperature' => 37.0,
        'pain' => 0,
        'consciousness' => 'alert',
        'symptoms' => [],
    ], $overrides)));
}

beforeEach(function () {
    $this->audit = new InMemoryAuditLog;
    $this->triages = new InMemoryTriageRepository;
    $this->triage = Triage::record(
        TriageId::generate(),
        'aaaaaaaa-0000-4000-8000-000000000001',
        7,
        VitalSignsFactory::make(),
        [],
        new DateTimeImmutable('2026-11-30T10:15:00-05:00'),
    );
    $this->triages->add($this->triage);
    $this->reviseTriage = new ReviseTriage(
        $this->triages,
        new FixedClock(new DateTimeImmutable('2026-11-30T10:40:00-05:00')),
        $this->audit,
        new ImmediateTransaction,
    );
});

it('recomputes the priority: P5, then pain 6 → P3', function () {
    $output = ($this->reviseTriage)(revision($this->triage->id()->value(), ['pain' => 6]));

    expect($output->priority)->toBe(3)
        ->and($output->reasons)->toBe(['Douleur 6/10 → P3'])
        ->and($output->measuredBy)->toBe(9)
        ->and($output->measuredAt)->toBe('2026-11-30T10:40:00-05:00');
});

it('keeps the old and the new values', function () {
    $output = ($this->reviseTriage)(revision($this->triage->id()->value(), ['pain' => 6]));

    expect($output->vitals['pain'])->toBe(6)
        ->and($output->history)->toHaveCount(1)
        ->and($output->history[0]['vitals']['pain'])->toBe(0)
        ->and($output->history[0]['priority'])->toBe(5)
        ->and($output->history[0]['measuredBy'])->toBe(7)
        ->and($output->history[0]['measuredAt'])->toBe('2026-11-30T10:15:00-05:00')
        ->and($this->triages->findById($this->triage->id()->value())?->history())->toHaveCount(1);
});

it('refuses to modify a validated triage', function () {
    $this->triages->save(Triage::reconstitute(
        $this->triage->id(),
        $this->triage->patientId(),
        $this->triage->nurseId(),
        $this->triage->currentMeasurement(),
        [],
        TriageStatus::Validated,
        $this->triage->recordedAt(),
    ));

    ($this->reviseTriage)(revision($this->triage->id()->value(), ['pain' => 6]));
})->throws(TriageAlreadyValidated::class);

it('refuses an impossible value and keeps the triage unchanged', function () {
    expect(fn () => ($this->reviseTriage)(revision($this->triage->id()->value(), ['spo2' => 120])))
        ->toThrow(InvalidVitalSign::class);

    expect($this->triages->findById($this->triage->id()->value())?->history())->toBe([]);
});

it('refuses an unknown triage', function () {
    ($this->reviseTriage)(revision('bbbbbbbb-0000-4000-8000-000000000002'));
})->throws(TriageNotFound::class);
