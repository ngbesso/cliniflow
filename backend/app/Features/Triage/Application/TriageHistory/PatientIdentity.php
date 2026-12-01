<?php

namespace App\Features\Triage\Application\TriageHistory;

final readonly class PatientIdentity
{
    public function __construct(
        public string $id,
        public string $lastName,
        public string $firstName,
    ) {}
}
