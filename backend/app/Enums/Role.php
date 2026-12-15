<?php

namespace App\Enums;

enum Role: string
{
    case Nurse = 'nurse';
    case Doctor = 'doctor';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Nurse => 'Infirmière',
            self::Doctor => 'Médecin',
            self::Admin => 'Administrateur',
        };
    }

    /**
     * @return list<Ability>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Nurse => [Ability::RegisterPatient, Ability::SearchPatients, Ability::PerformTriage],
            self::Doctor => [Ability::RegisterPatient, Ability::SearchPatients, Ability::ViewQueue, Ability::TakeChargeOfPatient, Ability::ViewPatientRecord, Ability::ViewTriageHistory, Ability::ViewLabResults],
            self::Admin => [Ability::ManageAccounts, Ability::ViewAuditLog],
        };
    }

    public function can(Ability $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }
}
