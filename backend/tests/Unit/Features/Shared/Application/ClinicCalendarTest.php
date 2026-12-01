<?php

use App\Features\Shared\Application\ClinicCalendar;
use Tests\Doubles\FixedClock;

function clinicToday(string $now, string $timezone = 'America/Toronto'): string
{
    $calendar = new ClinicCalendar(
        new FixedClock(new DateTimeImmutable($now)),
        new DateTimeZone($timezone),
    );

    return $calendar->today()->format(DATE_ATOM);
}

it('gives the current day at the clinic, as a date at midnight UTC', function (string $now, string $today) {
    expect(clinicToday($now))->toBe("{$today}T00:00:00+00:00");
})->with([
    'evening, already tomorrow in UTC' => ['2026-12-01T03:09:00Z', '2026-11-30'],
    'last second of the day' => ['2026-12-01T04:59:59Z', '2026-11-30'],
    'midnight at the clinic' => ['2026-12-01T05:00:00Z', '2026-12-01'],
    'instant given with another offset' => ['2026-12-01T04:09:00+01:00', '2026-11-30'],
]);

it('follows daylight saving time', function (string $now, string $today) {
    expect(clinicToday($now))->toBe("{$today}T00:00:00+00:00");
})->with([
    // 8 mars 2026 : la journée commence à UTC-5 et finit à UTC-4.
    'spring, before the first midnight (23:59 EST)' => ['2026-03-08T04:59:59Z', '2026-03-07'],
    'spring, first midnight (00:00 EST)' => ['2026-03-08T05:00:00Z', '2026-03-08'],
    'spring, before the next midnight (23:59 EDT)' => ['2026-03-09T03:59:59Z', '2026-03-08'],
    'spring, next midnight (00:00 EDT)' => ['2026-03-09T04:00:00Z', '2026-03-09'],
    // 1er novembre 2026 : la journée commence à UTC-4 et finit à UTC-5.
    'autumn, before the first midnight (23:59 EDT)' => ['2026-11-01T03:59:59Z', '2026-10-31'],
    'autumn, first midnight (00:00 EDT)' => ['2026-11-01T04:00:00Z', '2026-11-01'],
    'autumn, before the next midnight (23:59 EST)' => ['2026-11-02T04:59:59Z', '2026-11-01'],
    'autumn, next midnight (00:00 EST)' => ['2026-11-02T05:00:00Z', '2026-11-02'],
]);

it('uses the configured time zone', function () {
    expect(clinicToday('2026-11-30T15:00:00Z', 'Asia/Tokyo'))->toBe('2026-12-01T00:00:00+00:00');
});
