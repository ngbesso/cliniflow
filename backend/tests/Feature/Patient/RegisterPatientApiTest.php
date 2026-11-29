<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    Date::setTestNow('2026-11-29 10:00');
    $this->actingAs(User::factory()->create(['role' => Role::Nurse]));
});

/**
 * @param  array<string, string>  $overrides
 */
function registerPatientRequest(array $overrides = []): TestResponse
{
    return test()->postJson('/api/patients', array_merge([
        'lastName' => 'Tremblay',
        'firstName' => 'Julie',
        'birthDate' => '1985-12-01',
        'nam' => 'TREJ 8512 0112',
    ], $overrides));
}

it('creates a patient record', function () {
    $response = registerPatientRequest()->assertCreated();

    $response->assertJsonPath('data.lastName', 'Tremblay')
        ->assertJsonPath('data.firstName', 'Julie')
        ->assertJsonPath('data.birthDate', '1985-12-01')
        ->assertJsonMissingPath('data.nam');

    expect(DB::table('patients')->value('id'))->toBe($response->json('data.id'));
});

it('lets a doctor register a patient too', function () {
    $this->actingAs(User::factory()->doctor()->create());

    registerPatientRequest()->assertCreated();
});

it('forbids an administrator from registering a patient', function () {
    $this->actingAs(User::factory()->admin()->create());

    registerPatientRequest()->assertForbidden();

    expect(DB::table('patients')->count())->toBe(0);
});

it('rejects an invalid NAM under the nam field', function () {
    registerPatientRequest(['nam' => 'ABC123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nam' => 'Le NAM doit contenir 4 lettres suivies de 8 chiffres.']);
});

it('rejects a birth date in the future', function () {
    registerPatientRequest(['birthDate' => '2026-11-30'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['birthDate' => 'La date de naissance ne peut pas être dans le futur.']);
});

it('rejects a birth date that does not exist', function () {
    registerPatientRequest(['birthDate' => '2025-02-30'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['birthDate' => 'La date de naissance est invalide.']);
});

it('requires every field', function () {
    test()->postJson('/api/patients', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'lastName' => 'Le nom est obligatoire.',
            'firstName' => 'Le prénom est obligatoire.',
            'birthDate' => 'La date de naissance est obligatoire.',
            'nam' => 'Le NAM est obligatoire.',
        ]);
});

it('proposes the existing record when the NAM is already known', function () {
    $existingId = registerPatientRequest()->json('data.id');

    registerPatientRequest(['lastName' => 'Autre', 'nam' => 'trej85120112'])
        ->assertConflict()
        ->assertExactJson([
            'message' => 'Un dossier existe déjà pour ce NAM.',
            'existingPatient' => [
                'id' => $existingId,
                'lastName' => 'Tremblay',
                'firstName' => 'Julie',
                'birthDate' => '1985-12-01',
            ],
        ]);

    expect(DB::table('patients')->count())->toBe(1);
});

it('asks a visitor who is not logged in to authenticate', function () {
    auth()->guard('web')->logout();

    registerPatientRequest()->assertUnauthorized();
});
