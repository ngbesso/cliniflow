<?php

namespace App\Features\Patient\Domain;

use App\Features\Shared\Domain\Uuid;

/**
 * Identifiant d'un dossier patient (UUID v4), généré sans base de données.
 */
final readonly class PatientId
{
    private function __construct(private string $value) {}

    public static function generate(): self
    {
        return new self(Uuid::v4());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }
}
