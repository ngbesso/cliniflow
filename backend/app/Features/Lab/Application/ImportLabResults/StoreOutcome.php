<?php

namespace App\Features\Lab\Application\ImportLabResults;

enum StoreOutcome
{
    /** Nouveau résultat, ajouté au dossier. */
    case Created;

    /** Déjà importé, mais le laboratoire l'a corrigé depuis. */
    case Updated;

    /** Déjà importé, identique : rien n'a changé. */
    case Unchanged;
}
