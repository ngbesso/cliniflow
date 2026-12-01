<?php

namespace App\Features\Triage\Application\WaitingQueue;

use App\Features\Shared\Application\ClinicCalendar;
use App\Features\Shared\Application\Clock;
use App\Features\Shared\Domain\Age;
use App\Features\Triage\Application\Ports\WaitingQueue;
use DateTimeImmutable;

final readonly class ListWaitingQueue
{
    public function __construct(
        private WaitingQueue $queue,
        private Clock $clock,
        private ClinicCalendar $calendar,
    ) {}

    /**
     * @return list<WaitingPatient>
     */
    public function __invoke(): array
    {
        $now = $this->clock->now();
        $today = $this->calendar->today();

        return array_map(fn (QueueEntry $entry) => new WaitingPatient(
            triageId: $entry->triageId,
            patientId: $entry->patientId,
            lastName: $entry->lastName,
            firstName: $entry->firstName,
            age: Age::inYears($entry->birthDate, $today),
            priority: $entry->priority->value,
            priorityLabel: $entry->priority->label(),
            targetMinutes: $entry->priority->targetMinutes(),
            validatedAt: $entry->validatedAt->format(DATE_ATOM),
            waitingMinutes: $this->minutesBetween($entry->validatedAt, $now),
        ), $this->queue->entries());
    }

    private function minutesBetween(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        return max(0, intdiv($to->getTimestamp() - $from->getTimestamp(), 60));
    }
}
