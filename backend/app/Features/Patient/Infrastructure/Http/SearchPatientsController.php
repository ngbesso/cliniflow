<?php

namespace App\Features\Patient\Infrastructure\Http;

use App\Features\Patient\Application\Exceptions\SearchTermTooShort;
use App\Features\Patient\Application\PatientSummary;
use App\Features\Patient\Application\SearchPatients\SearchPatients;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class SearchPatientsController
{
    public function __construct(private SearchPatients $searchPatients) {}

    public function __invoke(Request $request): JsonResponse
    {
        try {
            $output = ($this->searchPatients)($request->string('q')->toString());
        } catch (SearchTermTooShort $error) {
            return new JsonResponse([
                'message' => $error->getMessage(),
                'errors' => ['q' => [$error->getMessage()]],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse([
            'data' => array_map(fn (PatientSummary $patient) => [
                'id' => $patient->id,
                'lastName' => $patient->lastName,
                'firstName' => $patient->firstName,
                'birthDate' => $patient->birthDate,
            ], $output->patients),
            'meta' => ['exactMatch' => $output->exactMatch],
        ]);
    }
}
