<?php

namespace App\Enums;

enum Ability: string
{
    case RegisterPatient = 'register-patient';
    case SearchPatients = 'search-patients';
    case PerformTriage = 'perform-triage';
    case ViewQueue = 'view-queue';
    case TakeChargeOfPatient = 'take-charge-of-patient';
    case ViewPatientRecord = 'view-patient-record';
    case ViewTriageHistory = 'view-triage-history';
    case ViewLabResults = 'view-lab-results';
    case ManageAccounts = 'manage-accounts';
    case ViewAuditLog = 'view-audit-log';
}
