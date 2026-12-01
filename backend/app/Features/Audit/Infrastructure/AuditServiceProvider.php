<?php

namespace App\Features\Audit\Infrastructure;

use App\Features\Audit\Application\Ports\AuditLog;
use App\Features\Audit\Infrastructure\Persistence\DatabaseAuditLog;
use Illuminate\Support\ServiceProvider;

/**
 * Branche les ports de la feature Audit sur leurs adapters.
 */
final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AuditLog::class, DatabaseAuditLog::class);
    }
}
