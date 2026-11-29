<?php

namespace App\Features\Patient\Application\RegisterPatient;

final readonly class RegisterPatientInput
{
    public function __construct(
        public string $lastName,
        public string $firstName,
        public string $birthDate,
        public string $nam,
    ) {}
}
