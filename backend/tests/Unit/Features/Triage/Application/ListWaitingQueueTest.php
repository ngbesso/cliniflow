<?php

use App\Features\Shared\Application\ClinicCalendar;
use App\Features\Triage\Application\WaitingQueue\ListWaitingQueue;
use App\Features\Triage\Application\WaitingQueue\QueueEntry;
use App\Features\Triage\Domain\Priority;
use Tests\Doubles\FixedClock;
use Tests\Doubles\Triage\InMemoryWaitingQueue;

function queueEntry(string $birthDate, string $validatedAt, Priority $priority = Priority::P3): QueueEntry
{
    return new QueueEntry(
        triageId: 't1',
        patientId: 'p1',
        lastName: 'Tremblay',
        firstName: 'Julie',
        birthDate: new DateTimeImmutable($birthDate),
        priority: $priority,
        validatedAt: new DateTimeImmutable($validatedAt),
    );
}

function listQueue(array $entries, string $now = '2026-11-30T11:00:00-05:00'): array
{
    $clock = new FixedClock(new DateTimeImmutable($now));
    $calendar = new ClinicCalendar($clock, new DateTimeZone('America/Toronto'));

    return (new ListWaitingQueue(new InMemoryWaitingQueue($entries), $clock, $calendar))();
}

it('gives the age of each patient', function (string $birthDate, int $age) {
    expect(listQueue([queueEntry($birthDate, '2026-11-30T10:30:00-05:00')])[0]->age)->toBe($age);
})->with([
    'birthday tomorrow' => ['1985-12-01', 40],
    'birthday today' => ['1985-11-30', 41],
    'newborn' => ['2026-11-29', 0],
]);

it('changes the age at midnight at the clinic', function (string $now, int $age) {
    expect(listQueue([queueEntry('1985-12-01', '2026-11-30T10:30:00-05:00')], $now)[0]->age)->toBe($age);
})->with([
    'evening before the birthday' => ['2026-12-01T03:09:00Z', 40],
    'birthday, at midnight' => ['2026-12-01T05:00:00Z', 41],
]);

it('keeps the waiting time right when the clocks go back', function () {
    // 1 h 30 EDT puis 1 h 30 EST : une heure s'est écoulée.
    $patient = listQueue([queueEntry('1985-11-01', '2026-11-01T01:30:00-04:00')], '2026-11-01T01:30:00-05:00')[0];

    expect($patient->waitingMinutes)->toBe(60)
        ->and($patient->age)->toBe(41);
});

it('gives the waiting time in whole minutes since validation', function () {
    $patient = listQueue([queueEntry('1985-12-01', '2026-11-30T10:47:30-05:00')])[0];

    expect($patient->waitingMinutes)->toBe(12)
        ->and($patient->validatedAt)->toBe('2026-11-30T10:47:30-05:00');
});

it('describes the priority and its target delay', function () {
    $patient = listQueue([queueEntry('1985-12-01', '2026-11-30T10:30:00-05:00', Priority::P2)])[0];

    expect($patient->priority)->toBe(2)
        ->and($patient->priorityLabel)->toBe('Très urgent')
        ->and($patient->targetMinutes)->toBe(15);
});

it('keeps the order of the queue', function () {
    $first = new QueueEntry('t1', 'p1', 'Roy', 'Marc', new DateTimeImmutable('1990-01-01'), Priority::P1, new DateTimeImmutable('2026-11-30T10:50:00-05:00'));
    $second = new QueueEntry('t2', 'p2', 'Gagnon', 'Julie', new DateTimeImmutable('1990-01-01'), Priority::P4, new DateTimeImmutable('2026-11-30T10:10:00-05:00'));

    expect(array_map(fn ($p) => $p->triageId, listQueue([$first, $second])))->toBe(['t1', 't2']);
});

it('returns an empty list when nobody is waiting', function () {
    expect(listQueue([]))->toBe([]);
});
