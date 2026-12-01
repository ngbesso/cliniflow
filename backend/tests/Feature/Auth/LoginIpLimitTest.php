<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;

function loginFrom(string $ip, string $email, string $password = 'faux'): TestResponse
{
    // Chaque tentative vient d'une personne qui n'est pas encore connectée.
    Auth::forgetGuards();

    return test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->postJson('/api/login', ['email' => $email, 'password' => $password]);
}

/**
 * Comme un robot : un courriel différent à chaque tentative.
 */
function failLogins(string $ip, int $count): void
{
    foreach (range(1, $count) as $i) {
        loginFrom($ip, "robot{$i}@cliniflow.test")->assertUnprocessable();
    }
}

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    Date::setTestNow('2026-12-01 08:00:00');
    User::factory()->create(['email' => 'julie@cliniflow.test']);
});

it('blocks the 31st attempt from an IP address, whatever the email', function () {
    failLogins('203.0.113.7', 30);

    foreach ([
        ['nouveau@cliniflow.test', 'faux'],
        ['robot1@cliniflow.test', 'faux'],
        ['julie@cliniflow.test', 'password'],
    ] as [$email, $password]) {
        loginFrom('203.0.113.7', $email, $password)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')
            ->assertExactJson(['message' => 'Trop de tentatives. Réessayez dans 60 secondes.']);
    }

    $this->assertGuest();
});

it('does not block 15 successful logins from the same IP address', function () {
    $users = User::factory()->count(15)->create();

    foreach ($users as $user) {
        loginFrom('203.0.113.7', $user->email, 'password')->assertOk();
    }
});

it('also counts successful logins and invalid requests', function () {
    foreach (range(1, 15) as $i) {
        loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertOk();
        loginFrom('203.0.113.7', 'pas-un-courriel')->assertUnprocessable();
    }

    loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertTooManyRequests();
});

it('does not block another IP address', function () {
    config(['auth.login_attempts_per_ip' => 2]);
    failLogins('203.0.113.7', 2);
    loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertTooManyRequests();

    loginFrom('203.0.113.8', 'julie@cliniflow.test', 'password')->assertOk();
});

it('allows attempts again after one minute', function () {
    config(['auth.login_attempts_per_ip' => 2]);
    failLogins('203.0.113.7', 2);
    loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertTooManyRequests();

    Date::setTestNow('2026-12-01 08:01:01');

    loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertOk();
});

it('cannot be bypassed with a forged IP address', function () {
    config(['auth.login_attempts_per_ip' => 2]);

    foreach (range(1, 2) as $i) {
        $this->withHeader('X-Forwarded-For', "198.51.100.{$i}");
        loginFrom('203.0.113.7', "robot{$i}@cliniflow.test")->assertUnprocessable();
    }

    $this->withHeader('X-Forwarded-For', '198.51.100.3');
    loginFrom('203.0.113.7', 'robot3@cliniflow.test')->assertTooManyRequests();
});

it('keeps the limit per email and IP address', function () {
    foreach (range(1, 5) as $i) {
        loginFrom('203.0.113.7', 'julie@cliniflow.test')->assertUnprocessable();
    }

    loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertTooManyRequests();
    loginFrom('203.0.113.7', 'autre@cliniflow.test')->assertUnprocessable();
});

it('uses the configured threshold', function (int $threshold) {
    config(['auth.login_attempts_per_ip' => $threshold]);

    foreach (range(1, $threshold) as $i) {
        loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertOk();
    }

    loginFrom('203.0.113.7', 'julie@cliniflow.test', 'password')->assertTooManyRequests();
})->with(['lower' => 2, 'higher' => 31]);
