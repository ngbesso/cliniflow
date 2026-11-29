<?php

namespace App\Features\Patient\Application\RegisterPatient;

use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\Ports\Clock;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\Exceptions\InvalidBirthDate;
use App\Features\Patient\Domain\Exceptions\PatientValidationError;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;
use DateTimeImmutable;

final readonly class RegisterPatient
{
    public function __construct(
        private PatientRepository $patients,
        private Clock $clock,
    ) {}

    /**
     * @throws PatientValidationError
     * @throws PatientAlreadyRegistered
     */
    public function __invoke(RegisterPatientInput $input): RegisterPatientOutput
    {
        $nam = Nam::fromString($input->nam);

        $patient = Patient::register(
            PatientId::generate(),
            $input->lastName,
            $input->firstName,
            $this->parseBirthDate($input->birthDate),
            $nam,
            $this->clock->now(),
        );

        $existing = $this->patients->findByNam($nam);

        if ($existing !== null) {
            throw new PatientAlreadyRegistered($existing);
        }

        $this->patients->add($patient);

        return RegisterPatientOutput::fromPatient($patient);
    }

    private function parseBirthDate(string $birthDate): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);

        if ($date === false || $date->format('Y-m-d') !== $birthDate) {
            throw new InvalidBirthDate;
        }

        return $date;
    }
}
