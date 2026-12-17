<?php

namespace App\Features\Lab\Infrastructure;

use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Application\Ports\LabPatients;
use App\Features\Lab\Application\Ports\LabResultRepository;
use App\Features\Lab\Application\Ports\PendingLabResults;
use App\Features\Lab\Infrastructure\Console\ImportLabResultsCommand;
use App\Features\Lab\Infrastructure\Console\ReadEmrResultsCommand;
use App\Features\Lab\Infrastructure\Emr\FhirObservationMapper;
use App\Features\Lab\Infrastructure\Emr\HttpEmrGateway;
use App\Features\Lab\Infrastructure\Persistence\DatabaseLabPatients;
use App\Features\Lab\Infrastructure\Persistence\DatabaseLabResultRepository;
use App\Features\Lab\Infrastructure\Persistence\DatabasePendingLabResults;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

/**
 * Branche les ports de la feature Lab sur leurs adapters.
 */
final class LabServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmrGateway::class, fn ($app) => new HttpEmrGateway(
            $app->make(Factory::class),
            new FhirObservationMapper,
            $app->make(LoggerInterface::class),
            Config::string('services.emr.base_url'),
            Config::integer('services.emr.timeout'),
        ));
        $this->app->bind(LabPatients::class, DatabaseLabPatients::class);
        $this->app->bind(LabResultRepository::class, DatabaseLabResultRepository::class);
        $this->app->bind(PendingLabResults::class, DatabasePendingLabResults::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ReadEmrResultsCommand::class, ImportLabResultsCommand::class]);
        }
    }
}
