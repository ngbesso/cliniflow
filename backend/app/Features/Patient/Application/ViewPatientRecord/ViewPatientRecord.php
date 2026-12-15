<?php

namespace App\Features\Patient\Application\ViewPatientRecord;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Patient\Application\Exceptions\PatientNotFound;
use App\Features\Patient\Application\Ports\PatientLabResults;
use App\Features\Patient\Application\Ports\PatientRepository;
use App\Features\Patient\Application\Ports\PatientTriages;
use App\Features\Patient\Domain\PatientId;
use App\Features\Shared\Application\ClinicCalendar;
use App\Features\Shared\Domain\Age;

final readonly class ViewPatientRecord
{
    /** Triages passés montrés dans le dossier ; les autres sont dans l'historique. */
    public const int RECENT_PAST_TRIAGES = 5;

    /** Résultats de laboratoire montrés dans le dossier, les plus récents. */
    public const int RECENT_LAB_RESULTS = 20;

    public function __construct(
        private PatientRepository $patients,
        private PatientTriages $triages,
        private PatientLabResults $labResults,
        private AuditLog $audit,
        private ClinicCalendar $calendar,
    ) {}

    /**
     * @throws PatientNotFound
     */
    public function __invoke(string $patientId): PatientRecord
    {
        $patient = $this->patients->findById(PatientId::fromString($patientId)) ?? throw new PatientNotFound;
        $id = $patient->id()->value();

        $current = $this->triages->latest($id);
        $past = $current === null
            ? PastTriages::none()
            : $this->triages->before($id, $current->id, self::RECENT_PAST_TRIAGES);
        $labResults = $this->labResults->recent($id, self::RECENT_LAB_RESULTS);

        // Avant de renvoyer les données : si l'audit échoue, rien n'est montré.
        $this->audit->record(AuditAction::PatientRecordViewed, $id);

        return new PatientRecord(
            id: $id,
            lastName: $patient->lastName(),
            firstName: $patient->firstName(),
            birthDate: $patient->birthDate()->format('Y-m-d'),
            age: Age::inYears($patient->birthDate(), $this->calendar->today()),
            maskedNam: $patient->nam()->masked(),
            currentTriage: $current,
            pastTriages: $past,
            labResults: $labResults,
        );
    }
}
