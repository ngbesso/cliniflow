<?php

namespace App\Features\Triage\Domain;

final readonly class PriorityAssessment
{
    /**
     * @param  list<string>  $reasons  critères anormaux, du plus urgent au moins urgent
     */
    public function __construct(
        public Priority $priority,
        public array $reasons,
    ) {}
}
