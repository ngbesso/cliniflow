<?php

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\ImportLabResults\ImportLabResults;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Domain\ReferenceRange;
use Tests\Doubles\Lab\InMemoryEmrGateway;
use Tests\Doubles\Lab\InMemoryLabPatients;
use Tests\Doubles\Lab\InMemoryLabResultRepository;

function importedResult(string $externalId, string $nam, float $value = 5.8): LabResult
{
    return LabResult::fromEmr(
        $externalId, $nam, '2823-3', 'Potassium', $value, 'mmol/L',
        ReferenceRange::between(3.5, 5.0), new DateTimeImmutable('2026-12-13T14:20:00Z'),
    );
}

beforeEach(function () {
    $this->emr = new InMemoryEmrGateway;
    $this->results = new InMemoryLabResultRepository;
    $this->import = new ImportLabResults(
        $this->emr,
        new InMemoryLabPatients(['TREJ85061512' => 'patient-julie', 'ROYM90010101' => 'patient-marc']),
        $this->results,
    );
});

it('attaches each result to the patient with the same NAM', function () {
    $this->emr->add(importedResult('lab-1', 'TREJ85061512'), new DateTimeImmutable('2026-12-13 14:35'));
    $this->emr->add(importedResult('lab-2', 'ROYM90010101'), new DateTimeImmutable('2026-12-13 15:20'));

    $report = ($this->import)();

    expect($report->created)->toBe(2)
        ->and($this->results->stored['lab-1'][1])->toBe('patient-julie')
        ->and($this->results->stored['lab-2'][1])->toBe('patient-marc');
});

it('never duplicates a result imported twice', function () {
    $this->emr->add(importedResult('lab-1', 'TREJ85061512'), new DateTimeImmutable('2026-12-13 14:35'));

    ($this->import)();
    $second = ($this->import)();

    expect($this->results->stored)->toHaveCount(1)
        ->and($second->created)->toBe(0)
        ->and($second->unchanged)->toBe(1);
});

it('updates a result corrected by the laboratory', function () {
    $this->emr->add(importedResult('lab-1', 'TREJ85061512', 5.8), new DateTimeImmutable('2026-12-13 14:35'));
    ($this->import)();

    $this->emr->add(importedResult('lab-1', 'TREJ85061512', 4.9), new DateTimeImmutable('2026-12-13 16:00'));
    $report = ($this->import)();

    expect($report->updated)->toBe(1)
        ->and($this->results->stored)->toHaveCount(1)
        ->and($this->results->stored['lab-1'][0]->value)->toBe(4.9);
});

it('sets aside a result with an unknown NAM without blocking the others', function () {
    $this->emr->add(importedResult('lab-1', 'XXXX00000000'), new DateTimeImmutable('2026-12-13 14:35'));
    $this->emr->add(importedResult('lab-2', 'TREJ85061512'), new DateTimeImmutable('2026-12-13 15:20'));

    $report = ($this->import)();

    expect($report->unmatched)->toBe(['lab-1'])
        ->and($report->created)->toBe(1)
        ->and($report->read())->toBe(2)
        ->and(array_keys($this->results->stored))->toBe(['lab-2']);
});

it('only asks for the results updated since the given moment', function () {
    $since = new DateTimeImmutable('2026-12-13 15:00');

    ($this->import)($since);

    expect($this->emr->calls)->toBe([$since]);
});

it('imports nothing when the EMR is unavailable', function () {
    $this->emr->breakDown();

    expect(fn () => ($this->import)())->toThrow(EmrUnavailable::class)
        ->and($this->results->stored)->toBe([]);
});
