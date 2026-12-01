<?php

namespace App\Features\Triage\Infrastructure\Http;

use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\TriageHistory\PastTriage;
use App\Features\Triage\Application\TriageHistory\ViewTriageHistory;
use Illuminate\Http\JsonResponse;

final readonly class TriageHistoryController
{
    public function __construct(
        private ViewTriageHistory $viewTriageHistory,
        private TriagePresenter $presenter,
    ) {}

    public function __invoke(TriageHistoryRequest $request, string $patient): JsonResponse
    {
        try {
            $history = ($this->viewTriageHistory)($patient, $request->before(), $request->page());
        } catch (PatientNotFound $error) {
            return $this->presenter->patientNotFound($error);
        } catch (TriageNotFound $error) {
            return $this->presenter->triageNotFound($error);
        }

        return new JsonResponse([
            'data' => array_map(fn (PastTriage $triage) => [
                'triageId' => $triage->triageId,
                'recordedAt' => $triage->recordedAt->format(DATE_ATOM),
                'priority' => $triage->priority->value,
                'priorityLabel' => $triage->priority->label(),
                'nurseName' => $triage->nurseName,
            ], $history->triages),
            'meta' => [
                'patient' => [
                    'id' => $history->patient->id,
                    'lastName' => $history->patient->lastName,
                    'firstName' => $history->patient->firstName,
                ],
                'page' => $history->page,
                'lastPage' => $history->lastPage,
                'perPage' => $history->perPage,
                'total' => $history->total,
            ],
        ]);
    }
}
