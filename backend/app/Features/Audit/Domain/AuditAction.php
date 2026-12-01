<?php

namespace App\Features\Audit\Domain;

/**
 * Ce qu'une personne a fait sur un dossier. Le code est enregistré dans le
 * journal, qui ne peut pas être corrigé : ne jamais renommer une valeur.
 */
enum AuditAction: string
{
    case PatientRegistered = 'patient.registered';

    /** Identité affichée par une recherche ou signalée comme doublon. */
    case PatientIdentityViewed = 'patient.identity_viewed';

    case PatientTakenInCharge = 'patient.taken_in_charge';

    case TriageRecorded = 'triage.recorded';
    case TriageRevised = 'triage.revised';
    case TriageValidated = 'triage.validated';

    /** Triage ouvert montré à la place de celui qu'on voulait créer. */
    case TriageViewed = 'triage.viewed';

    case TriageHistoryViewed = 'triage.history_viewed';
}
