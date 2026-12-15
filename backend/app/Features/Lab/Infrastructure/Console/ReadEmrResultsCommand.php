<?php

namespace App\Features\Lab\Infrastructure\Console;

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Domain\LabResult;
use DateTimeImmutable;
use Exception;
use Illuminate\Console\Command;

/**
 * Affiche ce que le DME renvoie, sans rien enregistrer : sert à vérifier la
 * connexion au DME en attendant l'import (LAB-1b).
 */
final class ReadEmrResultsCommand extends Command
{
    protected $signature = 'emr:read {--since= : Seulement les résultats modifiés après cette date (ISO 8601)}';

    protected $description = 'Lire les résultats de laboratoire du DME, sans les importer';

    public function handle(EmrGateway $emr): int
    {
        try {
            $since = $this->since();
        } catch (Exception) {
            $this->error('Date invalide pour --since : utiliser le format ISO 8601.');

            return self::INVALID;
        }

        try {
            $results = $emr->resultsUpdatedSince($since);
        } catch (EmrUnavailable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Identifiant', 'NAM', 'Analyse', 'Valeur', 'Intervalle', 'Prélevé le'],
            array_map(fn (LabResult $result) => [
                $result->externalId,
                // Les 4 derniers caractères suffisent pour vérifier, comme dans le dossier.
                '•••• •••• '.substr($result->patientNam, -4),
                "{$result->label} ({$result->code})",
                trim("{$result->value} {$result->unit}"),
                $this->range($result),
                $result->observedAt->format('Y-m-d H:i'),
            ], $results),
        );
        $this->info(count($results).' résultat(s) lu(s).');

        return self::SUCCESS;
    }

    private function since(): ?DateTimeImmutable
    {
        $since = $this->option('since');

        return is_string($since) && $since !== '' ? new DateTimeImmutable($since) : null;
    }

    private function range(LabResult $result): string
    {
        $range = $result->referenceRange;

        return match (true) {
            ! $range->isKnown() => '—',
            $range->low === null => "≤ {$range->high}",
            $range->high === null => "≥ {$range->low}",
            default => "{$range->low} – {$range->high}",
        };
    }
}
