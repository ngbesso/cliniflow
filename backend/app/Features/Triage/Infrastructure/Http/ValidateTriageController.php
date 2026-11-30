<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\ValidateTriage\ValidateTriage;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class ValidateTriageController
{
    public function __construct(
        private ValidateTriage $validateTriage,
        private TriagePresenter $presenter,
    ) {}

    public function __invoke(Request $request, string $triage): JsonResponse
    {
        $nurseId = (int) $request->user()?->getAuthIdentifier();

        try {
            return $this->presenter->ok(($this->validateTriage)($triage, $nurseId));
        } catch (TriageNotFound $error) {
            return $this->presenter->triageNotFound($error);
        } catch (TriageAlreadyValidated $error) {
            return $this->presenter->alreadyValidated($error);
        }
    }
}
