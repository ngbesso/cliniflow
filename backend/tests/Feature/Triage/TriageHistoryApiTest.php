<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

function historyPatient(string $lastName, string $nam): string
{
    return test()->actingAs(test()->nurse)->postJson('/api/patients', [
        'lastName' => $lastName,
        'firstName' => 'Julie',
        'birthDate' => '1985-06-15',
        'nam' => $nam,
    ])->json('data.id');
}

/**
 * Une visite : triage par l'infirmière, puis validation et prise en charge
 * selon l'étape demandée.
 */
function completeVisit(string $patientId, string $date, int $pain = 0, string $until = 'taken_in_charge'): string
{
    Date::setTestNow($date);
    test()->actingAs(test()->nurse);

    $triageId = test()->postJson("/api/patients/{$patientId}/triages", [
        'spo2' => 98,
        'heartRate' => 80,
        'respiratoryRate' => 16,
        'systolicBloodPressure' => 120,
        'temperature' => 37.0,
        'pain' => $pain,
        'consciousness' => 'alert',
        'symptoms' => [],
    ])->assertCreated()->json('data.id');

    if ($until !== 'in_progress') {
        test()->postJson("/api/triages/{$triageId}/validate")->assertOk();
    }

    if ($until === 'taken_in_charge') {
        test()->actingAs(test()->doctor)->postJson("/api/triages/{$triageId}/take-charge")->assertOk();
    }

    test()->actingAs(test()->doctor);

    return $triageId;
}

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173');
    $this->nurse = User::factory()->create(['role' => Role::Nurse, 'name' => 'Sophie Infirmière']);
    $this->doctor = User::factory()->doctor()->create();
    $this->patientId = historyPatient('Tremblay', 'TREJ85061512');
});

it('lists the past triages from newest to oldest, with date, priority and nurse', function () {
    $old = completeVisit($this->patientId, '2026-09-01 10:00:00', pain: 6);
    $recent = completeVisit($this->patientId, '2026-11-01 14:30:00');

    $this->getJson("/api/patients/{$this->patientId}/triages")
        ->assertOk()
        ->assertExactJson([
            'data' => [
                [
                    'triageId' => $recent,
                    'recordedAt' => '2026-11-01T14:30:00+00:00',
                    'priority' => 5,
                    'priorityLabel' => 'Non urgent',
                    'nurseName' => 'Sophie Infirmière',
                ],
                [
                    'triageId' => $old,
                    'recordedAt' => '2026-09-01T10:00:00+00:00',
                    'priority' => 3,
                    'priorityLabel' => 'Urgent',
                    'nurseName' => 'Sophie Infirmière',
                ],
            ],
            'meta' => [
                'patient' => ['id' => $this->patientId, 'lastName' => 'Tremblay', 'firstName' => 'Julie'],
                'page' => 1,
                'lastPage' => 1,
                'perPage' => 10,
                'total' => 2,
            ],
        ]);
});

it('paginates by 10 without repeating or forgetting any triage, even at the same second', function () {
    $ids = array_map(fn () => completeVisit($this->patientId, '2026-10-01 10:00:00'), range(1, 12));

    $first = $this->getJson("/api/patients/{$this->patientId}/triages")
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.lastPage', 2)
        ->assertJsonPath('meta.total', 12)
        ->json('data.*.triageId');
    $second = $this->getJson("/api/patients/{$this->patientId}/triages?page=2")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.page', 2)
        ->json('data.*.triageId');

    rsort($ids);
    expect([...$first, ...$second])->toBe($ids);
});

it('only lists the triages before the current visit', function () {
    $first = completeVisit($this->patientId, '2026-09-01 10:00:00');
    $second = completeVisit($this->patientId, '2026-10-01 10:00:00');
    completeVisit($this->patientId, '2026-11-01 10:00:00');

    $this->getJson("/api/patients/{$this->patientId}/triages?before={$second}")
        ->assertOk()
        ->assertJsonPath('data.*.triageId', [$first])
        ->assertJsonPath('meta.total', 1);
});

it('orders triages of the same second the same way when a reference is given', function () {
    $ids = array_map(fn () => completeVisit($this->patientId, '2026-10-01 10:00:00'), range(1, 4));
    rsort($ids);

    $this->getJson("/api/patients/{$this->patientId}/triages?before={$ids[1]}")
        ->assertJsonPath('data.*.triageId', [$ids[2], $ids[3]]);
});

it('has no past triage on a first visit', function () {
    $current = completeVisit($this->patientId, '2026-11-01 10:00:00');

    $this->getJson("/api/patients/{$this->patientId}/triages?before={$current}")
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 0)
        ->assertJsonPath('meta.lastPage', 1);
});

it('leaves out an open triage', function (string $until) {
    $past = completeVisit($this->patientId, '2026-09-01 10:00:00');
    $open = completeVisit($this->patientId, '2026-11-01 10:00:00', until: $until);

    $this->getJson("/api/patients/{$this->patientId}/triages")->assertJsonPath('data.*.triageId', [$past]);
    $this->getJson("/api/patients/{$this->patientId}/triages?before={$open}")->assertJsonPath('data.*.triageId', [$past]);
})->with(['in_progress', 'validated']);

it('never mixes the triages of two patients', function () {
    $mine = completeVisit($this->patientId, '2026-09-01 10:00:00');
    $otherPatient = historyPatient('Roy', 'ROYM90010101');
    $other = completeVisit($otherPatient, '2026-08-01 10:00:00');

    $this->getJson("/api/patients/{$this->patientId}/triages")->assertJsonPath('data.*.triageId', [$mine]);
    $this->getJson("/api/patients/{$this->patientId}/triages?before={$other}")
        ->assertNotFound()
        ->assertJsonPath('message', 'Triage introuvable.');
});

it('shows the final priority of a corrected triage and the nurse who opened it', function () {
    $triageId = completeVisit($this->patientId, '2026-09-01 10:00:00', until: 'in_progress');
    $colleague = User::factory()->create(['role' => Role::Nurse, 'name' => 'Autre Infirmière']);

    $this->actingAs($colleague)->putJson("/api/triages/{$triageId}", [
        'spo2' => 98, 'heartRate' => 80, 'respiratoryRate' => 16, 'systolicBloodPressure' => 120,
        'temperature' => 37.0, 'pain' => 9, 'consciousness' => 'alert', 'symptoms' => [],
    ])->assertOk();
    $this->postJson("/api/triages/{$triageId}/validate")->assertOk();
    $this->actingAs($this->doctor)->postJson("/api/triages/{$triageId}/take-charge")->assertOk();

    $this->getJson("/api/patients/{$this->patientId}/triages")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.priority', 2)
        ->assertJsonPath('data.0.nurseName', 'Sophie Infirmière');
});

it('returns an empty page beyond the last one', function () {
    completeVisit($this->patientId, '2026-09-01 10:00:00');

    $this->getJson("/api/patients/{$this->patientId}/triages?page=5")
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.lastPage', 1);
});

it('answers 404 for an unknown patient', function () {
    $this->actingAs($this->doctor)
        ->getJson('/api/patients/00000000-0000-4000-8000-000000000000/triages')
        ->assertNotFound()
        ->assertJsonPath('message', 'Patient introuvable.');
});

it('refuses invalid parameters', function (string $query, string $field, string $message) {
    $this->actingAs($this->doctor)
        ->getJson("/api/patients/{$this->patientId}/triages?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);
})->with([
    'page zero' => ['page=0', 'page', 'Le numéro de page est invalide.'],
    'page as text' => ['page=abc', 'page', 'Le numéro de page est invalide.'],
    'huge page' => ['page=9223372036854775807', 'page', 'Le numéro de page est invalide.'],
    'reference that is not a uuid' => ['before=abc', 'before', 'Le triage de référence est invalide.'],
    'reference as a list' => ['before[]=abc', 'before', 'Le triage de référence est invalide.'],
]);

it('lets only doctors see the history', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->getJson("/api/patients/{$this->patientId}/triages")
        ->assertForbidden();
})->with([Role::Nurse, Role::Admin]);

it('asks a visitor to log in', function () {
    auth()->guard('web')->logout();

    $this->getJson("/api/patients/{$this->patientId}/triages")->assertUnauthorized();
    expect(DB::table('triages')->count())->toBe(0);
});
