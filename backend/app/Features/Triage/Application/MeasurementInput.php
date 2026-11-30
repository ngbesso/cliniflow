<?php

namespace App\Features\Triage\Application;

use App\Features\Triage\Domain\Consciousness;
use App\Features\Triage\Domain\Exceptions\InvalidVitalSign;
use App\Features\Triage\Domain\Symptom;
use App\Features\Triage\Domain\VitalSigns;

/**
 * Signes vitaux et symptômes tels que saisis, avant tout contrôle.
 * Partagé par l'enregistrement et la correction d'un triage.
 */
final readonly class MeasurementInput
{
    /**
     * @param  list<string>  $symptoms
     */
    public function __construct(
        public int $spo2,
        public int $heartRate,
        public int $respiratoryRate,
        public int $systolicBloodPressure,
        public float $temperature,
        public int $pain,
        public string $consciousness,
        public array $symptoms = [],
    ) {}

    /**
     * @throws InvalidVitalSign
     */
    public function vitals(): VitalSigns
    {
        return VitalSigns::create(
            spo2: $this->spo2,
            heartRate: $this->heartRate,
            respiratoryRate: $this->respiratoryRate,
            systolicBloodPressure: $this->systolicBloodPressure,
            temperature: $this->temperature,
            pain: $this->pain,
            consciousness: Consciousness::tryFrom($this->consciousness)
                ?? throw new InvalidVitalSign('Le niveau de conscience est inconnu.', 'consciousness'),
        );
    }

    /**
     * @return list<Symptom>
     *
     * @throws InvalidVitalSign
     */
    public function symptoms(): array
    {
        return array_map(
            fn (string $code) => Symptom::tryFrom($code)
                ?? throw new InvalidVitalSign("Symptôme inconnu : {$code}.", 'symptoms'),
            $this->symptoms,
        );
    }
}
