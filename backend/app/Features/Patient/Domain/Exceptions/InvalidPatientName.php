<?php

namespace App\Features\Patient\Domain\Exceptions;

final class InvalidPatientName extends PatientValidationError
{
    private function __construct(string $message, private readonly string $field)
    {
        parent::__construct($message);
    }

    public static function emptyLastName(): self
    {
        return new self('Le nom est obligatoire.', 'lastName');
    }

    public static function emptyFirstName(): self
    {
        return new self('Le prénom est obligatoire.', 'firstName');
    }

    public function field(): string
    {
        return $this->field;
    }
}
