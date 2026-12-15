<?php

namespace App\Features\Lab\Domain;

use App\Features\Lab\Domain\Exceptions\InvalidLabResult;
use DateTimeImmutable;

/**
 * Un résultat d'analyse tel que fourni par le DME, avant son rattachement
 * à un dossier : le patient n'est encore connu que par son NAM.
 */
final readonly class LabResult
{
    private function __construct(
        public string $externalId,
        public string $patientNam,
        public string $code,
        public string $label,
        public float $value,
        public string $unit,
        public ReferenceRange $referenceRange,
        public DateTimeImmutable $observedAt,
    ) {}

    /**
     * @param  string  $externalId  identifiant du résultat dans le DME : il ne change jamais
     * @param  string  $code  code LOINC de l'analyse
     *
     * @throws InvalidLabResult
     */
    public static function fromEmr(
        string $externalId,
        string $patientNam,
        string $code,
        string $label,
        float $value,
        string $unit,
        ReferenceRange $referenceRange,
        DateTimeImmutable $observedAt,
    ): self {
        foreach (['externalId' => $externalId, 'patientNam' => $patientNam, 'code' => $code, 'label' => $label] as $field => $text) {
            if (trim($text) === '') {
                throw InvalidLabResult::missing($field);
            }
        }

        return new self(
            trim($externalId),
            strtoupper(str_replace(' ', '', $patientNam)),
            trim($code),
            trim($label),
            $value,
            trim($unit),
            $referenceRange,
            $observedAt,
        );
    }
}
