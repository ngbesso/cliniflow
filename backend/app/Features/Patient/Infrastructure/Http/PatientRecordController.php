<?php

namespace App\Features\Patient\Infrastructure\Http;

use App\Features\Patient\Application\Exceptions\PatientNotFound;
use App\Features\Patient\Application\ViewPatientRecord\CurrentTriage;
use App\Features\Patient\Application\ViewPatientRecord\LabResult;
use App\Features\Patient\Application\ViewPatientRecord\PastTriage;
use App\Features\Patient\Application\ViewPatientRecord\ViewPatientRecord;
use Illuminate\Http\JsonResponse;

final readonly class PatientRecordController
{
    public function __construct(private ViewPatientRecord $viewPatientRecord) {}

    public function __invoke(string $patient): JsonResponse
    {
        try {
            $record = ($this->viewPatientRecord)($patient);
        } catch (PatientNotFound $error) {
            return PatientRecordResponse::notFound($error);
        }

        return PatientRecordResponse::private([
            'data' => [
                'id' => $record->id,
                'lastName' => $record->lastName,
                'firstName' => $record->firstName,
                'birthDate' => $record->birthDate,
                'age' => $record->age,
                'maskedNam' => $record->maskedNam,
                'currentTriage' => $record->currentTriage === null ? null : $this->currentTriage($record->currentTriage),
                'pastTriages' => [
                    'data' => array_map(fn (PastTriage $triage) => [
                        'triageId' => $triage->id,
                        'recordedAt' => $triage->recordedAt->format(DATE_ATOM),
                        'priority' => $triage->priority,
                        'priorityLabel' => $triage->priorityLabel,
                        'nurseName' => $triage->nurseName,
                    ], $record->pastTriages->triages),
                    'total' => $record->pastTriages->total,
                ],
                'labResults' => [
                    'data' => array_map(fn (LabResult $result) => [
                        'id' => $result->id,
                        'observedAt' => $result->observedAt->format(DATE_ATOM),
                        'code' => $result->code,
                        'label' => $result->label,
                        'value' => $result->value,
                        'unit' => $result->unit,
                        'referenceLow' => $result->referenceLow,
                        'referenceHigh' => $result->referenceHigh,
                    ], $record->labResults->results),
                    'total' => $record->labResults->total,
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function currentTriage(CurrentTriage $triage): array
    {
        return [
            'id' => $triage->id,
            'status' => $triage->status,
            'priority' => $triage->priority,
            'priorityLabel' => $triage->priorityLabel,
            'reasons' => $triage->reasons,
            'vitals' => $triage->vitals,
            'symptoms' => $triage->symptoms,
            'recordedAt' => $triage->recordedAt->format(DATE_ATOM),
            'nurseName' => $triage->nurseName,
            'validatedAt' => $triage->validatedAt?->format(DATE_ATOM),
            'takenInChargeAt' => $triage->takenInChargeAt?->format(DATE_ATOM),
            'doctorName' => $triage->doctorName,
        ];
    }
}
