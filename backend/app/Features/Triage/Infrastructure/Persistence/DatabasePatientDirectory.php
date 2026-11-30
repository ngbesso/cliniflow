<?php

namespace App\Features\Triage\Infrastructure\Persistence;

use App\Features\Triage\Application\Ports\PatientDirectory;
use Illuminate\Support\Facades\DB;

final class DatabasePatientDirectory implements PatientDirectory
{
    public function exists(string $patientId): bool
    {
        return DB::table('patients')->where('id', $patientId)->exists();
    }
}
