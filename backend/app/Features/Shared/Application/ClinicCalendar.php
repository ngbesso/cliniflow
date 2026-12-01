<?php

namespace App\Features\Shared\Application;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Donne le jour courant à la clinique. Pour un horodatage, utiliser Clock.
 */
final readonly class ClinicCalendar
{
    public function __construct(
        private Clock $clock,
        private DateTimeZone $timezone,
    ) {}

    /**
     * Date civile, représentée à minuit UTC comme les dates de naissance.
     * Ce n'est pas l'instant où la journée commence à la clinique.
     */
    public function today(): DateTimeImmutable
    {
        $day = $this->clock->now()->setTimezone($this->timezone)->format('Y-m-d');

        return new DateTimeImmutable($day.' 00:00:00 UTC');
    }
}
