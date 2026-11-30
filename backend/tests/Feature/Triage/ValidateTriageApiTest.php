<?php

use App\Enums\Role;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Domain\Triage;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

const VALID_VITALS = [
    'spo2' => 98,
    'heartRate' => 80,
    'respiratoryRate' => 16,
    'systolicBloodPressure' => 120,
    'temperature' => 37.0,
    'pain' => 0,
    'consciousness' => 'alert',
    'symptoms' => [],
];

function newPatientWithTriage(string $nam, array $vitals = []): array
{
    $patientId = test()->postJson('/api/patients', [
        'lastName' => 'Patient',
        'firstName' => $nam,
        'birthDate' => '1985-12-01',
        'nam' => $nam,
    ])->json('data.id');

    $triageId = test()->postJson("/api/patients/{$patientId}/triages", array_merge(VALID_VITALS, $vitals))
        ->assertCreated()
        ->json('data.id');

    return [$patientId, $triageId];
}

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    Date::setTestNow('2026-11-30 10:15:00');
    $this->nurse = User::factory()->create(['role' => Role::Nurse]);
    $this->actingAs($this->nurse);
    [$this->patientId, $this->triageId] = newPatientWithTriage('TREJ85120112', ['pain' => 6]);
    Date::setTestNow('2026-11-30 10:45:00');
});

it('validates the triage, with the validation time and the nurse', function () {
    $this->postJson("/api/triages/{$this->triageId}/validate")
        ->assertOk()
        ->assertJsonPath('data.status', 'validated')
        ->assertJsonPath('data.validatedBy', $this->nurse->id)
        ->assertJsonPath('data.validatedAt', '2026-11-30T10:45:00+00:00')
        ->assertJsonPath('data.priority', 3);

    $row = DB::table('triages')->where('id', $this->triageId)->first();
    expect($row->status)->toBe('validated')
        ->and($row->validated_by)->toBe($this->nurse->id);
});

it('puts the patient in the queue', function () {
    expect(app(TriageRepository::class)->findWaiting())->toBe([]);

    $this->postJson("/api/triages/{$this->triageId}/validate")->assertOk();

    expect(array_map(fn (Triage $t) => $t->patientId(), app(TriageRepository::class)->findWaiting()))
        ->toBe([$this->patientId]);
});

it('refuses any modification once validated', function () {
    $this->postJson("/api/triages/{$this->triageId}/validate")->assertOk();

    $this->putJson("/api/triages/{$this->triageId}", array_merge(VALID_VITALS, ['pain' => 9]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Ce triage est validé : il ne peut plus être modifié.');

    expect(DB::table('triages')->value('pain'))->toBe(6);
});

it('refuses to validate twice', function () {
    $this->postJson("/api/triages/{$this->triageId}/validate")->assertOk();

    $this->postJson("/api/triages/{$this->triageId}/validate")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Ce triage est déjà validé.');
});

it('refuses a new triage while the patient waits in the queue', function () {
    $this->postJson("/api/triages/{$this->triageId}/validate")->assertOk();

    $this->postJson("/api/patients/{$this->patientId}/triages", VALID_VITALS)
        ->assertConflict()
        ->assertJsonPath('message', 'Ce patient est déjà trié et attend un médecin.')
        ->assertJsonPath('existingTriage.status', 'validated');
});

it('orders the queue by priority, then by validation time', function () {
    [, $p5] = newPatientWithTriage('ROYM85120112');
    [, $p1] = newPatientWithTriage('GAGJ85120112', ['spo2' => 85]);

    Date::setTestNow('2026-11-30 10:46:00');
    $this->postJson("/api/triages/{$p5}/validate")->assertOk();
    Date::setTestNow('2026-11-30 10:47:00');
    $this->postJson("/api/triages/{$this->triageId}/validate")->assertOk();
    Date::setTestNow('2026-11-30 10:48:00');
    $this->postJson("/api/triages/{$p1}/validate")->assertOk();

    expect(array_map(fn (Triage $t) => $t->id()->value(), app(TriageRepository::class)->findWaiting()))
        ->toBe([$p1, $this->triageId, $p5]);
});

it('answers 404 for an unknown triage', function () {
    $this->postJson('/api/triages/00000000-0000-4000-8000-000000000000/validate')
        ->assertNotFound()
        ->assertJsonPath('message', 'Triage introuvable.');
});

it('lets only nurses validate a triage', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->postJson("/api/triages/{$this->triageId}/validate")->assertForbidden();
})->with([Role::Doctor, Role::Admin]);
