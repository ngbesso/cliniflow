<?php

use App\Features\Patient\Domain\Exceptions\InvalidNam;
use App\Features\Patient\Domain\Nam;

it('accepts four letters followed by eight digits', function () {
    expect(Nam::fromString('TREJ85120112')->value())->toBe('TREJ85120112');
});

it('normalizes case and spaces', function () {
    expect(Nam::fromString(' trej 8512 0112 ')->value())->toBe('TREJ85120112');
});

it('rejects a badly formatted NAM', function (string $nam) {
    Nam::fromString($nam);
})->throws(InvalidNam::class, 'Le NAM doit contenir 4 lettres suivies de 8 chiffres.')->with([
    'empty' => '',
    'too short' => 'TREJ8512011',
    'too long' => 'TREJ851201123',
    'digits first' => '85120112TREJ',
    'three letters' => 'TRE985120112',
    'accented letter' => 'TRÉJ85120112',
    'symbol' => 'TREJ-8512011',
]);

it('reports the nam field', function () {
    expect(fn () => Nam::fromString('faux'))
        ->toThrow(fn (InvalidNam $exception) => expect($exception->field())->toBe('nam'));
});

it('compares by value', function () {
    expect(Nam::fromString('TREJ85120112')->equals(Nam::fromString('trej 8512 0112')))->toBeTrue()
        ->and(Nam::fromString('TREJ85120112')->equals(Nam::fromString('TREJ85120113')))->toBeFalse();
});

it('masks all but the last four digits', function () {
    expect(Nam::fromString('TREJ85120112')->masked())->toBe('•••• •••• 0112');
});
