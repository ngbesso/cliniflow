<?php

use App\Features\Shared\Domain\Age;

it('counts full years between two dates', function (string $birthDate, string $today, int $age) {
    expect(Age::inYears(new DateTimeImmutable($birthDate), new DateTimeImmutable($today)))->toBe($age);
})->with([
    'day before the birthday' => ['1985-12-01', '2026-11-30', 40],
    'birthday' => ['1985-12-01', '2026-12-01', 41],
    'born today' => ['2026-11-30', '2026-11-30', 0],
    'born on February 29, on February 28' => ['2004-02-29', '2026-02-28', 21],
    'born on February 29, on March 1' => ['2004-02-29', '2026-03-01', 22],
]);

it('only looks at the dates, whatever their time and time zone', function () {
    $birthDate = new DateTimeImmutable('1985-12-01 00:00', new DateTimeZone('UTC'));
    $today = new DateTimeImmutable('2026-12-01 00:00', new DateTimeZone('Asia/Tokyo'));

    expect(Age::inYears($birthDate, $today))->toBe(41);
});
