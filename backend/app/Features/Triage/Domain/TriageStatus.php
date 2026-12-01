<?php

namespace App\Features\Triage\Domain;

enum TriageStatus: string
{
    /** Saisi, encore modifiable. */
    case InProgress = 'in_progress';

    /** Validé par l'infirmière : le patient entre dans la file (TRI-2). */
    case Validated = 'validated';

    /** Pris en charge par un médecin : le patient sort de la file (QUE-2). */
    case TakenInCharge = 'taken_in_charge';
}
