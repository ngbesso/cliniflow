<?php

use App\Enums\Role;
use App\Features\Triage\Application\Ports\TriageRepository;
use App\Features\Triage\Domain\Exceptions\TriageAlreadyValidated;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Tests\Unit\Features\Triage\Domain\VitalSignsFactory;

const CHARGE_VITALS = [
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
 * @param  array<string, mixed>  $vitals
 * @return array{string, string} identifiants du patient et du triage
 */
function triagedPatient(string $lastName, string $nam, array $vitals = [], bool $validate = true): array
{
    test()->actingAs(test()->nurse);

    $patientId = test()->postJson('/api/patients', [
        'lastName' => $lastName,
        'firstName' => 'Test',
        'birthDate' => '1985-12-01',
        'nam' => $nam,
    ])->json('data.id');

    $triageId = test()->postJson("/api/patients/{$patientId}/triages", array_merge(CHARGE_VITALS, $vitals))
        ->json('data.id');

    if ($validate) {
        test()->postJson("/api/triages/{$triageId}/validate")->assertOk();
    }

    return [$patientId, $triageId];
}

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    Date::setTestNow('2026-11-30 10:45:00');
    $this->nurse = User::factory()->create(['role' => Role::Nurse]);
    $this->doctor = User::factory()->doctor()->create();
    $this->colleague = User::factory()->doctor()->create();
    [$this->patientId, $this->triageId] = triagedPatient('Tremblay', 'TREJ85120112', ['pain' => 6]);
    Date::setTestNow('2026-11-30 11:00:00');
});

it('moves the patient from the queue to « Mes patients »', function () {
    $this->actingAs($this->doctor);
    $this->getJson('/api/my-patients')->assertOk()->assertExactJson(['data' => [], 'meta' => ['count' => 0]]);

    $this->postJson("/api/triages/{$this->triageId}/take-charge")->assertOk();

    $this->getJson('/api/queue')->assertOk()->assertJsonPath('meta.count', 0);
    $this->getJson('/api/my-patients')
        ->assertOk()
        ->assertExactJson([
            'data' => [[
                'triageId' => $this->triageId,
                'patient' => [
                    'id' => $this->patientId,
                    'lastName' => 'Tremblay',
                    'firstName' => 'Test',
                    'age' => 40,
                ],
                'priority' => 3,
                'priorityLabel' => 'Urgent',
                'takenInChargeAt' => '2026-11-30T11:00:00+00:00',
            ]],
            'meta' => ['count' => 1],
        ]);
});

it('gives the age in « Mes patients » on the current day at the clinic', function (string $now, int $age) {
    $this->actingAs($this->doctor)->postJson("/api/triages/{$this->triageId}/take-charge")->assertOk();
    Date::setTestNow($now);

    $this->getJson('/api/my-patients')
        ->assertOk()
        ->assertJsonPath('data.0.patient.age', $age)
        ->assertJsonPath('data.0.takenInChargeAt', '2026-11-30T11:00:00+00:00');
})->with([
    'evening before the birthday (22:09 EST)' => ['2026-12-01 03:09:00', 40],
    'birthday, at midnight' => ['2026-12-01 05:00:00', 41],
]);

it('records the doctor and the time', function () {
    $this->actingAs($this->doctor)
        ->postJson("/api/triages/{$this->triageId}/take-charge")
        ->assertOk()
        ->assertJsonPath('data.status', 'taken_in_charge')
        ->assertJsonPath('data.takenInChargeBy', $this->doctor->id)
        ->assertJsonPath('data.takenInChargeAt', '2026-11-30T11:00:00+00:00')
        ->assertJsonPath('data.validatedBy', $this->nurse->id);

    $row = DB::table('triages')->where('id', $this->triageId)->first();
    expect($row->taken_in_charge_by)->toBe($this->doctor->id)
        ->and($row->taken_in_charge_at)->toBe('2026-11-30 11:00:00');
});

it('refuses the second doctor', function () {
    $this->actingAs($this->doctor)->postJson("/api/triages/{$this->triageId}/take-charge")->assertOk();

    $this->actingAs($this->colleague)
        ->postJson("/api/triages/{$this->triageId}/take-charge")
        ->assertConflict()
        ->assertJsonPath('message', 'Ce patient est déjà pris en charge.');

    $this->getJson('/api/my-patients')->assertJsonPath('meta.count', 0);
    expect(DB::table('triages')->value('taken_in_charge_by'))->toBe($this->doctor->id);
});

it('lets only one doctor win when both read the triage before either writes', function () {
    $repository = app(TriageRepository::class);
    $now = new DateTimeImmutable('2026-11-30 11:00:00');

    $first = $repository->findById($this->triageId)->takeCharge($this->doctor->id, $now);
    $second = $repository->findById($this->triageId)->takeCharge($this->colleague->id, $now);

    expect($repository->claim($first))->toBeTrue()
        ->and($repository->claim($second))->toBeFalse()
        ->and(DB::table('triages')->value('taken_in_charge_by'))->toBe($this->doctor->id);
});

it('never puts a patient back in the queue from an outdated read', function (Closure $change, string $message) {
    [, $triageId] = triagedPatient('Roy', 'ROYM85120112', validate: false);
    $repository = app(TriageRepository::class);
    $now = new DateTimeImmutable('2026-11-30 11:00:00');

    // Une infirmière lit le triage encore en cours…
    $outdated = $change($repository->findById($triageId), $this->nurse->id, $now);

    // … pendant qu'une collègue le valide et qu'un médecin prend le patient.
    $repository->save($repository->findById($triageId)->validate($this->nurse->id, $now));
    expect($repository->claim($repository->findById($triageId)->takeCharge($this->doctor->id, $now)))->toBeTrue();

    expect(fn () => $repository->save($outdated))->toThrow(TriageAlreadyValidated::class, $message)
        ->and(DB::table('triages')->where('id', $triageId)->value('status'))->toBe('taken_in_charge')
        ->and(DB::table('triage_measurements')->count())->toBe(0);
})->with([
    'outdated validation' => [
        fn ($triage, $nurseId, $now) => $triage->validate($nurseId, $now),
        'Ce triage est déjà validé.',
    ],
    'outdated correction' => [
        fn ($triage, $nurseId, $now) => $triage->revise(VitalSignsFactory::make(['pain' => 9]), [], $nurseId, $now),
        'Ce triage est validé : il ne peut plus être modifié.',
    ],
]);

it('refuses a triage that is not validated yet', function () {
    [, $triageId] = triagedPatient('Roy', 'ROYM85120112', validate: false);

    $this->actingAs($this->doctor)
        ->postJson("/api/triages/{$triageId}/take-charge")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Ce triage n’est pas encore validé.');
});

it('keeps the triage locked, but allows a new one for a later visit', function () {
    $this->actingAs($this->doctor)->postJson("/api/triages/{$this->triageId}/take-charge")->assertOk();
    $this->actingAs($this->nurse);

    $this->putJson("/api/triages/{$this->triageId}", CHARGE_VITALS)->assertUnprocessable();
    $this->postJson("/api/triages/{$this->triageId}/validate")->assertUnprocessable();
    $this->postJson("/api/patients/{$this->patientId}/triages", CHARGE_VITALS)->assertCreated();
});

it('sorts « Mes patients » by priority, without those of a colleague', function () {
    [, $urgent] = triagedPatient('Gagnon', 'GAGJ85120112', ['spo2' => 85]);
    [, $other] = triagedPatient('Roy', 'ROYM85120112');

    $this->actingAs($this->colleague)->postJson("/api/triages/{$other}/take-charge")->assertOk();
    $this->actingAs($this->doctor);
    $this->postJson("/api/triages/{$this->triageId}/take-charge")->assertOk();
    $this->postJson("/api/triages/{$urgent}/take-charge")->assertOk();

    $this->getJson('/api/my-patients')
        ->assertOk()
        ->assertJsonPath('data.*.triageId', [$urgent, $this->triageId]);
});

it('answers 404 for an unknown triage', function () {
    $this->actingAs($this->doctor)
        ->postJson('/api/triages/00000000-0000-4000-8000-000000000000/take-charge')
        ->assertNotFound()
        ->assertJsonPath('message', 'Triage introuvable.');
});

it('lets only doctors take charge of patients', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->postJson("/api/triages/{$this->triageId}/take-charge")->assertForbidden();
    $this->getJson('/api/my-patients')->assertForbidden();
})->with([Role::Nurse, Role::Admin]);
