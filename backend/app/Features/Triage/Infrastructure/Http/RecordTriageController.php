<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\RecordTriage\RecordTriage;
use App\Features\Triage\Application\RecordTriage\RecordTriageInput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use Illuminate\Http\JsonResponse;

final readonly class RecordTriageController
{
    public function __construct(
        private RecordTriage $recordTriage,
        private TriagePresenter $presenter,
    ) {}

    public function __invoke(TriageMeasurementRequest $request, string $patient): JsonResponse
    {
        $nurseId = (int) $request->user()?->getAuthIdentifier();

        try {
            return $this->presenter->created(($this->recordTriage)(new RecordTriageInput($patient, $nurseId, $request->measurement())));
        } catch (PatientNotFound $error) {
            return $this->presenter->patientNotFound($error);
        } catch (InvalidVitalSign $error) {
            return $this->presenter->invalid($error);
        } catch (TriageAlreadyInProgress $conflict) {
            return $this->presenter->alreadyInProgress($conflict);
        }
    }
}
