<?php

namespace App\Features\Patient\Infrastructure\Http;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\RegisterPatient\RegisterPatient;
use App\Features\Patient\Domain\Exceptions\PatientValidationError;
use Illuminate\Http\JsonResponse;

final readonly class RegisterPatientController
{
    public function __construct(
        private RegisterPatient $registerPatient,
        private RegisterPatientPresenter $presenter,
    ) {}

    public function __invoke(RegisterPatientRequest $request): JsonResponse
    {
        try {
            return $this->presenter->created(($this->registerPatient)($request->toInput()));
        } catch (PatientValidationError $error) {
            return $this->presenter->invalid($error);
        } catch (PatientAlreadyRegistered $conflict) {
            return $this->presenter->alreadyRegistered($conflict);
        }
    }
}
