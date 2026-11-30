<?php

namespace App\Features\Triage\Domain;

/**
 * Niveau de conscience, selon l'échelle AVPU.
 */
enum Consciousness: string
{
    case Alert = 'alert';
    case Voice = 'voice';
    case Pain = 'pain';
    case Unresponsive = 'unresponsive';

    public function label(): string
    {
        return match ($this) {
            self::Alert => 'Alerte',
            self::Voice => 'Réagit à la voix',
            self::Pain => 'Réagit à la douleur',
            self::Unresponsive => 'Ne réagit pas',
        };
    }
}
