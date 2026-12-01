<?php

namespace App\Features\Shared\Infrastructure;

use App\Features\Shared\Application\Transaction;
use Closure;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseTransaction implements Transaction
{
    public function run(Closure $work): mixed
    {
        return DB::transaction($work);
    }
}
