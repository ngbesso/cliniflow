<?php

use App\Features\Audit\Infrastructure\AuditServiceProvider;
use App\Features\Lab\Infrastructure\LabServiceProvider;
use App\Features\Patient\Infrastructure\PatientServiceProvider;
use App\Features\Shared\Infrastructure\SharedServiceProvider;
use App\Features\Triage\Infrastructure\TriageServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    AuditServiceProvider::class,
    PatientServiceProvider::class,
    TriageServiceProvider::class,
    LabServiceProvider::class,
];
