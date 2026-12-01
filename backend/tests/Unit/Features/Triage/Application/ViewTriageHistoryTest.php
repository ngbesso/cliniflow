<?php

use App\Features\Audit\Domain\AuditAction;
use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\TriageHistory\PastTriage;
use App\Features\Triage\Application\TriageHistory\PatientIdentity;
use App\Features\Triage\Application\TriageHistory\ViewTriageHistory;
use App\Features\Triage\Domain\Priority;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\Triage\InMemoryTriageHistory;

/**
 * Historique de $count triages, t1 étant le plus récent.
 */
function historyOf(int $count, InMemoryAuditLog $audit = new InMemoryAuditLog): ViewTriageHistory
{
    $triages = array_map(fn (int $i) => new PastTriage(
        "t{$i}",
        new DateTimeImmutable("2026-11-30 -{$i} days"),
        Priority::P3,
        'Julie Infirmière',
    ), $count === 0 ? [] : range(1, $count));

    return new ViewTriageHistory(
        new InMemoryTriageHistory(new PatientIdentity('p1', 'Tremblay', 'Julie'), $triages),
        $audit,
    );
}

it('returns 10 triages per page', function () {
    $first = historyOf(23)('p1');
    $last = historyOf(23)('p1', page: 3);

    expect($first->triages)->toHaveCount(10)
        ->and($first->triages[0]->triageId)->toBe('t1')
        ->and($first->total)->toBe(23)
        ->and($first->lastPage)->toBe(3)
        ->and($last->page)->toBe(3)
        ->and(array_column($last->triages, 'triageId'))->toBe(['t21', 't22', 't23']);
});

it('computes the last page at the limits', function (int $total, int $lastPage) {
    expect(historyOf($total)('p1')->lastPage)->toBe($lastPage);
})->with([[0, 1], [1, 1], [10, 1], [11, 2], [20, 2], [21, 3]]);

it('only returns the triages before the current visit', function () {
    $output = historyOf(3)('p1', beforeTriageId: 't1');

    expect(array_column($output->triages, 'triageId'))->toBe(['t2', 't3'])
        ->and($output->total)->toBe(2);
});

it('gives the identity of the patient even without any past triage', function () {
    $output = historyOf(0)('p1');

    expect($output->patient->lastName)->toBe('Tremblay')
        ->and($output->triages)->toBe([])
        ->and($output->total)->toBe(0);
});

it('refuses an unknown patient', function () {
    historyOf(1)('inconnu');
})->throws(PatientNotFound::class);

it('refuses a reference that is not a triage of this patient', function () {
    historyOf(1)('p1', beforeTriageId: 'autre');
})->throws(TriageNotFound::class);

it('records the access, even without any past triage', function () {
    $audit = new InMemoryAuditLog;

    historyOf(0, $audit)('p1');

    expect($audit->entries)->toBe([[AuditAction::TriageHistoryViewed, 'p1']]);
});

it('records nothing when nothing is shown', function () {
    $audit = new InMemoryAuditLog;

    expect(fn () => historyOf(1, $audit)('inconnu'))->toThrow(PatientNotFound::class)
        ->and(fn () => historyOf(1, $audit)('p1', beforeTriageId: 'autre'))->toThrow(TriageNotFound::class)
        ->and($audit->entries)->toBe([]);
});
