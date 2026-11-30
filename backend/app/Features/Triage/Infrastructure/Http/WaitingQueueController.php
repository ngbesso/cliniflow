<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\WaitingQueue\ListWaitingQueue;
use App\Features\Triage\Application\WaitingQueue\WaitingPatient;
use Illuminate\Http\JsonResponse;

final readonly class WaitingQueueController
{
    public function __construct(private ListWaitingQueue $listWaitingQueue) {}

    public function __invoke(): JsonResponse
    {
        $patients = ($this->listWaitingQueue)();

        return new JsonResponse([
            'data' => array_map(fn (WaitingPatient $patient) => [
                'triageId' => $patient->triageId,
                'patient' => [
                    'id' => $patient->patientId,
                    'lastName' => $patient->lastName,
                    'firstName' => $patient->firstName,
                    'age' => $patient->age,
                ],
                'priority' => $patient->priority,
                'priorityLabel' => $patient->priorityLabel,
                'targetMinutes' => $patient->targetMinutes,
                'validatedAt' => $patient->validatedAt,
                'waitingMinutes' => $patient->waitingMinutes,
            ], $patients),
            'meta' => ['count' => count($patients)],
        ]);
    }
}
