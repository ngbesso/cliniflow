<?php

use App\Features\Lab\Infrastructure\Emr\FhirObservationMapper;
use App\Features\Lab\Infrastructure\Emr\InvalidFhirObservation;

/**
 * Observation FHIR R4 telle que le faux DME la renvoie.
 *
 * @return array<string, mixed>
 */
function fhirObservation(array $overrides = []): array
{
    return array_replace([
        'resourceType' => 'Observation',
        'id' => 'lab-0001',
        'status' => 'final',
        'code' => [
            'coding' => [['system' => 'http://loinc.org', 'code' => '2823-3', 'display' => 'Potassium']],
            'text' => 'Potassium sérique',
        ],
        'subject' => ['identifier' => ['system' => 'urn:cliniflow:nam', 'value' => 'TREJ85061512']],
        'effectiveDateTime' => '2026-12-13T14:20:00Z',
        'valueQuantity' => ['value' => 5.8, 'unit' => 'mmol/L'],
        'referenceRange' => [['low' => ['value' => 3.5], 'high' => ['value' => 5]]],
    ], $overrides);
}

it('turns an Observation into a lab result', function () {
    $result = (new FhirObservationMapper)->toLabResult(fhirObservation());

    expect($result?->externalId)->toBe('lab-0001')
        ->and($result?->patientNam)->toBe('TREJ85061512')
        ->and($result?->code)->toBe('2823-3')
        ->and($result?->label)->toBe('Potassium sérique')
        ->and($result?->value)->toBe(5.8)
        ->and($result?->unit)->toBe('mmol/L')
        ->and($result?->referenceRange->low)->toBe(3.5)
        ->and($result?->referenceRange->high)->toBe(5.0)
        ->and($result?->observedAt->format(DATE_ATOM))->toBe('2026-12-13T14:20:00+00:00');
});

it('falls back on the LOINC display when there is no text', function () {
    $observation = fhirObservation();
    unset($observation['code']['text']);

    expect((new FhirObservationMapper)->toLabResult($observation)?->label)->toBe('Potassium');
});

it('reads an integer value and a range with a single bound', function () {
    $result = (new FhirObservationMapper)->toLabResult(fhirObservation([
        'valueQuantity' => ['value' => 4, 'unit' => 'mg/L'],
        'referenceRange' => [['high' => ['value' => 10]]],
    ]));

    expect($result?->value)->toBe(4.0)
        ->and($result?->referenceRange->low)->toBeNull()
        ->and($result?->referenceRange->high)->toBe(10.0);
});

it('has no range when the EMR gives none', function () {
    $observation = fhirObservation();
    unset($observation['referenceRange']);

    expect((new FhirObservationMapper)->toLabResult($observation)?->referenceRange->isKnown())->toBeFalse();
});

it('keeps final, amended and corrected results', function (string $status) {
    expect((new FhirObservationMapper)->toLabResult(fhirObservation(['status' => $status])))->not->toBeNull();
})->with(['final', 'amended', 'corrected']);

it('leaves out results that are not final yet', function (string $status) {
    expect((new FhirObservationMapper)->toLabResult(fhirObservation(['status' => $status])))->toBeNull();
})->with(['registered', 'preliminary', 'cancelled', 'entered-in-error']);

it('refuses a malformed Observation', function (array $overrides) {
    (new FhirObservationMapper)->toLabResult(fhirObservation($overrides));
})->throws(InvalidFhirObservation::class)->with([
    'another resource' => [['resourceType' => 'Patient']],
    'no identifier' => [['id' => '']],
    'no NAM' => [['subject' => ['reference' => 'Patient/123']]],
    'NAM of another system' => [['subject' => ['identifier' => ['system' => 'urn:autre', 'value' => 'TREJ85061512']]]],
    'no LOINC code' => [['code' => ['coding' => [['system' => 'urn:local', 'code' => 'K']], 'text' => 'K']]],
    'text value' => [['valueQuantity' => null, 'valueString' => 'positif']],
    'value as text' => [['valueQuantity' => ['value' => '5.8']]],
    'no date' => [['effectiveDateTime' => null]],
    'unreadable date' => [['effectiveDateTime' => 'hier']],
    'inverted range' => [['referenceRange' => [['low' => ['value' => 5], 'high' => ['value' => 3.5]]]]],
]);
