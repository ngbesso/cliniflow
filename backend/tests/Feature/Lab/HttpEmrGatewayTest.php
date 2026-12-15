<?php

use App\Features\Lab\Application\Exceptions\EmrUnavailable;
use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Infrastructure\Emr\HttpEmrGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

const EMR_URL = 'http://emr.test:8090/fhir';

/**
 * @param  list<string>  $ids
 * @return array<string, mixed>
 */
function emrBundle(array $ids, ?string $next = null): array
{
    $link = [['relation' => 'self', 'url' => EMR_URL.'/Observation']];
    if ($next !== null) {
        $link[] = ['relation' => 'next', 'url' => $next];
    }

    return [
        'resourceType' => 'Bundle',
        'type' => 'searchset',
        'link' => $link,
        'entry' => array_map(fn (string $id) => ['resource' => [
            'resourceType' => 'Observation',
            'id' => $id,
            'status' => 'final',
            'code' => ['coding' => [['system' => 'http://loinc.org', 'code' => '2823-3', 'display' => 'Potassium']]],
            'subject' => ['identifier' => ['system' => 'urn:cliniflow:nam', 'value' => 'TREJ85061512']],
            'effectiveDateTime' => '2026-12-13T14:20:00Z',
            'valueQuantity' => ['value' => 5.8, 'unit' => 'mmol/L'],
        ]], $ids),
    ];
}

/**
 * @return list<string>
 */
function readEmr(?DateTimeImmutable $since = null): array
{
    return array_map(
        fn (LabResult $result) => $result->externalId,
        app(EmrGateway::class)->resultsUpdatedSince($since),
    );
}

beforeEach(function () {
    Config::set('services.emr.base_url', EMR_URL);
    Config::set('services.emr.timeout', 5);
});

it('is the HTTP adapter of the EMR port', function () {
    expect(app(EmrGateway::class))->toBeInstanceOf(HttpEmrGateway::class);
});

it('asks the EMR for laboratory Observations, in FHIR', function () {
    Http::fake([EMR_URL.'/*' => Http::response(emrBundle(['lab-0001', 'lab-0002']))]);

    expect(readEmr())->toBe(['lab-0001', 'lab-0002']);

    Http::assertSent(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), EMR_URL.'/Observation?')
            && $request->hasHeader('Accept', 'application/fhir+json')
            && $query === ['category' => 'laboratory', '_sort' => '_lastUpdated'];
    });
});

it('only asks for the results updated since the given moment, in UTC', function () {
    Http::fake([EMR_URL.'/*' => Http::response(emrBundle([]))]);

    readEmr(new DateTimeImmutable('2026-12-13 09:35:00', new DateTimeZone('America/Toronto')));

    Http::assertSent(fn (Request $request) => str_contains(
        urldecode($request->url()),
        '_lastUpdated=gt2026-12-13T14:35:00Z',
    ));
});

it('follows the pages of the Bundle', function () {
    $next = EMR_URL.'/Observation?_count=2&_offset=2';
    Http::fake([EMR_URL.'/*' => Http::sequence()
        ->push(emrBundle(['lab-0001', 'lab-0002'], $next))
        ->push(emrBundle(['lab-0003'])),
    ]);

    expect(readEmr())->toBe(['lab-0001', 'lab-0002', 'lab-0003']);
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => $request->url() === $next);
});

it('never follows a link to another server', function () {
    Http::fake([EMR_URL.'/*' => Http::response(emrBundle(['lab-0001'], 'http://ailleurs.test/fhir/Observation?page=2'))]);

    expect(fn () => readEmr())->toThrow(EmrUnavailable::class, 'lien de page suivante hors du DME');
    Http::assertSentCount(1);
});

it('stops an EMR that never stops paging', function () {
    Http::fake([EMR_URL.'/*' => Http::response(emrBundle(['lab-0001'], EMR_URL.'/Observation?page=next'))]);

    expect(fn () => readEmr())->toThrow(EmrUnavailable::class, 'trop de pages');
    Http::assertSentCount(HttpEmrGateway::MAX_PAGES);
});

it('ignores and logs an unreadable result without blocking the others', function () {
    $bundle = emrBundle(['lab-0001', 'lab-0002']);
    unset($bundle['entry'][0]['resource']['valueQuantity']);
    Http::fake([EMR_URL.'/*' => Http::response($bundle)]);
    Log::spy();

    expect(readEmr())->toBe(['lab-0002']);

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context) => $context === [
        'observation_id' => 'lab-0001',
        'reason' => 'Valeur numérique absente (valueQuantity.value).',
    ]);
});

it('leaves out the results that are not final yet', function () {
    $bundle = emrBundle(['lab-0001', 'lab-0002']);
    $bundle['entry'][1]['resource']['status'] = 'preliminary';
    Http::fake([EMR_URL.'/*' => Http::response($bundle)]);

    expect(readEmr())->toBe(['lab-0001']);
});

it('reads an empty Bundle', function () {
    Http::fake([EMR_URL.'/*' => Http::response(['resourceType' => 'Bundle', 'type' => 'searchset', 'total' => 0])]);

    expect(readEmr())->toBe([]);
});

it('reports the EMR as unavailable', function (Closure $response, string $reason) {
    Http::fake([EMR_URL.'/*' => $response]);

    expect(fn () => readEmr())->toThrow(EmrUnavailable::class, $reason);
})->with([
    'server error' => [fn () => fn () => Http::response(['resourceType' => 'OperationOutcome'], 503), 'réponse HTTP 503'],
    'not found' => [fn () => fn () => Http::response('', 404), 'réponse HTTP 404'],
    'no connection' => [fn () => fn () => throw new ConnectionException('Connection refused'), 'connexion impossible'],
    'not JSON' => [fn () => fn () => Http::response('<html>maintenance</html>'), 'pas un Bundle FHIR'],
    'another resource' => [fn () => fn () => Http::response(['resourceType' => 'OperationOutcome']), 'pas un Bundle FHIR'],
]);
