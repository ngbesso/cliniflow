<?php

namespace App\Features\Triage\Application\ReviseTriage;

use App\Features\Shared\Application\Clock;
use App\Features\Triage\Application\Exceptions\TriageNotFound;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;

final readonly class ReviseTriage
{
    public function __construct(
        private TriageRepository $triages,
        private Clock $clock,
    ) {}

    /**
     * @throws TriageNotFound
     * @throws InvalidVitalSign
     * @throws TriageAlreadyValidated
     */
    public function __invoke(ReviseTriageInput $input): TriageOutput
    {
        $triage = $this->triages->findById($input->triageId) ?? throw new TriageNotFound;

        $revised = $triage->revise(
            $input->measurement->vitals(),
            $input->measurement->symptoms(),
            $input->nurseId,
            $this->clock->now(),
        );

        $this->triages->save($revised);

        return TriageOutput::fromTriage($revised);
    }
}
