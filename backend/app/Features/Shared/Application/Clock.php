<?php

namespace App\Features\Shared\Application;

use DateTimeImmutable;

interface Clock
{
    public function now(): DateTimeImmutable;
}
