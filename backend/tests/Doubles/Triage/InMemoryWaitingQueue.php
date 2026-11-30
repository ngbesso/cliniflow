<?php

namespace Tests\Doubles\Triage;

use App\Features\Triage\Application\Ports\WaitingQueue;
use App\Features\Triage\Application\WaitingQueue\QueueEntry;

final readonly class InMemoryWaitingQueue implements WaitingQueue
{
    /**
     * @param  list<QueueEntry>  $entries  déjà dans l'ordre de la file
     */
    public function __construct(private array $entries = []) {}

    public function entries(): array
    {
        return $this->entries;
    }
}
