<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\DoctorPatients\DoctorPatient;
use App\Features\Triage\Application\DoctorPatients\ListDoctorPatients;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class DoctorPatientsController
{
    public function __construct(private ListDoctorPatients $listDoctorPatients) {}

    public function __invoke(Request $request): JsonResponse
    {
        // Toujours le médecin connecté : l'identifiant ne vient jamais de la requête.
        $patients = ($this->listDoctorPatients)((int) $request->user()?->getAuthIdentifier());

        return new JsonResponse([
            'data' => array_map(fn (DoctorPatient $patient) => [
                'triageId' => $patient->triageId,
                'patient' => [
                    'id' => $patient->patientId,
                    'lastName' => $patient->lastName,
                    'firstName' => $patient->firstName,
                    'age' => $patient->age,
                ],
                'priority' => $patient->priority,
                'priorityLabel' => $patient->priorityLabel,
                'takenInChargeAt' => $patient->takenInChargeAt,
            ], $patients),
            'meta' => ['count' => count($patients)],
        ]);
    }
}
