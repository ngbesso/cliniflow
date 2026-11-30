<?php

namespace App\Features\Triage\Domain;

/**
 * Priorité de prise en charge, de P1 (immédiat) à P5 (non urgent).
 * Plus la valeur est petite, plus c'est urgent.
 */
enum Priority: int
{
    case P1 = 1;
    case P2 = 2;
    case P3 = 3;
    case P4 = 4;
    case P5 = 5;

    public function label(): string
    {
        return match ($this) {
            self::P1 => 'Réanimation',
            self::P2 => 'Très urgent',
            self::P3 => 'Urgent',
            self::P4 => 'Moins urgent',
            self::P5 => 'Non urgent',
        };
    }

    /** Délai cible avant la prise en charge, en minutes. */
    public function targetMinutes(): int
    {
        return match ($this) {
            self::P1 => 0,
            self::P2 => 15,
            self::P3 => 30,
            self::P4 => 60,
            self::P5 => 120,
        };
    }

    public function isMoreUrgentThan(self $other): bool
    {
        return $this->value < $other->value;
    }
}
