<?php

use App\Enums\Ability;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * Matrice des droits de AUTH-4, écrite à la main : elle sert de référence
 * et ne doit pas être déduite de Role::abilities(), sinon le test ne
 * vérifierait rien.
 */
const ACCESS_MATRIX = [
    'nurse' => [
        'register-patient' => true,
        'search-patients' => true,
        'perform-triage' => true,
        'view-queue' => false,
        'take-charge-of-patient' => false,
        'view-patient-record' => false,
        'view-triage-history' => false,
        'view-lab-results' => false,
        'manage-accounts' => false,
        'view-audit-log' => false,
    ],
    'doctor' => [
        'register-patient' => true,
        'search-patients' => true,
        'perform-triage' => false,
        'view-queue' => true,
        'take-charge-of-patient' => true,
        'view-patient-record' => true,
        'view-triage-history' => true,
        'view-lab-results' => true,
        'manage-accounts' => false,
        'view-audit-log' => false,
    ],
    'admin' => [
        'register-patient' => false,
        'search-patients' => false,
        'perform-triage' => false,
        'view-queue' => false,
        'take-charge-of-patient' => false,
        'view-patient-record' => false,
        'view-triage-history' => false,
        'view-lab-results' => false,
        'manage-accounts' => true,
        'view-audit-log' => true,
    ],
];

dataset('access matrix', function () {
    foreach (ACCESS_MATRIX as $role => $abilities) {
        foreach ($abilities as $ability => $allowed) {
            yield "$role → $ability" => [Role::from($role), Ability::from($ability), $allowed];
        }
    }
});

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');

    // Les écrans métier n'existent pas encore : une route de test par
    // fonction, protégée comme le seront les vraies routes.
    foreach (Ability::cases() as $ability) {
        Route::middleware('auth:sanctum')
            ->get("/api/test/access/{$ability->value}", fn () => response()->json(['ok' => true]))
            ->can($ability);
    }
});

it('covers every role and every ability', function () {
    expect(array_keys(ACCESS_MATRIX))
        ->toEqualCanonicalizing(array_map(fn (Role $role) => $role->value, Role::cases()));

    foreach (ACCESS_MATRIX as $abilities) {
        expect(array_keys($abilities))
            ->toEqualCanonicalizing(array_map(fn (Ability $ability) => $ability->value, Ability::cases()));
    }
});

it('answers 200 when the role is allowed and 403 otherwise', function (Role $role, Ability $ability, bool $allowed) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->getJson("/api/test/access/{$ability->value}")
        ->assertStatus($allowed ? 200 : 403);
})->with('access matrix');

it('forbids a nurse from reading lab results', function () {
    $nurse = User::factory()->create(['role' => Role::Nurse]);

    $this->actingAs($nurse)
        ->getJson('/api/test/access/view-lab-results')
        ->assertForbidden();
});

it('asks a visitor who is not logged in to authenticate', function () {
    $this->getJson('/api/test/access/register-patient')->assertUnauthorized();
});

it('exposes the abilities of the logged-in user to the front end', function (Role $role) {
    $user = User::factory()->create(['role' => $role]);

    $expected = array_keys(array_filter(ACCESS_MATRIX[$role->value]));

    $this->actingAs($user)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.abilities', $expected);
})->with(Role::cases());
