<?php

namespace App\Features\Triage\Application\RecordTriage;

use App\Features\Shared\Application\Clock;
use App\Features\Triage\Application\Exceptions\PatientNotFound;
use App\Features\Triage\Application\Exceptions\TriageAlreadyInProgress;
use App\Features\Triage\Application\Ports\PatientDirectory;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Application\TriageOutput;
use App\Features\Triage\Domain\Consciousness;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\Triage;
use App\Features\Triage\Domain\TriageId;
use App\Features\Triage\Domain\VitalSigns;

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

        $vitals = VitalSigns::create(
            spo2: $input->spo2,
            heartRate: $input->heartRate,
            respiratoryRate: $input->respiratoryRate,
            systolicBloodPressure: $input->systolicBloodPressure,
            temperature: $input->temperature,
            pain: $input->pain,
            consciousness: Consciousness::tryFrom($input->consciousness)
                ?? throw new InvalidVitalSign('Le niveau de conscience est inconnu.', 'consciousness'),
        );

        $symptoms = array_map(
            fn (string $code) => Symptom::tryFrom($code)
                ?? throw new InvalidVitalSign("Symptôme inconnu : {$code}.", 'symptoms'),
            $input->symptoms,
        );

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
