<?php

namespace App\Features\Triage\Domain;

/**
 * Applique la grille de priorité (docs/triage/grille-priorites.md).
 * Grille fictive, sans aucune valeur clinique.
 *
 * Chaque critère donne une priorité ; on garde la plus urgente. Un critère
 * normal ne donne rien, et sans critère anormal la priorité est P5.
 */
final class TriagePriorityCalculator
{
    /**
     * @param  list<Symptom>  $symptoms
     */
    public function assess(VitalSigns $vitals, array $symptoms): PriorityAssessment
    {
        /** @var list<array{Priority, string}> $findings */
        $findings = [];

        $add = function (?Priority $priority, string $description) use (&$findings): void {
            if ($priority !== null) {
                $findings[] = [$priority, "{$description} → P{$priority->value}"];
            }
        };

        foreach ($symptoms as $symptom) {
            $add($symptom->priority(), $symptom->label());
        }

        $add($this->spo2($vitals->spo2()), "SpO2 {$vitals->spo2()} %");
        $add($this->heartRate($vitals->heartRate()), "Fréquence cardiaque {$vitals->heartRate()}/min");
        $add($this->respiratoryRate($vitals->respiratoryRate()), "Fréquence respiratoire {$vitals->respiratoryRate()}/min");
        $add($this->systolicBloodPressure($vitals->systolicBloodPressure()), "Tension systolique {$vitals->systolicBloodPressure()} mmHg");
        $add($this->temperature($vitals->temperatureTenths()), 'Température '.number_format($vitals->temperature(), 1, ',', '').' °C');
        $add($this->pain($vitals->pain()), "Douleur {$vitals->pain()}/10");
        $add($this->consciousness($vitals->consciousness()), "Conscience : {$vitals->consciousness()->label()}");

        // Tri stable : du plus urgent au moins urgent, l'ordre de la grille
        // départageant les critères de même priorité.
        usort($findings, fn (array $a, array $b) => $a[0]->value <=> $b[0]->value);

        return new PriorityAssessment(
            $findings === [] ? Priority::P5 : $findings[0][0],
            array_map(fn (array $finding) => $finding[1], $findings),
        );
    }

    private function spo2(int $spo2): ?Priority
    {
        return $spo2 < 90 ? Priority::P1 : null;
    }

    private function heartRate(int $rate): ?Priority
    {
        return match (true) {
            $rate < 40, $rate > 150 => Priority::P1,
            $rate <= 44, $rate >= 131 => Priority::P2,
            $rate <= 49, $rate >= 111 => Priority::P3,
            $rate >= 101 => Priority::P4,
            default => null,
        };
    }

    private function respiratoryRate(int $rate): ?Priority
    {
        return match (true) {
            $rate < 8, $rate > 35 => Priority::P1,
            $rate <= 9, $rate >= 31 => Priority::P2,
            $rate >= 26 => Priority::P3,
            $rate >= 21 => Priority::P4,
            default => null,
        };
    }

    private function systolicBloodPressure(int $pressure): ?Priority
    {
        return match (true) {
            $pressure < 80 => Priority::P1,
            $pressure <= 89, $pressure >= 220 => Priority::P2,
            $pressure <= 99, $pressure >= 180 => Priority::P3,
            default => null,
        };
    }

    private function temperature(int $tenths): ?Priority
    {
        return match (true) {
            $tenths < 320, $tenths >= 410 => Priority::P1,
            $tenths <= 349, $tenths >= 400 => Priority::P2,
            $tenths >= 390 => Priority::P3,
            $tenths >= 380 => Priority::P4,
            default => null,
        };
    }

    private function pain(int $pain): ?Priority
    {
        return match (true) {
            $pain >= 8 => Priority::P2,
            $pain >= 5 => Priority::P3,
            $pain >= 2 => Priority::P4,
            default => null,
        };
    }

    private function consciousness(Consciousness $consciousness): ?Priority
    {
        return match ($consciousness) {
            Consciousness::Pain, Consciousness::Unresponsive => Priority::P1,
            Consciousness::Voice => Priority::P2,
            Consciousness::Alert => null,
        };
    }
}
