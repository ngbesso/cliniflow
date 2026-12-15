<?php

namespace App\Features\Lab\Domain;

use App\Features\Lab\Domain\Exceptions\InvalidLabResult;

/**
 * Intervalle de valeurs normales fourni par le laboratoire. Une borne peut
 * manquer (« < 10 mg/L » n'a pas de borne basse), ou les deux.
 */
final readonly class ReferenceRange
{
    private function __construct(
        public ?float $low,
        public ?float $high,
    ) {}

    public static function between(?float $low, ?float $high): self
    {
        if ($low !== null && $high !== null && $low > $high) {
            throw InvalidLabResult::invertedRange();
        }

        return new self($low, $high);
    }

    public static function none(): self
    {
        return new self(null, null);
    }

    public function isKnown(): bool
    {
        return $this->low !== null || $this->high !== null;
    }
}
