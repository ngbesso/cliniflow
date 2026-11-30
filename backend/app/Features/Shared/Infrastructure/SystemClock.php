<?php

namespace App\Features\Shared\Infrastructure;

use App\Features\Shared\Application\Clock;
use DateTimeImmutable;
use Illuminate\Support\Facades\Date;

final readonly class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return Date::now()->toDateTimeImmutable();
    }
}
