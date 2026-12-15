<?php

namespace App\Features\Patient\Infrastructure\Http;

use App\Features\Patient\Application\Exceptions\PatientNotFound;
use Illuminate\Http\JsonResponse;

/**
 * Réponses du dossier patient : jamais gardées en cache, ni par le
 * navigateur ni par un proxy.
 */
final class PatientRecordResponse
{
    /**
     * @param  array<string, mixed>  $body
     */
    public static function private(array $body): JsonResponse
    {
        return new JsonResponse($body, JsonResponse::HTTP_OK, ['Cache-Control' => 'no-store, private']);
    }

    /** Le message seul : aucun détail technique. */
    public static function notFound(PatientNotFound $error): JsonResponse
    {
        return new JsonResponse(['message' => $error->getMessage()], JsonResponse::HTTP_NOT_FOUND);
    }
}
