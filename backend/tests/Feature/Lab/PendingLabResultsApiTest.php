<?php

use App\Enums\Role;
use App\Features\Lab\Application\Ports\PendingLabResults;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Domain\ReferenceRange;
use App\Models\User;
use Illuminate\Support\Facades\Date;

function pendingResult(string $externalId, string $nam, string $observedAt, ?float $low = 3.5, ?float $high = 5.0): LabResult
{
    return LabResult::fromEmr(
        $externalId, $nam, '2823-3', 'Potassium', 5.8, 'mmol/L',
        ReferenceRange::between($low, $high), new DateTimeImmutable($observedAt),
    );
}

beforeEach(function () {
    Date::setTestNow('2026-12-15 12:00:00');
    $this->doctor = User::factory()->create(['role' => Role::Doctor]);
});

it('lists the results to match, most recent first, without the full NAM', function () {
    $pending = app(PendingLabResults::class);
    $pending->setAside(pendingResult('lab-0010', 'XXXX00000000', '2026-12-12T10:00:00Z', null, null));
    $pending->setAside(pendingResult('lab-0012', 'BEAP80020212', '2026-12-13T14:20:00Z'));

    $response = $this->actingAs($this->doctor)
        ->getJson('/api/lab-results/pending')
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('meta.total', 2);

    expect($response->json('data.0'))->toMatchArray([
        'externalId' => 'lab-0012',
        'maskedNam' => '•••• •••• 0212',
        'code' => '2823-3',
        'label' => 'Potassium',
        'value' => 5.8,
        'unit' => 'mmol/L',
        'referenceLow' => 3.5,
        'referenceHigh' => 5,
        'observedAt' => '2026-12-13T14:20:00+00:00',
        'receivedAt' => '2026-12-15T12:00:00+00:00',
    ])
        ->and($response->json('data.1.externalId'))->toBe('lab-0010')
        ->and($response->json('data.1.referenceLow'))->toBeNull()
        ->and($response->getContent())->not->toContain('BEAP80020212');
});

it('is empty when every result found its record', function () {
    $this->actingAs($this->doctor)
        ->getJson('/api/lab-results/pending')
        ->assertOk()
        ->assertExactJson(['data' => [], 'meta' => ['total' => 0]]);
});

it('is reserved to doctors', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->getJson('/api/lab-results/pending')
        ->assertForbidden();
})->with([Role::Nurse, Role::Admin]);

it('requires to be signed in', function () {
    $this->getJson('/api/lab-results/pending')->assertUnauthorized();
});
