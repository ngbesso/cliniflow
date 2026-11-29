<?php

namespace App\Features\Patient\Infrastructure\Http;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\RegisterPatient\RegisterPatientOutput;
use App\Features\Patient\Domain\Exceptions\PatientValidationError;
use Illuminate\Http\JsonResponse;

/**
 * Traduit le résultat du cas d'usage en réponse HTTP.
 */
final class RegisterPatientPresenter
{
    public function created(RegisterPatientOutput $patient): JsonResponse
    {
        return new JsonResponse(['data' => $this->patient($patient)], JsonResponse::HTTP_CREATED);
    }

    /**
     * Même forme qu'une erreur de validation Laravel : le front affiche
     * le message sous le champ concerné.
     */
    public function invalid(PatientValidationError $error): JsonResponse
    {
        return new JsonResponse([
            'message' => $error->getMessage(),
            'errors' => [$error->field() => [$error->getMessage()]],
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function alreadyRegistered(PatientAlreadyRegistered $conflict): JsonResponse
    {
        return new JsonResponse([
            'message' => $conflict->getMessage(),
            'existingPatient' => $this->patient(RegisterPatientOutput::fromPatient($conflict->existing)),
        ], JsonResponse::HTTP_CONFLICT);
    }

    /**
     * @return array{id: string, lastName: string, firstName: string, birthDate: string}
     */
    private function patient(RegisterPatientOutput $patient): array
    {
        return [
            'id' => $patient->id,
            'lastName' => $patient->lastName,
            'firstName' => $patient->firstName,
            'birthDate' => $patient->birthDate,
        ];
    }
}
