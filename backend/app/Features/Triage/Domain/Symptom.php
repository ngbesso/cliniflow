<?php

namespace App\Features\Triage\Domain;

/**
 * Symptômes qui imposent une priorité, quels que soient les signes vitaux.
 */
enum Symptom: string
{
    case ChestPain = 'chest-pain';
    case RespiratoryDistress = 'respiratory-distress';
    case StrokeSigns = 'stroke-signs';
    case SevereBleeding = 'severe-bleeding';
    case OpenFracture = 'open-fracture';
    case Poisoning = 'poisoning';

    public function label(): string
    {
        return match ($this) {
            self::ChestPain => 'Douleur thoracique',
            self::RespiratoryDistress => 'Détresse respiratoire',
            self::StrokeSigns => 'Signes d’AVC',
            self::SevereBleeding => 'Hémorragie abondante',
            self::OpenFracture => 'Fracture ouverte',
            self::Poisoning => 'Intoxication ou ingestion d’un produit',
        };
    }

    public function priority(): Priority
    {
        return match ($this) {
            self::ChestPain, self::RespiratoryDistress, self::StrokeSigns, self::SevereBleeding => Priority::P1,
            self::OpenFracture, self::Poisoning => Priority::P2,
        };
    }
}
