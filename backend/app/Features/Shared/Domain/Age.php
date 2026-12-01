<?php

namespace App\Features\Shared\Domain;

use DateTimeImmutable;

/**
 * Calcule un âge à partir de dates civiles : l'heure et le fuseau sont ignorés.
 */
final class Age
{
    public static function inYears(DateTimeImmutable $birthDate, DateTimeImmutable $today): int
    {
        return self::civilDate($birthDate)->diff(self::civilDate($today))->y;
    }

    private static function civilDate(DateTimeImmutable $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date->format('Y-m-d').' 00:00:00 UTC');
    }
}
