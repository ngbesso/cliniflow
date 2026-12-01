<?php

namespace App\Features\Audit\Application\Ports;

use App\Features\Audit\Domain\AuditAction;

/**
 * Journal des accès aux dossiers. On peut seulement y ajouter des entrées.
 *
 * L'adapter ajoute lui-même l'auteur, l'adresse IP et l'heure : un cas d'usage
 * ne peut ni les oublier ni les falsifier. Il n'y a aucun champ libre, donc
 * aucune donnée médicale ne peut s'y glisser.
 */
interface AuditLog
{
    /**
     * Ajoute une entrée par patient : toutes, ou aucune.
     *
     * Lève une exception en cas d'échec. Ne jamais l'ignorer : sans trace,
     * l'action est annulée et aucune donnée n'est montrée.
     */
    public function record(AuditAction $action, string ...$patientIds): void;
}
