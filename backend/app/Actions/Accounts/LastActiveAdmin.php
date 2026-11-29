<?php

namespace App\Actions\Accounts;

use RuntimeException;

final class LastActiveAdmin extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Impossible de désactiver le dernier administrateur actif.');
    }
}
