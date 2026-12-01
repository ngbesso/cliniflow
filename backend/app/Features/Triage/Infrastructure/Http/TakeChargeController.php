<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\TakeCharge\TakeCharge;
use App\Features\Triage\Domain\Exceptions\PatientAlreadyTakenInCharge;
use App\Features\Triage\Domain\Exceptions\TriageNotValidated;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class TakeChargeController
{
    public function __construct(
        private TakeCharge $takeCharge,
        private TriagePresenter $presenter,
    ) {}

    public function __invoke(Request $request, string $triage): JsonResponse
    {
        $doctorId = (int) $request->user()?->getAuthIdentifier();

        try {
            return $this->presenter->ok(($this->takeCharge)($triage, $doctorId));
        } catch (TriageNotFound $error) {
            return $this->presenter->triageNotFound($error);
        } catch (TriageNotValidated $error) {
            return $this->presenter->notValidated($error);
        } catch (PatientAlreadyTakenInCharge $conflict) {
            return $this->presenter->alreadyTakenInCharge($conflict);
        }
    }
}
