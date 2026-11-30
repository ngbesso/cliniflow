<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

const NORMAL_VITALS = [
    'spo2' => 98,
    'heartRate' => 80,
    'respiratoryRate' => 16,
    'systolicBloodPressure' => 120,
    'temperature' => 37.0,
    'pain' => 0,
    'consciousness' => 'alert',
    'symptoms' => [],
];

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    Date::setTestNow('2026-11-30 10:15:00');
    $this->firstNurse = User::factory()->create(['role' => Role::Nurse]);
    $this->actingAs($this->firstNurse);

    $patientId = $this->postJson('/api/patients', [
        'lastName' => 'Tremblay',
        'firstName' => 'Julie',
        'birthDate' => '1985-12-01',
        'nam' => 'TREJ85120112',
    ])->json('data.id');

    $this->triageId = $this->postJson("/api/patients/{$patientId}/triages", NORMAL_VITALS)
        ->assertCreated()
        ->assertJsonPath('data.priority', 5)
        ->json('data.id');

    $this->secondNurse = User::factory()->create(['role' => Role::Nurse]);
    $this->actingAs($this->secondNurse);
    Date::setTestNow('2026-11-30 10:40:00');
});

/**
 * @param  array<string, mixed>  $overrides
 */
function reviseTriage(array $overrides = [], ?string $triageId = null): TestResponse
{
    return test()->putJson('/api/triages/'.($triageId ?? test()->triageId), array_merge(NORMAL_VITALS, $overrides));
}

it('recomputes the priority: P5, then pain 6 → P3', function () {
    reviseTriage(['pain' => 6])
        ->assertOk()
        ->assertJsonPath('data.priority', 3)
        ->assertJsonPath('data.priorityLabel', 'Urgent')
        ->assertJsonPath('data.reasons', ['Douleur 6/10 → P3'])
        ->assertJsonPath('data.status', 'in_progress');
});

it('keeps the old and the new values, with who measured them and when', function () {
    reviseTriage(['pain' => 6])
        ->assertOk()
        ->assertJsonPath('data.vitals.pain', 6)
        ->assertJsonPath('data.measuredBy', $this->secondNurse->id)
        ->assertJsonPath('data.measuredAt', '2026-11-30T10:40:00+00:00')
        ->assertJsonPath('data.nurseId', $this->firstNurse->id)
        ->assertJsonPath('data.recordedAt', '2026-11-30T10:15:00+00:00')
        ->assertJsonCount(1, 'data.history')
        ->assertJsonPath('data.history.0.vitals.pain', 0)
        ->assertJsonPath('data.history.0.priority', 5)
        ->assertJsonPath('data.history.0.measuredBy', $this->firstNurse->id)
        ->assertJsonPath('data.history.0.measuredAt', '2026-11-30T10:15:00+00:00');

    expect(DB::table('triage_measurements')->count())->toBe(1);
});

it('keeps every successive measurement', function () {
    reviseTriage(['pain' => 6])->assertOk();
    Date::setTestNow('2026-11-30 10:50:00');

    reviseTriage(['pain' => 6, 'symptoms' => ['poisoning']])
        ->assertOk()
        ->assertJsonPath('data.priority', 2)
        ->assertJsonCount(2, 'data.history')
        ->assertJsonPath('data.history.0.priority', 5)
        ->assertJsonPath('data.history.1.priority', 3);
});

it('refuses to modify a validated triage', function () {
    DB::table('triages')->where('id', $this->triageId)->update(['status' => 'validated']);

    reviseTriage(['pain' => 6])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Ce triage est validé : il ne peut plus être modifié.');

    expect(DB::table('triage_measurements')->count())->toBe(0)
        ->and(DB::table('triages')->value('pain'))->toBe(0);
});

it('refuses an impossible value and changes nothing', function () {
    reviseTriage(['spo2' => 120])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['spo2']);

    expect(DB::table('triage_measurements')->count())->toBe(0);
});

it('answers 404 for an unknown triage', function () {
    reviseTriage(triageId: '00000000-0000-4000-8000-000000000000')
        ->assertNotFound()
        ->assertJsonPath('message', 'Triage introuvable.');
});

it('lets only nurses modify a triage', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    reviseTriage(['pain' => 6])->assertForbidden();
})->with([Role::Doctor, Role::Admin]);
