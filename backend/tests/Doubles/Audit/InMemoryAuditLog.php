<?php

namespace Tests\Doubles\Audit;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;

final class InMemoryAuditLog implements AuditLog
{
    /** @var list<array{AuditAction, string}> */
    public array $entries = [];

    public function record(AuditAction $action, string ...$patientIds): void
    {
        foreach ($patientIds as $patientId) {
            $this->entries[] = [$action, $patientId];
        }
    }
}
