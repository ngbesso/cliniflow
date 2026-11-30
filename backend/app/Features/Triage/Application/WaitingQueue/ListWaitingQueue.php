<?php

namespace App\Features\Triage\Application\WaitingQueue;

use App\Features\Shared\Application\Clock;
use App\Features\Triage\Application\Ports\WaitingQueue;
use DateTimeImmutable;

final readonly class ListWaitingQueue
{
    public function __construct(
        private WaitingQueue $queue,
        private Clock $clock,
    ) {}

    /**
     * @return list<WaitingPatient>
     */
    public function __invoke(): array
    {
        $now = $this->clock->now();

        return array_map(fn (QueueEntry $entry) => new WaitingPatient(
            triageId: $entry->triageId,
            patientId: $entry->patientId,
            lastName: $entry->lastName,
            firstName: $entry->firstName,
            age: $this->age($entry->birthDate, $now),
            priority: $entry->priority->value,
            priorityLabel: $entry->priority->label(),
            targetMinutes: $entry->priority->targetMinutes(),
            validatedAt: $entry->validatedAt->format(DATE_ATOM),
            waitingMinutes: $this->minutesBetween($entry->validatedAt, $now),
        ), $this->queue->entries());
    }

    private function age(DateTimeImmutable $birthDate, DateTimeImmutable $now): int
    {
        return $birthDate->diff($now)->y;
    }

    private function minutesBetween(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        return max(0, intdiv($to->getTimestamp() - $from->getTimestamp(), 60));
    }
}
