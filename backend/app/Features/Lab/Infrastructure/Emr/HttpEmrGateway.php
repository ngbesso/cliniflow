<?php

namespace App\Features\Lab\Infrastructure\Emr;

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Domain\LabResult;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;

/**
 * Lit les résultats dans un DME qui parle FHIR R4, par recherche
 * d'Observation, en suivant les pages (lien « next ») du Bundle.
 */
final readonly class HttpEmrGateway implements EmrGateway
{
    /** Garde-fou : un DME qui renverrait toujours un lien « next » ne bloque pas l'import. */
    public const int MAX_PAGES = 50;

    public function __construct(
        private Factory $http,
        private FhirObservationMapper $mapper,
        private LoggerInterface $logger,
        private string $baseUrl,
        private int $timeoutSeconds,
    ) {}

    public function resultsUpdatedSince(?DateTimeImmutable $since): array
    {
        $url = rtrim($this->baseUrl, '/').'/Observation';
        $query = ['category' => 'laboratory', '_sort' => '_lastUpdated'];

        if ($since !== null) {
            $query['_lastUpdated'] = 'gt'.$since->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        }

        $results = [];

        for ($page = 1; $url !== null; $page++) {
            if ($page > self::MAX_PAGES) {
                throw new EmrUnavailable('trop de pages dans la réponse.');
            }

            $bundle = $this->fetch($url, $query);
            $query = []; // Le lien « next » porte déjà tous ses paramètres.

            foreach ($this->entries($bundle) as $resource) {
                $result = $this->map($resource);

                if ($result !== null) {
                    $results[] = $result;
                }
            }

            $url = $this->nextPage($bundle);
        }

        return $results;
    }

    /**
     * @param  array<string, string>  $query
     * @return array<mixed>
     */
    private function fetch(string $url, array $query): array
    {
        try {
            $response = $this->http
                ->accept('application/fhir+json')
                ->timeout($this->timeoutSeconds)
                // Sans paramètres, on n'en passe pas : Guzzle effacerait ceux
                // déjà présents dans le lien « next ».
                ->get($url, $query === [] ? null : $query);
        } catch (ConnectionException $error) {
            throw new EmrUnavailable('connexion impossible.', $error);
        }

        if (! $response->successful()) {
            throw new EmrUnavailable("réponse HTTP {$response->status()}.");
        }

        return $this->bundle($response);
    }

    /**
     * @return array<mixed>
     */
    private function bundle(Response $response): array
    {
        $body = json_decode($response->body(), true);

        if (! is_array($body) || ($body['resourceType'] ?? null) !== 'Bundle') {
            throw new EmrUnavailable('la réponse n\'est pas un Bundle FHIR.');
        }

        return $body;
    }

    /**
     * @param  array<mixed>  $bundle
     * @return list<array<mixed>>
     */
    private function entries(array $bundle): array
    {
        $entries = is_array($bundle['entry'] ?? null) ? $bundle['entry'] : [];

        return array_values(array_filter(
            array_map(fn (mixed $entry) => is_array($entry) && is_array($entry['resource'] ?? null) ? $entry['resource'] : null, $entries),
        ));
    }

    /**
     * @param  array<mixed>  $resource
     */
    private function map(array $resource): ?LabResult
    {
        try {
            return $this->mapper->toLabResult($resource);
        } catch (InvalidFhirObservation $error) {
            // Seulement l'identifiant et la raison : jamais de donnée médicale
            // ni de NAM dans les journaux.
            $this->logger->warning('Résultat du DME ignoré : illisible.', [
                'observation_id' => is_string($resource['id'] ?? null) ? $resource['id'] : null,
                'reason' => $error->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Lien vers la page suivante, seulement s'il reste sur le DME configuré :
     * on n'envoie jamais de requête vers un autre serveur.
     *
     * @param  array<mixed>  $bundle
     */
    private function nextPage(array $bundle): ?string
    {
        foreach (is_array($bundle['link'] ?? null) ? $bundle['link'] : [] as $link) {
            if (is_array($link) && ($link['relation'] ?? null) === 'next' && is_string($link['url'] ?? null)) {
                if (! $this->isOnEmr($link['url'])) {
                    throw new EmrUnavailable('lien de page suivante hors du DME.');
                }

                return $link['url'];
            }
        }

        return null;
    }

    private function isOnEmr(string $url): bool
    {
        $base = parse_url($this->baseUrl);
        $next = parse_url($url);

        return is_array($base) && is_array($next)
            && ($next['scheme'] ?? null) === ($base['scheme'] ?? null)
            && ($next['host'] ?? null) === ($base['host'] ?? null)
            && ($next['port'] ?? null) === ($base['port'] ?? null);
    }
}
