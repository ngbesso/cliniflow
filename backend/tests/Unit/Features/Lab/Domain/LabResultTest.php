<?php

use App\Features\Lab\Domain\Exceptions\InvalidLabResult;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Domain\ReferenceRange;

function potassium(array $overrides = []): LabResult
{
    $values = [
        'externalId' => 'lab-0001',
        'patientNam' => 'trej 8506 1512',
        'code' => '2823-3',
        'label' => 'Potassium',
        'value' => 5.8,
        'unit' => 'mmol/L',
        'referenceRange' => ReferenceRange::between(3.5, 5.0),
        'observedAt' => new DateTimeImmutable('2026-12-13T14:20:00Z'),
        ...$overrides,
    ];

    return LabResult::fromEmr(...$values);
}

it('keeps what the EMR gives, with a normalized NAM', function () {
    $result = potassium();

    expect($result->externalId)->toBe('lab-0001')
        ->and($result->patientNam)->toBe('TREJ85061512')
        ->and($result->code)->toBe('2823-3')
        ->and($result->label)->toBe('Potassium')
        ->and($result->value)->toBe(5.8)
        ->and($result->unit)->toBe('mmol/L')
        ->and($result->referenceRange->low)->toBe(3.5)
        ->and($result->referenceRange->high)->toBe(5.0);
});

it('refuses a result without identifier, NAM, code or label', function (string $field) {
    potassium([$field => '  ']);
})->throws(InvalidLabResult::class)->with(['externalId', 'patientNam', 'code', 'label']);

it('accepts a range with a single bound, or none', function () {
    expect(ReferenceRange::between(null, 10.0)->isKnown())->toBeTrue()
        ->and(ReferenceRange::between(3.5, null)->isKnown())->toBeTrue()
        ->and(ReferenceRange::none()->isKnown())->toBeFalse();
});

it('accepts a range reduced to a single value', function () {
    expect(ReferenceRange::between(5.0, 5.0)->low)->toBe(5.0);
});

it('refuses an inverted range', function () {
    ReferenceRange::between(5.0, 3.5);
})->throws(InvalidLabResult::class, 'la borne basse dépasse la borne haute');
