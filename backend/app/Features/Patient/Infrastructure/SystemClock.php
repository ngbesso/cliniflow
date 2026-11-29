<?php

namespace App\Features\Patient\Infrastructure;

use App\Features\Patient\Application\Ports\Clock;
use DateTimeImmutable;
use Illuminate\Support\Facades\Date;

final readonly class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return Date::now()->toDateTimeImmutable();
    }
}
