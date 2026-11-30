<?php

namespace App\Features\Triage\Application\RecordTriage;

use App\Features\Shared\Application\Clock;
use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Ports\PatientDirectory;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;

final readonly class RecordTriage
{
    public function __construct(
        private TriageRepository $triages,
        private PatientDirectory $patients,
        private Clock $clock,
    ) {}

    /**
     * @throws PatientNotFound
     * @throws InvalidVitalSign
     * @throws TriageAlreadyInProgress
     */
    public function __invoke(RecordTriageInput $input): TriageOutput
    {
        if (! $this->patients->exists($input->patientId)) {
            throw new PatientNotFound;
        }

        $vitals = $input->measurement->vitals();
        $symptoms = $input->measurement->symptoms();

        $existing = $this->triages->findInProgressForPatient($input->patientId);
        if ($existing !== null) {
            throw new TriageAlreadyInProgress($existing);
        }

        $triage = Triage::record(
            TriageId::generate(),
            $input->patientId,
            $input->nurseId,
            $vitals,
            $symptoms,
            $this->clock->now(),
        );

        $this->triages->add($triage);

        return TriageOutput::fromTriage($triage);
    }
}
