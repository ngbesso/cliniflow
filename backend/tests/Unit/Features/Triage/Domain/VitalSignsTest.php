<?php

use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

it('accepts the limits of every accepted range', function (string $field, int|float $value) {
    expect(VitalSignsFactory::make([$field => $value]))->not->toBeNull();
})->with([
    ['spo2', 50], ['spo2', 100],
    ['heartRate', 20], ['heartRate', 250],
    ['respiratoryRate', 4], ['respiratoryRate', 60],
    ['systolicBloodPressure', 40], ['systolicBloodPressure', 280],
    ['temperature', 30.0], ['temperature', 43.0],
    ['pain', 0], ['pain', 10],
]);

it('refuses a value outside the accepted range, under the right field', function (string $field, int|float $value, string $message) {
    expect(fn () => VitalSignsFactory::make([$field => $value]))
        ->toThrow(function (InvalidVitalSign $error) use ($field, $message) {
            expect($error->field())->toBe($field)
                ->and($error->getMessage())->toBe($message);
        });
})->with([
    'SpO2 120' => ['spo2', 120, 'La SpO2 doit être comprise entre 50 et 100 %.'],
    'SpO2 49' => ['spo2', 49, 'La SpO2 doit être comprise entre 50 et 100 %.'],
    'FC 19' => ['heartRate', 19, 'La fréquence cardiaque doit être comprise entre 20 et 250 /min.'],
    'FC 251' => ['heartRate', 251, 'La fréquence cardiaque doit être comprise entre 20 et 250 /min.'],
    'FR 3' => ['respiratoryRate', 3, 'La fréquence respiratoire doit être comprise entre 4 et 60 /min.'],
    'FR 61' => ['respiratoryRate', 61, 'La fréquence respiratoire doit être comprise entre 4 et 60 /min.'],
    'TAS 39' => ['systolicBloodPressure', 39, 'La tension systolique doit être comprise entre 40 et 280 mmHg.'],
    'TAS 281' => ['systolicBloodPressure', 281, 'La tension systolique doit être comprise entre 40 et 280 mmHg.'],
    'T° 29,9' => ['temperature', 29.9, 'La température doit être comprise entre 30,0 et 43,0 °C.'],
    'T° 43,1' => ['temperature', 43.1, 'La température doit être comprise entre 30,0 et 43,0 °C.'],
    'douleur -1' => ['pain', -1, 'La douleur doit être comprise entre 0 et 10.'],
    'douleur 11' => ['pain', 11, 'La douleur doit être comprise entre 0 et 10.'],
]);

it('keeps the temperature to one decimal', function () {
    expect(VitalSignsFactory::make(['temperature' => 38.04])->temperature())->toBe(38.0)
        ->and(VitalSignsFactory::make(['temperature' => 38.06])->temperature())->toBe(38.1);
});
