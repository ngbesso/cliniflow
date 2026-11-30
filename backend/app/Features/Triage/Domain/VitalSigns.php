<?php

namespace App\Features\Triage\Domain;

use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;

/**
 * Signes vitaux mesurés au triage. Chaque valeur est contrôlée : une
 * valeur impossible est une erreur de saisie, pas un patient en danger.
 */
final readonly class VitalSigns
{
    private function __construct(
        private int $spo2,
        private int $heartRate,
        private int $respiratoryRate,
        private int $systolicBloodPressure,
        private int $temperatureTenths,
        private int $pain,
        private Consciousness $consciousness,
    ) {}

    /**
     * @throws InvalidVitalSign
     */
    public static function create(
        int $spo2,
        int $heartRate,
        int $respiratoryRate,
        int $systolicBloodPressure,
        float $temperature,
        int $pain,
        Consciousness $consciousness,
    ): self {
        self::ensureBetween($spo2, 50, 100, 'spo2', 'La SpO2 doit être comprise entre 50 et 100 %.');
        self::ensureBetween($heartRate, 20, 250, 'heartRate', 'La fréquence cardiaque doit être comprise entre 20 et 250 /min.');
        self::ensureBetween($respiratoryRate, 4, 60, 'respiratoryRate', 'La fréquence respiratoire doit être comprise entre 4 et 60 /min.');
        self::ensureBetween($systolicBloodPressure, 40, 280, 'systolicBloodPressure', 'La tension systolique doit être comprise entre 40 et 280 mmHg.');

        // La température est gardée en dixièmes de degré : comparer des
        // entiers évite les surprises des nombres à virgule (38,9 < 39,0).
        $temperatureTenths = (int) round($temperature * 10);
        self::ensureBetween($temperatureTenths, 300, 430, 'temperature', 'La température doit être comprise entre 30,0 et 43,0 °C.');

        self::ensureBetween($pain, 0, 10, 'pain', 'La douleur doit être comprise entre 0 et 10.');

        return new self($spo2, $heartRate, $respiratoryRate, $systolicBloodPressure, $temperatureTenths, $pain, $consciousness);
    }

    private static function ensureBetween(int $value, int $min, int $max, string $field, string $message): void
    {
        if ($value < $min || $value > $max) {
            throw new InvalidVitalSign($message, $field);
        }
    }

    public function spo2(): int
    {
        return $this->spo2;
    }

    public function heartRate(): int
    {
        return $this->heartRate;
    }

    public function respiratoryRate(): int
    {
        return $this->respiratoryRate;
    }

    public function systolicBloodPressure(): int
    {
        return $this->systolicBloodPressure;
    }

    public function temperature(): float
    {
        return $this->temperatureTenths / 10;
    }

    public function temperatureTenths(): int
    {
        return $this->temperatureTenths;
    }

    public function pain(): int
    {
        return $this->pain;
    }

    public function consciousness(): Consciousness
    {
        return $this->consciousness;
    }
}
