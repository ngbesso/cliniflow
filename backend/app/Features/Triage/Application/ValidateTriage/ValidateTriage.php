<?php

namespace App\Features\Triage\Application\ValidateTriage;

use App\Features\Shared\Application\Clock;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;

final readonly class ValidateTriage
{
    public function __construct(
        private TriageRepository $triages,
        private Clock $clock,
    ) {}

    /**
     * @throws TriageNotFound
     * @throws TriageAlreadyValidated
     */
    public function __invoke(string $triageId, int $nurseId): TriageOutput
    {
        $triage = $this->triages->findById($triageId) ?? throw new TriageNotFound;

        $validated = $triage->validate($nurseId, $this->clock->now());

        $this->triages->save($validated);

        return TriageOutput::fromTriage($validated);
    }
}
