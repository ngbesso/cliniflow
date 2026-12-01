<?php

namespace App\Features\Audit\Infrastructure\Persistence;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Domain\AuditAction;
use App\Features\Shared\Application\Clock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use LogicException;

final readonly class DatabaseAuditLog implements AuditLog
{
    public function __construct(private Clock $clock) {}

    public function record(AuditAction $action, string ...$patientIds): void
    {
        if ($patientIds === []) {
            return;
        }

        // Lus à chaque appel, jamais gardés en mémoire : ils doivent toujours
        // correspondre à la requête en cours.
        $userId = Auth::id() ?? throw new LogicException('Accès à un dossier sans utilisateur connecté : impossible à journaliser.');
        $ipAddress = Request::ip() ?? throw new LogicException('Accès à un dossier sans adresse IP : impossible à journaliser.');
        $occurredAt = $this->clock->now();

        // Une seule requête : toutes les entrées sont écrites, ou aucune.
        DB::table('audit_entries')->insert(array_map(fn (string $patientId) => [
            'user_id' => $userId,
            'action' => $action->value,
            'patient_id' => $patientId,
            'ip_address' => $ipAddress,
            'occurred_at' => $occurredAt,
        ], array_values($patientIds)));
    }
}
