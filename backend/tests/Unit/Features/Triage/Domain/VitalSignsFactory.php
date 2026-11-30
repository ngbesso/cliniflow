<?php

namespace Tests\Unit\Features\Triage\Domain;

use App\Features\Triage\Domain\Consciousness;
use App\Features\Triage\Domain\VitalSigns;

/**
 * Signes vitaux « normaux » de la grille, à modifier critère par critère.
 */
final class VitalSignsFactory
{
    /**
     * @param  array<string, int|float|Consciousness>  $overrides
     */
    public static function make(array $overrides = []): VitalSigns
    {
        $values = array_merge([
            'spo2' => 98,
            'heartRate' => 80,
            'respiratoryRate' => 16,
            'systolicBloodPressure' => 120,
            'temperature' => 37.0,
            'pain' => 0,
            'consciousness' => Consciousness::Alert,
        ], $overrides);

        return VitalSigns::create(...$values);
    }
}
