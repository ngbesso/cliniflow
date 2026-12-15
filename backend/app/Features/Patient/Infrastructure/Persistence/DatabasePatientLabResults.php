<?php

namespace App\Features\Patient\Infrastructure\Persistence;

use App\Features\Patient\Application\Ports\PatientLabResults;
use App\Features\Patient\Application\ViewPatientRecord\LabResult;
use App\Features\Patient\Application\ViewPatientRecord\LabResults;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class DatabasePatientLabResults implements PatientLabResults
{
    public function recent(string $patientId, int $limit): LabResults
    {
        $query = DB::table('lab_results')->where('patient_id', $patientId);

        $total = $query->count();

        $results = $query
            ->orderByDesc('observed_at')
            // À la même heure de prélèvement, un ordre stable.
            ->orderBy('label')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (object $row) => new LabResult(
                id: (string) $row->id,
                observedAt: CarbonImmutable::parse((string) $row->observed_at, 'UTC')->toDateTimeImmutable(),
                code: (string) $row->code,
                label: (string) $row->label,
                value: (float) $row->value,
                unit: (string) $row->unit,
                referenceLow: $row->reference_low === null ? null : (float) $row->reference_low,
                referenceHigh: $row->reference_high === null ? null : (float) $row->reference_high,
            ))
            ->all();

        return new LabResults(array_values($results), $total);
    }
}
