<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

const QUEUE_VITALS = [
    'spo2' => 98,
    'heartRate' => 80,
    'respiratoryRate' => 16,
    'systolicBloodPressure' => 120,
    'temperature' => 37.0,
    'pain' => 0,
    'consciousness' => 'alert',
    'symptoms' => [],
];

/**
 * Enregistre un patient, son triage, et le valide si demandé.
 *
 * @param  array<string, mixed>  $vitals
 */
function queuedPatient(string $lastName, string $nam, string $birthDate, array $vitals = [], bool $validate = true): string
{
    $patientId = test()->postJson('/api/patients', [
        'lastName' => $lastName,
        'firstName' => 'Test',
        'birthDate' => $birthDate,
        'nam' => $nam,
    ])->json('data.id');

    $triageId = test()->postJson("/api/patients/{$patientId}/triages", array_merge(QUEUE_VITALS, $vitals))
        ->json('data.id');

    if ($validate) {
        test()->postJson("/api/triages/{$triageId}/validate")->assertOk();
    }

    return $triageId;
}

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->nurse = User::factory()->create(['role' => Role::Nurse]);
    $this->doctor = User::factory()->doctor()->create();
    $this->actingAs($this->nurse);
});

it('sorts by priority, then by validation time', function () {
    Date::setTestNow('2026-11-30 10:00:00');
    $p5 = queuedPatient('Roy', 'ROYM85120112', '1990-01-01');
    Date::setTestNow('2026-11-30 10:05:00');
    $p3Late = queuedPatient('Gagnon', 'GAGJ85120112', '1990-01-01', ['pain' => 6]);
    Date::setTestNow('2026-11-30 10:01:00');
    $p3Early = queuedPatient('Côté', 'COTM85120112', '1990-01-01', ['pain' => 6]);
    Date::setTestNow('2026-11-30 10:10:00');
    $p1 = queuedPatient('Tremblay', 'TREJ85120112', '1990-01-01', ['spo2' => 85]);

    $this->actingAs($this->doctor)
        ->getJson('/api/queue')
        ->assertOk()
        ->assertJsonPath('meta.count', 4)
        ->assertJsonPath('data.*.triageId', [$p1, $p3Early, $p3Late, $p5]);
});

it('breaks a tie at the same second by triage identifier', function () {
    Date::setTestNow('2026-11-30 10:00:00');
    $a = queuedPatient('Roy', 'ROYM85120112', '1990-01-01', ['pain' => 6]);
    $b = queuedPatient('Gagnon', 'GAGJ85120112', '1990-01-01', ['pain' => 6]);
    $expected = [$a, $b];
    sort($expected);

    $this->actingAs($this->doctor)
        ->getJson('/api/queue')
        ->assertJsonPath('data.*.triageId', $expected);
});

it('shows the name, the age, the priority and the waiting time', function () {
    Date::setTestNow('2026-11-30 10:00:00');
    queuedPatient('Tremblay', 'TREJ85120112', '1985-12-01', ['pain' => 6]);
    Date::setTestNow('2026-11-30 10:12:40');

    $this->actingAs($this->doctor)
        ->getJson('/api/queue')
        ->assertOk()
        ->assertJsonPath('data.0.patient.lastName', 'Tremblay')
        ->assertJsonPath('data.0.patient.firstName', 'Test')
        ->assertJsonPath('data.0.patient.age', 40)
        ->assertJsonPath('data.0.priority', 3)
        ->assertJsonPath('data.0.priorityLabel', 'Urgent')
        ->assertJsonPath('data.0.targetMinutes', 30)
        ->assertJsonPath('data.0.validatedAt', '2026-11-30T10:00:00+00:00')
        ->assertJsonPath('data.0.waitingMinutes', 12)
        ->assertJsonMissingPath('data.0.patient.nam');
});

it('gives the age on the current day at the clinic, not in UTC', function (string $now, int $age) {
    Date::setTestNow('2026-11-30 10:00:00');
    queuedPatient('Tremblay', 'TREJ85120112', '1985-12-01');
    Date::setTestNow($now);

    $this->actingAs($this->doctor)
        ->getJson('/api/queue')
        ->assertOk()
        ->assertJsonPath('data.0.patient.age', $age)
        ->assertJsonPath('data.0.validatedAt', '2026-11-30T10:00:00+00:00');
})->with([
    'evening before the birthday (22:09 EST)' => ['2026-12-01 03:09:00', 40],
    'last second before the birthday' => ['2026-12-01 04:59:59', 40],
    'birthday, at midnight' => ['2026-12-01 05:00:00', 41],
    'birthday, in the evening' => ['2026-12-02 03:09:00', 41],
]);

it('leaves out triages that are still in progress', function () {
    Date::setTestNow('2026-11-30 10:00:00');
    queuedPatient('Tremblay', 'TREJ85120112', '1985-12-01', validate: false);

    $this->actingAs($this->doctor)
        ->getJson('/api/queue')
        ->assertOk()
        ->assertExactJson(['data' => [], 'meta' => ['count' => 0]]);

    expect(DB::table('triages')->count())->toBe(1);
});

it('returns an empty queue when nobody is waiting', function () {
    $this->actingAs($this->doctor)
        ->getJson('/api/queue')
        ->assertOk()
        ->assertExactJson(['data' => [], 'meta' => ['count' => 0]]);
});

it('lets only doctors see the queue', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->getJson('/api/queue')->assertForbidden();
})->with([Role::Nurse, Role::Admin]);
