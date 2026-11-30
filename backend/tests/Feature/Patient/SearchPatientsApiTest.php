<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Date;

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    Date::setTestNow('2026-11-30 10:00');
    $this->actingAs(User::factory()->create(['role' => Role::Nurse]));

    foreach ([
        ['Tremblay', 'Julie', 'TREJ 8512 0112'],
        ['Bérubé', 'Hélène', 'BERH 7003 1501'],
        ['Gagnon', 'Julien', 'GAGJ 9001 0101'],
    ] as [$lastName, $firstName, $nam]) {
        $this->postJson('/api/patients', [
            'lastName' => $lastName,
            'firstName' => $firstName,
            'birthDate' => '1985-12-01',
            'nam' => $nam,
        ])->assertCreated();
    }
});

it('finds patients by name, sorted by last name', function () {
    $this->getJson('/api/patients?q=jul')
        ->assertOk()
        ->assertJsonPath('meta.exactMatch', false)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.lastName', 'Gagnon')
        ->assertJsonPath('data.1.lastName', 'Tremblay')
        ->assertJsonMissingPath('data.0.nam');
});

it('ignores accents and case', function () {
    $this->getJson('/api/patients?q=BERUBE')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.firstName', 'Hélène');
});

it('shows the patient directly for a complete NAM', function () {
    $this->getJson('/api/patients?q='.urlencode('trej 8512 0112'))
        ->assertOk()
        ->assertJsonPath('meta.exactMatch', true)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.lastName', 'Tremblay');
});

it('returns an empty list when nothing matches', function () {
    $this->getJson('/api/patients?q=inconnu')
        ->assertOk()
        ->assertExactJson(['data' => [], 'meta' => ['exactMatch' => false]]);
});

it('requires at least 2 characters', function (string $query) {
    $this->getJson("/api/patients{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['q' => 'Saisissez au moins 2 caractères.']);
})->with(['without query' => '', 'one letter' => '?q=j']);

it('lets a doctor search too', function () {
    $this->actingAs(User::factory()->doctor()->create());

    $this->getJson('/api/patients?q=jul')->assertOk();
});

it('forbids an administrator from searching patients', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->getJson('/api/patients?q=jul')->assertForbidden();
});
