<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\ReviseTriage\ReviseTriage;
use App\Features\Triage\Application\ReviseTriage\ReviseTriageInput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use Illuminate\Http\JsonResponse;

final readonly class ReviseTriageController
{
    public function __construct(
        private ReviseTriage $reviseTriage,
        private TriagePresenter $presenter,
    ) {}

    public function __invoke(TriageMeasurementRequest $request, string $triage): JsonResponse
    {
        $nurseId = (int) $request->user()?->getAuthIdentifier();

        try {
            return $this->presenter->revised(
                ($this->reviseTriage)(new ReviseTriageInput($triage, $nurseId, $request->measurement())),
            );
        } catch (TriageNotFound $error) {
            return $this->presenter->triageNotFound($error);
        } catch (InvalidVitalSign $error) {
            return $this->presenter->invalid($error);
        } catch (TriageAlreadyValidated $error) {
            return $this->presenter->alreadyValidated($error);
        }
    }
}
