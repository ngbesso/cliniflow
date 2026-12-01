<?php

namespace App\Features\Triage\Application\DoctorPatients;

use App\Features\Shared\Application\Clock;
use App\Features\Triage\Application\Ports\DoctorPatients;

final readonly class ListDoctorPatients
{
    public function __construct(
        private DoctorPatients $patients,
        private Clock $clock,
    ) {}

    /**
     * @return list<DoctorPatient>
     */
    public function __invoke(int $doctorId): array
    {
        $now = $this->clock->now();

        return array_map(fn (DoctorPatientEntry $entry) => new DoctorPatient(
            triageId: $entry->triageId,
            patientId: $entry->patientId,
            lastName: $entry->lastName,
            firstName: $entry->firstName,
            age: $entry->birthDate->diff($now)->y,
            priority: $entry->priority->value,
            priorityLabel: $entry->priority->label(),
            takenInChargeAt: $entry->takenInChargeAt->format(DATE_ATOM),
        ), $this->patients->ofDoctor($doctorId));
    }
}
