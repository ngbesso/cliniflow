<?php

use App\Features\Triage\Domain\Consciousness;
use App\Features\Triage\Domain\Priority;
use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\TriagePriorityCalculator;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

/**
 * @param  array<string, int|float|Consciousness>  $vitals
 * @param  list<Symptom>  $symptoms
 */
function priorityFor(array $vitals = [], array $symptoms = []): Priority
{
    return (new TriagePriorityCalculator)->assess(VitalSignsFactory::make($vitals), $symptoms)->priority;
}

describe('acceptance criteria of CLF-18', function () {
    it('gives P1 for a SpO2 of 88 %', function () {
        expect(priorityFor(['spo2' => 88]))->toBe(Priority::P1);
    });

    it('gives P1 for chest pain whatever the vital signs', function () {
        expect(priorityFor(symptoms: [Symptom::ChestPain]))->toBe(Priority::P1);
    });

    it('gives P5 for a SpO2 of exactly 90 % with normal signs', function () {
        expect(priorityFor(['spo2' => 90]))->toBe(Priority::P5);
    });
});

it('gives P5 when every sign is normal', function () {
    expect(priorityFor())->toBe(Priority::P5);
});

it('follows the grid at every threshold', function (string $field, int|float|Consciousness $value, Priority $expected) {
    expect(priorityFor([$field => $value]))->toBe($expected);
})->with([
    // SpO2
    ['spo2', 89, Priority::P1], ['spo2', 90, Priority::P5],
    // Fréquence cardiaque
    ['heartRate', 39, Priority::P1], ['heartRate', 40, Priority::P2],
    ['heartRate', 44, Priority::P2], ['heartRate', 45, Priority::P3],
    ['heartRate', 49, Priority::P3], ['heartRate', 50, Priority::P5],
    ['heartRate', 100, Priority::P5], ['heartRate', 101, Priority::P4],
    ['heartRate', 110, Priority::P4], ['heartRate', 111, Priority::P3],
    ['heartRate', 130, Priority::P3], ['heartRate', 131, Priority::P2],
    ['heartRate', 150, Priority::P2], ['heartRate', 151, Priority::P1],
    // Fréquence respiratoire
    ['respiratoryRate', 7, Priority::P1], ['respiratoryRate', 8, Priority::P2],
    ['respiratoryRate', 9, Priority::P2], ['respiratoryRate', 10, Priority::P5],
    ['respiratoryRate', 20, Priority::P5], ['respiratoryRate', 21, Priority::P4],
    ['respiratoryRate', 25, Priority::P4], ['respiratoryRate', 26, Priority::P3],
    ['respiratoryRate', 30, Priority::P3], ['respiratoryRate', 31, Priority::P2],
    ['respiratoryRate', 35, Priority::P2], ['respiratoryRate', 36, Priority::P1],
    // Tension systolique
    ['systolicBloodPressure', 79, Priority::P1], ['systolicBloodPressure', 80, Priority::P2],
    ['systolicBloodPressure', 89, Priority::P2], ['systolicBloodPressure', 90, Priority::P3],
    ['systolicBloodPressure', 99, Priority::P3], ['systolicBloodPressure', 100, Priority::P5],
    ['systolicBloodPressure', 179, Priority::P5], ['systolicBloodPressure', 180, Priority::P3],
    ['systolicBloodPressure', 219, Priority::P3], ['systolicBloodPressure', 220, Priority::P2],
    // Température
    ['temperature', 31.9, Priority::P1], ['temperature', 32.0, Priority::P2],
    ['temperature', 34.9, Priority::P2], ['temperature', 35.0, Priority::P5],
    ['temperature', 37.9, Priority::P5], ['temperature', 38.0, Priority::P4],
    ['temperature', 38.9, Priority::P4], ['temperature', 39.0, Priority::P3],
    ['temperature', 39.9, Priority::P3], ['temperature', 40.0, Priority::P2],
    ['temperature', 40.9, Priority::P2], ['temperature', 41.0, Priority::P1],
    // Douleur
    ['pain', 1, Priority::P5], ['pain', 2, Priority::P4],
    ['pain', 4, Priority::P4], ['pain', 5, Priority::P3],
    ['pain', 7, Priority::P3], ['pain', 8, Priority::P2],
    ['pain', 10, Priority::P2],
    // Conscience
    ['consciousness', Consciousness::Alert, Priority::P5],
    ['consciousness', Consciousness::Voice, Priority::P2],
    ['consciousness', Consciousness::Pain, Priority::P1],
    ['consciousness', Consciousness::Unresponsive, Priority::P1],
]);

it('gives each symptom its priority', function (Symptom $symptom, Priority $expected) {
    expect(priorityFor(symptoms: [$symptom]))->toBe($expected);
})->with([
    [Symptom::ChestPain, Priority::P1],
    [Symptom::RespiratoryDistress, Priority::P1],
    [Symptom::StrokeSigns, Priority::P1],
    [Symptom::SevereBleeding, Priority::P1],
    [Symptom::OpenFracture, Priority::P2],
    [Symptom::Poisoning, Priority::P2],
]);

it('keeps the most urgent of all criteria', function () {
    expect(priorityFor(['heartRate' => 120, 'temperature' => 39.5, 'pain' => 6]))->toBe(Priority::P3)
        ->and(priorityFor(['heartRate' => 105, 'pain' => 9]))->toBe(Priority::P2)
        ->and(priorityFor(['pain' => 3], [Symptom::OpenFracture]))->toBe(Priority::P2);
});

it('explains every abnormal criterion, most urgent first', function () {
    $assessment = (new TriagePriorityCalculator)->assess(
        VitalSignsFactory::make(['spo2' => 88, 'pain' => 6]),
        [Symptom::Poisoning],
    );

    expect($assessment->reasons)->toBe([
        'SpO2 88 % → P1',
        'Intoxication ou ingestion d’un produit → P2',
        'Douleur 6/10 → P3',
    ]);
});

it('gives no reason when everything is normal', function () {
    expect((new TriagePriorityCalculator)->assess(VitalSignsFactory::make(), [])->reasons)->toBe([]);
});

it('describes each priority', function () {
    expect(Priority::P1->label())->toBe('Réanimation')
        ->and(Priority::P1->targetMinutes())->toBe(0)
        ->and(Priority::P5->label())->toBe('Non urgent')
        ->and(Priority::P5->targetMinutes())->toBe(120);
});
