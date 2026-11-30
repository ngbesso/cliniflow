<?php

use App\Features\Patient\Infrastructure\PatientServiceProvider;
use App\Features\Shared\Infrastructure\SharedServiceProvider;
use App\Features\Triage\Infrastructure\TriageServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    PatientServiceProvider::class,
    TriageServiceProvider::class,
];
