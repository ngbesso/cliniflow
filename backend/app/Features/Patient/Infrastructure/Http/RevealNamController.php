<?php

namespace App\Features\Patient\Infrastructure\Http;

use App\Features\Patient\Application\Exceptions\PatientNotFound;
use App\Features\Patient\Application\RevealNam\RevealNam;
use Illuminate\Http\JsonResponse;

final readonly class RevealNamController
{
    public function __construct(private RevealNam $revealNam) {}

    public function __invoke(string $patient): JsonResponse
    {
        try {
            $nam = ($this->revealNam)($patient);
        } catch (PatientNotFound $error) {
            return PatientRecordResponse::notFound($error);
        }

        return PatientRecordResponse::private(['data' => ['nam' => $nam]]);
    }
}
