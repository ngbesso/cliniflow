<?php

namespace App\Features\Patient\Domain;

use App\Features\Patient\Domain\Exceptions\InvalidNam;

/**
 * Numéro d'assurance maladie : 4 lettres suivies de 8 chiffres.
 */
final readonly class Nam
{
    private function __construct(private string $value) {}

    public static function fromString(string $nam): self
    {
        $normalized = strtoupper(str_replace(' ', '', $nam));

        if (preg_match('/^[A-Z]{4}\d{8}$/', $normalized) !== 1) {
            throw new InvalidNam;
        }

        return new self($normalized);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
