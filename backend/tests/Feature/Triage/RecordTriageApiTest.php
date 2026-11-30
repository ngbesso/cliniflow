<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    Date::setTestNow('2026-11-30 10:15:00');
    $this->nurse = User::factory()->create(['role' => Role::Nurse]);
    $this->actingAs($this->nurse);

    $this->patientId = $this->postJson('/api/patients', [
        'lastName' => 'Tremblay',
        'firstName' => 'Julie',
        'birthDate' => '1985-12-01',
        'nam' => 'TREJ85120112',
    ])->json('data.id');
});

/**
 * @param  array<string, mixed>  $overrides
 */
function recordTriage(array $overrides = [], ?string $patientId = null): TestResponse
{
    return test()->postJson('/api/patients/'.($patientId ?? test()->patientId).'/triages', array_merge([
        'spo2' => 98,
        'heartRate' => 80,
        'respiratoryRate' => 16,
        'systolicBloodPressure' => 120,
        'temperature' => 37.0,
        'pain' => 0,
        'consciousness' => 'alert',
        'symptoms' => [],
    ], $overrides));
}

describe('acceptance criteria of CLF-18', function () {
    it('gives P1 for a SpO2 of 88 %', function () {
        recordTriage(['spo2' => 88])
            ->assertCreated()
            ->assertJsonPath('data.priority', 1)
            ->assertJsonPath('data.priorityLabel', 'Réanimation')
            ->assertJsonPath('data.reasons', ['SpO2 88 % → P1']);
    });

    it('gives P1 for chest pain whatever the vital signs', function () {
        recordTriage(['symptoms' => ['chest-pain']])
            ->assertCreated()
            ->assertJsonPath('data.priority', 1);
    });

    it('gives P5 for a SpO2 of exactly 90 % with normal signs', function () {
        recordTriage(['spo2' => 90])
            ->assertCreated()
            ->assertJsonPath('data.priority', 5)
            ->assertJsonPath('data.reasons', []);
    });

    it('refuses a SpO2 of 120 and saves nothing', function () {
        recordTriage(['spo2' => 120])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['spo2' => 'La SpO2 doit être comprise entre 50 et 100 %.']);

        expect(DB::table('triages')->count())->toBe(0);
    });

    it('refuses a new triage while one is in progress', function () {
        $firstId = recordTriage()->json('data.id');

        recordTriage(['pain' => 9])
            ->assertConflict()
            ->assertJsonPath('message', 'Un triage est déjà en cours pour ce patient.')
            ->assertJsonPath('existingTriage.id', $firstId);

        expect(DB::table('triages')->count())->toBe(1);
    });
});

it('returns the whole triage and records the nurse and the time', function () {
    recordTriage(['heartRate' => 120, 'temperature' => 39.5, 'pain' => 6, 'symptoms' => ['poisoning']])
        ->assertCreated()
        ->assertJsonPath('data.patientId', $this->patientId)
        ->assertJsonPath('data.nurseId', $this->nurse->id)
        ->assertJsonPath('data.priority', 2)
        ->assertJsonPath('data.targetMinutes', 15)
        ->assertJsonPath('data.vitals.temperature', 39.5)
        ->assertJsonPath('data.symptoms', ['poisoning'])
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.recordedAt', '2026-11-30T10:15:00+00:00');

    $row = DB::table('triages')->first();
    expect($row->temperature_tenths)->toBe(395)
        ->and($row->nurse_id)->toBe($this->nurse->id);
});

it('answers 404 for an unknown patient', function () {
    recordTriage(patientId: '00000000-0000-4000-8000-000000000000')
        ->assertNotFound()
        ->assertJsonPath('message', 'Patient introuvable.');
});

it('validates the presence and type of every field', function () {
    test()->postJson("/api/patients/{$this->patientId}/triages", ['spo2' => 'beaucoup'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'spo2' => 'Saisissez un nombre entier.',
            'heartRate' => 'La fréquence cardiaque est obligatoire.',
            'temperature' => 'La température est obligatoire.',
            'consciousness' => 'Le niveau de conscience est obligatoire.',
            'symptoms' => 'La liste des symptômes est obligatoire (vide si aucun).',
        ]);
});

it('refuses an unknown symptom or consciousness level', function (array $overrides, string $field) {
    recordTriage($overrides)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    [['symptoms' => ['mal-de-tete']], 'symptoms'],
    [['consciousness' => 'endormi'], 'consciousness'],
]);

it('lets only nurses record a triage', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    recordTriage()->assertForbidden();
})->with([Role::Doctor, Role::Admin]);
