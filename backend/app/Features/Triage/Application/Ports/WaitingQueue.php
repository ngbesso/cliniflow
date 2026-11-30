<?php

namespace App\Features\Triage\Application\Ports;

use App\Features\Triage\Application\WaitingQueue\QueueEntry;

/**
 * Lecture de la file d'attente des médecins.
 */
interface WaitingQueue
{
    /**
     * Patients dont le triage est validé, du plus urgent au moins urgent,
     * puis par heure de validation, puis par identifiant du triage.
     *
     * @return list<QueueEntry>
     */
    public function entries(): array;
}
