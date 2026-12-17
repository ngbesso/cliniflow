<?php

namespace App\Features\Lab\Infrastructure\Console;

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\ImportLabResults\ImportLabResults;
use DateTimeImmutable;
use Exception;
use Illuminate\Console\Command;

/**
 * Importe les résultats du DME dans les dossiers. Sans danger à relancer :
 * un résultat déjà importé n'est jamais dupliqué.
 */
final class ImportLabResultsCommand extends Command
{
    protected $signature = 'lab:import {--since= : Seulement les résultats modifiés après cette date (ISO 8601)}';

    protected $description = 'Importer les résultats de laboratoire du DME dans les dossiers';

    public function handle(ImportLabResults $import): int
    {
        try {
            $since = $this->since();
        } catch (Exception) {
            $this->error('Date invalide pour --since : utiliser le format ISO 8601.');

            return self::INVALID;
        }

        try {
            $report = $import($since);
        } catch (EmrUnavailable $error) {
            $this->error($error->getMessage().' Aucun résultat importé.');

            return self::FAILURE;
        }

        $this->info("{$report->read()} résultat(s) lu(s) : {$report->created} ajouté(s), {$report->updated} corrigé(s), {$report->unchanged} déjà à jour.");

        if ($report->attached > 0) {
            $this->info("{$report->attached} résultat(s) mis de côté rattaché(s) à leur dossier.");
        }

        if ($report->setAside !== []) {
            $this->warn(count($report->setAside).' résultat(s) sans dossier correspondant, mis de côté à rapprocher : '.implode(', ', $report->setAside).'.');
        }

        return self::SUCCESS;
    }

    private function since(): ?DateTimeImmutable
    {
        $since = $this->option('since');

        return is_string($since) && $since !== '' ? new DateTimeImmutable($since) : null;
    }
}
