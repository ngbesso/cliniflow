<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Exceptions\PatientAlreadyTakenInCharge;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Features\Triage\Domain\Exceptions\TriageNotValidated;
use Illuminate\Http\JsonResponse;

final class TriagePresenter
{
    public function created(TriageOutput $triage): JsonResponse
    {
        return new JsonResponse(['data' => $this->triage($triage)], JsonResponse::HTTP_CREATED);
    }

    public function ok(TriageOutput $triage): JsonResponse
    {
        return new JsonResponse(['data' => $this->triage($triage)]);
    }

    public function alreadyValidated(TriageAlreadyValidated $error): JsonResponse
    {
        return new JsonResponse(['message' => $error->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function notValidated(TriageNotValidated $error): JsonResponse
    {
        return new JsonResponse(['message' => $error->getMessage()], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function alreadyTakenInCharge(PatientAlreadyTakenInCharge $conflict): JsonResponse
    {
        return new JsonResponse(['message' => $conflict->getMessage()], JsonResponse::HTTP_CONFLICT);
    }

    public function triageNotFound(TriageNotFound $error): JsonResponse
    {
        return new JsonResponse(['message' => $error->getMessage()], JsonResponse::HTTP_NOT_FOUND);
    }

    public function invalid(InvalidVitalSign $error): JsonResponse
    {
        return new JsonResponse([
            'message' => $error->getMessage(),
            'errors' => [$error->field() => [$error->getMessage()]],
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function alreadyInProgress(TriageAlreadyInProgress $conflict): JsonResponse
    {
        return new JsonResponse([
            'message' => $conflict->getMessage(),
            'existingTriage' => $this->triage(TriageOutput::fromTriage($conflict->existing)),
        ], JsonResponse::HTTP_CONFLICT);
    }

    public function patientNotFound(PatientNotFound $error): JsonResponse
    {
        return new JsonResponse(['message' => $error->getMessage()], JsonResponse::HTTP_NOT_FOUND);
    }

    /**
     * @return array<string, mixed>
     */
    private function triage(TriageOutput $triage): array
    {
        return [
            'id' => $triage->id,
            'patientId' => $triage->patientId,
            'nurseId' => $triage->nurseId,
            'priority' => $triage->priority,
            'priorityLabel' => $triage->priorityLabel,
            'targetMinutes' => $triage->targetMinutes,
            'reasons' => $triage->reasons,
            'vitals' => $triage->vitals,
            'symptoms' => $triage->symptoms,
            'measuredBy' => $triage->measuredBy,
            'measuredAt' => $triage->measuredAt,
            'history' => $triage->history,
            'status' => $triage->status,
            'recordedAt' => $triage->recordedAt,
            'validatedBy' => $triage->validatedBy,
            'validatedAt' => $triage->validatedAt,
            'takenInChargeBy' => $triage->takenInChargeBy,
            'takenInChargeAt' => $triage->takenInChargeAt,
        ];
    }
}
