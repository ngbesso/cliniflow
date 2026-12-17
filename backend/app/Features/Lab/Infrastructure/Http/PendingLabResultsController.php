<?php

namespace App\Features\Lab\Infrastructure\Http;

use App\Features\Lab\Application\PendingLabResults\ListPendingLabResults;
use App\Features\Lab\Application\PendingLabResults\PendingLabResult;
use Illuminate\Http\JsonResponse;

final readonly class PendingLabResultsController
{
    public function __construct(private ListPendingLabResults $list) {}

    public function __invoke(): JsonResponse
    {
        $list = ($this->list)();

        return new JsonResponse([
            'data' => array_map(fn (PendingLabResult $pending) => [
                'id' => $pending->id,
                'externalId' => $pending->result->externalId,
                // Jamais le NAM complet : les 4 derniers caractères suffisent
                // pour retrouver le patient.
                'maskedNam' => '•••• •••• '.substr($pending->result->patientNam, -4),
                'code' => $pending->result->code,
                'label' => $pending->result->label,
                'value' => $pending->result->value,
                'unit' => $pending->result->unit,
                'referenceLow' => $pending->result->referenceRange->low,
                'referenceHigh' => $pending->result->referenceRange->high,
                'observedAt' => $pending->result->observedAt->format(DATE_ATOM),
                'receivedAt' => $pending->receivedAt->format(DATE_ATOM),
            ], $list->results),
            'meta' => ['total' => $list->total],
        ], headers: ['Cache-Control' => 'no-store, private']);
    }
}
