<?php

namespace App\Features\Triage\Application\DoctorPatients;

use App\Features\Shared\Application\ClinicCalendar;
use App\Features\Shared\Domain\Age;
use App\Features\Triage\Application\Ports\DoctorPatients;

final readonly class ListDoctorPatients
{
    public function __construct(
        private DoctorPatients $patients,
        private ClinicCalendar $calendar,
    ) {}

    /**
     * @return list<DoctorPatient>
     */
    public function __invoke(int $doctorId): array
    {
        $today = $this->calendar->today();

        return array_map(fn (DoctorPatientEntry $entry) => new DoctorPatient(
            triageId: $entry->triageId,
            patientId: $entry->patientId,
            lastName: $entry->lastName,
            firstName: $entry->firstName,
            age: Age::inYears($entry->birthDate, $today),
            priority: $entry->priority->value,
            priorityLabel: $entry->priority->label(),
            takenInChargeAt: $entry->takenInChargeAt->format(DATE_ATOM),
        ), $this->patients->ofDoctor($doctorId));
    }
}
