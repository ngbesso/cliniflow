<?php

use App\Enums\Role;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->admin = User::factory()->admin()->create(['name' => 'Marc Admin']);
    $this->actingAs($this->admin);
});

describe('listing accounts', function () {
    it('lists every account for an administrator', function () {
        User::factory()->create(['name' => 'Julie Infirmière', 'email' => 'julie@cliniflow.test']);

        $this->getJson('/api/accounts')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Julie Infirmière')
            ->assertJsonPath('data.0.email', 'julie@cliniflow.test')
            ->assertJsonPath('data.0.role', 'nurse')
            ->assertJsonPath('data.0.roleLabel', 'Infirmière')
            ->assertJsonPath('data.0.isActive', true)
            ->assertJsonMissingPath('data.0.password');
    });

    it('forbids other roles from managing accounts', function (Role $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->getJson('/api/accounts')->assertForbidden();
        $this->postJson('/api/accounts', ['name' => 'X', 'email' => 'x@cliniflow.test', 'role' => 'nurse'])
            ->assertForbidden();
        $this->patchJson("/api/accounts/{$this->admin->id}/deactivate")->assertForbidden();
    })->with([Role::Nurse, Role::Doctor]);
});

describe('creating an account', function () {
    it('creates an account and emails a link to set the password', function () {
        Notification::fake();

        $response = $this->postJson('/api/accounts', [
            'name' => '  Sophie Médecin ',
            'email' => 'Sophie@CliniFlow.test',
            'role' => 'doctor',
        ])->assertCreated();

        $response->assertJsonPath('data.name', 'Sophie Médecin')
            ->assertJsonPath('data.email', 'sophie@cliniflow.test')
            ->assertJsonPath('data.role', 'doctor')
            ->assertJsonPath('data.isActive', true);

        $sophie = User::where('email', 'sophie@cliniflow.test')->sole();
        expect($sophie->role)->toBe(Role::Doctor);

        Notification::assertSentTo($sophie, function (SetPasswordNotification $notification) use ($sophie) {
            expect($notification->url($sophie))
                ->toStartWith('http://localhost:5173/definir-mot-de-passe?token=')
                ->toContain('email=sophie%40cliniflow.test');

            return true;
        });
    });

    it('refuses an email that is already used', function () {
        Notification::fake();
        User::factory()->create(['email' => 'julie@cliniflow.test']);

        $this->postJson('/api/accounts', ['name' => 'Autre Julie', 'email' => 'JULIE@cliniflow.test', 'role' => 'nurse'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Ce courriel est déjà utilisé.']);

        expect(User::where('email', 'julie@cliniflow.test')->count())->toBe(1);
        Notification::assertNothingSent();
    });

    it('validates the fields', function () {
        $this->postJson('/api/accounts', ['email' => 'pas-un-courriel', 'role' => 'chirurgien'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'Le nom est obligatoire.',
                'email' => 'Saisissez un courriel valide.',
                'role' => 'Ce rôle n’existe pas.',
            ]);
    });
});

describe('deactivating an account', function () {
    it('deactivates the account and closes its open sessions at once', function () {
        config(['session.driver' => 'database']);
        $julie = User::factory()->create();
        $other = User::factory()->create();
        foreach ([$julie->id, $julie->id, $other->id] as $i => $userId) {
            DB::table('sessions')->insert([
                'id' => "session-$i",
                'user_id' => $userId,
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
        }

        $this->patchJson("/api/accounts/{$julie->id}/deactivate")->assertNoContent();

        expect($julie->fresh()->is_active)->toBeFalse()
            ->and(DB::table('sessions')->where('user_id', $julie->id)->count())->toBe(0)
            ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1);
    });

    it('takes every right away from a deactivated account that is still logged in', function () {
        $nurse = User::factory()->create();
        $nurse->forceFill(['is_active' => false])->save();

        $this->actingAs($nurse)->postJson('/api/patients', [])->assertForbidden();
    });

    it('refuses to deactivate the last active administrator', function () {
        User::factory()->admin()->inactive()->create();

        $this->patchJson("/api/accounts/{$this->admin->id}/deactivate")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Impossible de désactiver le dernier administrateur actif.');

        expect($this->admin->fresh()->is_active)->toBeTrue();
    });

    it('lets an administrator deactivate their own account when another admin remains', function () {
        User::factory()->admin()->create();

        $this->patchJson("/api/accounts/{$this->admin->id}/deactivate")->assertNoContent();

        expect($this->admin->fresh()->is_active)->toBeFalse();
        $this->assertGuest('web');
    });

    it('answers 404 for an unknown account', function () {
        $this->patchJson('/api/accounts/9999/deactivate')->assertNotFound();
    });
});
