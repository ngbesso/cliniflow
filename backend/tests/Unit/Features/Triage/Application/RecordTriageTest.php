<?php

use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\MeasurementInput;
use App\Features\Triage\Application\RecordTriage\RecordTriage;
use App\Features\Triage\Application\RecordTriage\RecordTriageInput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\FixedClock;
use Tests\Doubles\ImmediateTransaction;
use Tests\Doubles\Triage\InMemoryPatientDirectory;
use Tests\Doubles\Triage\InMemoryTriageRepository;

const PATIENT_ID = 'aaaaaaaa-0000-4000-8000-000000000001';

/**
 * @param  array<string, mixed>  $overrides
 */
function triageInput(array $overrides = []): RecordTriageInput
{
    $patientId = $overrides['patientId'] ?? PATIENT_ID;
    unset($overrides['patientId']);

    return new RecordTriageInput($patientId, 7, measurementInput($overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function measurementInput(array $overrides = []): MeasurementInput
{
    return new MeasurementInput(...array_merge([
        'spo2' => 98,
        'heartRate' => 80,
        'respiratoryRate' => 16,
        'systolicBloodPressure' => 120,
        'temperature' => 37.0,
        'pain' => 0,
        'consciousness' => 'alert',
        'symptoms' => [],
    ], $overrides));
}

beforeEach(function () {
    $this->audit = new InMemoryAuditLog;
    $this->triages = new InMemoryTriageRepository;
    $this->recordTriage = new RecordTriage(
        $this->triages,
        new InMemoryPatientDirectory([PATIENT_ID]),
        new FixedClock(new DateTimeImmutable('2026-11-30T10:15:00-05:00')),
        $this->audit,
        new ImmediateTransaction,
    );
});

it('records a triage with its priority and the reasons', function () {
    $output = ($this->recordTriage)(triageInput(['spo2' => 88, 'symptoms' => ['chest-pain']]));

    expect($output->priority)->toBe(1)
        ->and($output->priorityLabel)->toBe('Réanimation')
        ->and($output->targetMinutes)->toBe(0)
        ->and($output->reasons)->toBe(['Douleur thoracique → P1', 'SpO2 88 % → P1'])
        ->and($output->status)->toBe('in_progress')
        ->and($output->nurseId)->toBe(7)
        ->and($output->symptoms)->toBe(['chest-pain'])
        ->and($output->recordedAt)->toBe('2026-11-30T10:15:00-05:00')
        ->and($this->triages->count())->toBe(1);
});

it('gives P5 to a patient with a SpO2 of exactly 90 % and normal signs', function () {
    expect(($this->recordTriage)(triageInput(['spo2' => 90]))->priority)->toBe(5);
});

it('refuses a SpO2 of 120 and saves nothing', function () {
    expect(fn () => ($this->recordTriage)(triageInput(['spo2' => 120])))
        ->toThrow(InvalidVitalSign::class, 'La SpO2 doit être comprise entre 50 et 100 %.');

    expect($this->triages->count())->toBe(0);
});

it('refuses a new triage while one is in progress', function () {
    $first = ($this->recordTriage)(triageInput());

    expect(fn () => ($this->recordTriage)(triageInput(['pain' => 9])))
        ->toThrow(function (TriageAlreadyInProgress $error) use ($first) {
            expect($error->existing->id()->value())->toBe($first->id);
        });

    expect($this->triages->count())->toBe(1);
});

it('refuses an unknown patient', function () {
    ($this->recordTriage)(triageInput(['patientId' => 'bbbbbbbb-0000-4000-8000-000000000002']));
})->throws(PatientNotFound::class);

it('refuses an unknown consciousness level or symptom', function (array $overrides, string $field) {
    expect(fn () => ($this->recordTriage)(triageInput($overrides)))
        ->toThrow(fn (InvalidVitalSign $error) => expect($error->field())->toBe($field));
})->with([
    'consciousness' => [['consciousness' => 'endormi'], 'consciousness'],
    'symptom' => [['symptoms' => ['mal-de-tete']], 'symptoms'],
]);

it('counts a symptom ticked twice only once', function () {
    $output = ($this->recordTriage)(triageInput(['symptoms' => ['poisoning', 'poisoning']]));

    expect($output->symptoms)->toBe(['poisoning'])
        ->and($output->reasons)->toBe(['Intoxication ou ingestion d’un produit → P2']);
});
