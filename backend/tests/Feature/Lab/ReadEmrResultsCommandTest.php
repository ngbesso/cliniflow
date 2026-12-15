<?php

use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Domain\ReferenceRange;
use Tests\Doubles\Lab\InMemoryEmrGateway;

beforeEach(function () {
    $this->emr = new InMemoryEmrGateway;
    $this->app->instance(EmrGateway::class, $this->emr);

    $this->emr->add(LabResult::fromEmr(
        'lab-0001', 'TREJ85061512', '2823-3', 'Potassium', 5.8, 'mmol/L',
        ReferenceRange::between(3.5, 5.0), new DateTimeImmutable('2026-12-13T14:20:00Z'),
    ), new DateTimeImmutable('2026-12-13T14:35:00Z'));
    $this->emr->add(LabResult::fromEmr(
        'lab-0007', 'ROYM90010101', '1988-5', 'Protéine C réactive', 4.0, 'mg/L',
        ReferenceRange::between(null, 10.0), new DateTimeImmutable('2026-12-13T15:05:00Z'),
    ), new DateTimeImmutable('2026-12-13T15:21:00Z'));
});

it('lists the results of the EMR with a masked NAM', function () {
    $this->artisan('emr:read')
        ->expectsTable(
            ['Identifiant', 'NAM', 'Analyse', 'Valeur', 'Intervalle', 'Prélevé le'],
            [
                ['lab-0001', '•••• •••• 1512', 'Potassium (2823-3)', '5.8 mmol/L', '3.5 – 5', '2026-12-13 14:20'],
                ['lab-0007', '•••• •••• 0101', 'Protéine C réactive (1988-5)', '4 mg/L', '≤ 10', '2026-12-13 15:05'],
            ],
        )
        ->expectsOutput('2 résultat(s) lu(s).')
        ->assertSuccessful();
});

it('only lists the results updated since the given date', function () {
    $this->artisan('emr:read', ['--since' => '2026-12-13T15:00:00Z'])
        ->expectsOutput('1 résultat(s) lu(s).')
        ->assertSuccessful();

    expect($this->emr->calls[0]?->format(DATE_ATOM))->toBe('2026-12-13T15:00:00+00:00');
});

it('refuses an unreadable date', function () {
    $this->artisan('emr:read', ['--since' => 'hier soir'])
        ->expectsOutput('Date invalide pour --since : utiliser le format ISO 8601.')
        ->assertExitCode(2);

    expect($this->emr->calls)->toBe([]);
});

it('says so when the EMR is unavailable', function () {
    $this->emr->breakDown();

    $this->artisan('emr:read')
        ->expectsOutput('DME indisponible : panne simulée.')
        ->assertFailed();
});
