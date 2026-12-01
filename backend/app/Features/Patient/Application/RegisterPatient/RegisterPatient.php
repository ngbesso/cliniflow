<?php

namespace App\Features\Patient\Application\RegisterPatient;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Patient\Application\Exceptions\PatientAlreadyRegistered;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Domain\Exceptions\InvalidBirthDate;
use App\Features\Patient\Domain\Exceptions\PatientValidationError;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;
use App\Features\Shared\Application\ClinicCalendar;
use App\Features\Shared\Application\Transaction;
use DateTimeImmutable;

final readonly class RegisterPatient
{
    public function __construct(
        private PatientRepository $patients,
        private ClinicCalendar $calendar,
        private AuditLog $audit,
        private Transaction $transaction,
    ) {}

    /**
     * @throws PatientValidationError
     * @throws PatientAlreadyRegistered
     */
    public function __invoke(RegisterPatientInput $input): RegisterPatientOutput
    {
        try {
            return $this->register($input);
        } catch (PatientAlreadyRegistered $conflict) {
            // La réponse montre l'identité du patient existant : c'est un
            // accès à son dossier. On le journalise ici, car la transaction
            // du nouveau dossier a pu être annulée.
            $this->audit->record(AuditAction::PatientIdentityViewed, $conflict->existing->id()->value());

            throw $conflict;
        }
    }

    private function register(RegisterPatientInput $input): RegisterPatientOutput
    {
        $nam = Nam::fromString($input->nam);

        $patient = Patient::register(
            PatientId::generate(),
            $input->lastName,
            $input->firstName,
            $this->parseBirthDate($input->birthDate),
            $nam,
            $this->calendar->today(),
        );

        $existing = $this->patients->findByNam($nam);

        if ($existing !== null) {
            throw new PatientAlreadyRegistered($existing);
        }

        $this->transaction->run(function () use ($patient) {
            $this->patients->add($patient);
            $this->audit->record(AuditAction::PatientRegistered, $patient->id()->value());
        });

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
