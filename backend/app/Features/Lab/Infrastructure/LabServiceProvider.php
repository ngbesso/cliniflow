<?php

namespace App\Features\Lab\Infrastructure;

use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Infrastructure\Console\ReadEmrResultsCommand;
use App\Features\Lab\Infrastructure\Emr\FhirObservationMapper;
use App\Features\Lab\Infrastructure\Emr\HttpEmrGateway;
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
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ReadEmrResultsCommand::class]);
        }
    }
}
