<?php

namespace App\Features\Triage\Domain;

use App\Features\Shared\Domain\Uuid;

final readonly class TriageId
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
