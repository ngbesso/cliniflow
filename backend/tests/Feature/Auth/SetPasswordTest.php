<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->user = User::factory()->create(['email' => 'sophie@cliniflow.test']);
    $this->token = Password::broker('accounts')->createToken($this->user);
});

function setPassword(array $overrides = []): TestResponse
{
    return test()->postJson('/api/password/set', array_merge([
        'token' => test()->token,
        'email' => 'sophie@cliniflow.test',
        'password' => 'cliniflow2026',
        'password_confirmation' => 'cliniflow2026',
    ], $overrides));
}

it('sets the password with a valid link', function () {
    setPassword()->assertNoContent();

    expect(Hash::check('cliniflow2026', $this->user->fresh()->password))->toBeTrue();
});

it('lets the person log in with the new password', function () {
    setPassword()->assertNoContent();

    $this->postJson('/api/login', ['email' => 'sophie@cliniflow.test', 'password' => 'cliniflow2026'])
        ->assertOk();
});

it('accepts a link only once', function () {
    setPassword()->assertNoContent();

    setPassword(['password' => 'autrechose2026', 'password_confirmation' => 'autrechose2026'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['token' => 'Ce lien est invalide ou a expiré.']);
});

it('refuses a wrong token', function () {
    setPassword(['token' => 'faux'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['token' => 'Ce lien est invalide ou a expiré.']);
});

it('refuses an expired link', function () {
    $this->travel(25)->hours();

    setPassword()
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['token' => 'Ce lien est invalide ou a expiré.']);
});

it('requires a strong enough password', function (string $password, string $message) {
    setPassword(['password' => $password, 'password_confirmation' => $password])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password' => $message]);
})->with([
    'too short' => ['abc123', 'Le mot de passe doit contenir au moins 12 caractères.'],
    'no digit' => ['seulementdeslettres', 'Le mot de passe doit contenir au moins une lettre et un chiffre.'],
    'no letter' => ['123456789012', 'Le mot de passe doit contenir au moins une lettre et un chiffre.'],
]);

it('requires both passwords to match', function () {
    setPassword(['password_confirmation' => 'different2026'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password' => 'Les deux mots de passe ne correspondent pas.']);
});
