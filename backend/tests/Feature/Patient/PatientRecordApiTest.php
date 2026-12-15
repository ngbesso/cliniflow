<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

const RECORD_VITALS = [
    'spo2' => 98,
    'heartRate' => 80,
    'respiratoryRate' => 16,
    'systolicBloodPressure' => 120,
    'temperature' => 37.2,
    'pain' => 6,
    'consciousness' => 'alert',
    'symptoms' => ['chest-pain'],
];

function recordApiPatient(string $lastName, string $nam): string
{
    return test()->actingAs(test()->nurse)->postJson('/api/patients', [
        'lastName' => $lastName,
        'firstName' => 'Julie',
        'birthDate' => '1985-06-15',
        'nam' => $nam,
    ])->json('data.id');
}

/**
 * Une visite du patient, arrêtée à l'étape demandée.
 */
function recordApiVisit(string $patientId, string $date, string $until = 'taken_in_charge', array $vitals = []): string
{
    Date::setTestNow($date);

    $triageId = test()->actingAs(test()->nurse)
        ->postJson("/api/patients/{$patientId}/triages", [...RECORD_VITALS, ...$vitals])
        ->assertCreated()
        ->json('data.id');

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
    $this->doctor = User::factory()->doctor()->create(['name' => 'Marc Médecin']);
    Date::setTestNow('2026-12-13 15:00:00');
    $this->patientId = recordApiPatient('Tremblay', 'TREJ85061512');
});

it('shows the identity, the current triage and the past triages', function () {
    $past = recordApiVisit($this->patientId, '2026-09-01 10:00:00', vitals: ['pain' => 0, 'symptoms' => []]);
    $current = recordApiVisit($this->patientId, '2026-12-13 14:00:00');
    Date::setTestNow('2026-12-13 15:00:00');

    $this->getJson("/api/patients/{$this->patientId}")
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson([
            'data' => [
                'id' => $this->patientId,
                'lastName' => 'Tremblay',
                'firstName' => 'Julie',
                'birthDate' => '1985-06-15',
                'age' => 41,
                'maskedNam' => '•••• •••• 1512',
                'currentTriage' => [
                    'id' => $current,
                    'status' => 'taken_in_charge',
                    'priority' => 1,
                    'priorityLabel' => 'Réanimation',
                    'reasons' => ['Douleur thoracique → P1', 'Douleur 6/10 → P3'],
                    'vitals' => [
                        'spo2' => 98,
                        'heartRate' => 80,
                        'respiratoryRate' => 16,
                        'systolicBloodPressure' => 120,
                        'temperature' => 37.2,
                        'pain' => 6,
                        'consciousness' => 'alert',
                    ],
                    'symptoms' => ['chest-pain'],
                    'recordedAt' => '2026-12-13T14:00:00+00:00',
                    'nurseName' => 'Sophie Infirmière',
                    'validatedAt' => '2026-12-13T14:00:00+00:00',
                    'takenInChargeAt' => '2026-12-13T14:00:00+00:00',
                    'doctorName' => 'Marc Médecin',
                ],
                'pastTriages' => [
                    'data' => [[
                        'triageId' => $past,
                        'recordedAt' => '2026-09-01T10:00:00+00:00',
                        'priority' => 5,
                        'priorityLabel' => 'Non urgent',
                        'nurseName' => 'Sophie Infirmière',
                    ]],
                    'total' => 1,
                ],
                'labResults' => ['data' => [], 'total' => 0],
            ],
        ]);
});

it('shows the lab results attached to the record, most recent first', function () {
    $other = recordApiPatient('Roy', 'ROYM90010101');
    $insert = fn (string $id, string $patientId, string $label, string $observedAt, ?float $low, ?float $high) => DB::table('lab_results')->insert([
        'id' => $id, 'external_id' => "ext-{$id}", 'patient_id' => $patientId, 'code' => '2823-3', 'label' => $label,
        'value' => 5.8, 'unit' => 'mmol/L', 'reference_low' => $low, 'reference_high' => $high,
        'observed_at' => $observedAt, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $insert('00000000-0000-4000-8000-00000000000a', $this->patientId, 'Potassium', '2026-12-12 10:00:00', 3.5, 5.0);
    $insert('00000000-0000-4000-8000-00000000000b', $this->patientId, 'Troponine I', '2026-12-13 14:20:00', null, null);
    $insert('00000000-0000-4000-8000-00000000000c', $other, 'Sodium', '2026-12-13 15:00:00', 135, 145);

    $this->actingAs($this->doctor)
        ->getJson("/api/patients/{$this->patientId}")
        ->assertOk()
        ->assertJsonPath('data.labResults.total', 2)
        ->assertJsonPath('data.labResults.data', [
            [
                'id' => '00000000-0000-4000-8000-00000000000b',
                'observedAt' => '2026-12-13T14:20:00+00:00',
                'code' => '2823-3',
                'label' => 'Troponine I',
                'value' => 5.8,
                'unit' => 'mmol/L',
                'referenceLow' => null,
                'referenceHigh' => null,
            ],
            [
                'id' => '00000000-0000-4000-8000-00000000000a',
                'observedAt' => '2026-12-12T10:00:00+00:00',
                'code' => '2823-3',
                'label' => 'Potassium',
                'value' => 5.8,
                'unit' => 'mmol/L',
                'referenceLow' => 3.5,
                'referenceHigh' => 5,
            ],
        ]);
});

it('never sends the full NAM with the record', function () {
    $response = $this->actingAs($this->doctor)->getJson("/api/patients/{$this->patientId}")->assertOk();

    expect($response->getContent())->not->toContain('TREJ')->not->toContain('85061512');
});

it('shows an open triage as the current one, waiting for a doctor', function (string $until, string $status) {
    $past = recordApiVisit($this->patientId, '2026-09-01 10:00:00');
    $open = recordApiVisit($this->patientId, '2026-12-13 14:00:00', until: $until);

    $this->getJson("/api/patients/{$this->patientId}")
        ->assertOk()
        ->assertJsonPath('data.currentTriage.id', $open)
        ->assertJsonPath('data.currentTriage.status', $status)
        ->assertJsonPath('data.currentTriage.takenInChargeAt', null)
        ->assertJsonPath('data.currentTriage.doctorName', null)
        ->assertJsonPath('data.pastTriages.data.*.triageId', [$past]);
})->with([
    'being entered' => ['in_progress', 'in_progress'],
    'in the queue' => ['validated', 'validated'],
]);

it('keeps only the 5 most recent past triages and counts all of them', function () {
    $past = array_map(fn (int $month) => recordApiVisit($this->patientId, "2026-0{$month}-01 10:00:00"), range(1, 7));
    recordApiVisit($this->patientId, '2026-12-13 14:00:00');

    $this->getJson("/api/patients/{$this->patientId}")
        ->assertJsonPath('data.pastTriages.data.*.triageId', array_reverse(array_slice($past, 2)))
        ->assertJsonPath('data.pastTriages.total', 7);
});

it('shows an empty record for a patient never triaged', function () {
    $this->actingAs($this->doctor)
        ->getJson("/api/patients/{$this->patientId}")
        ->assertOk()
        ->assertJsonPath('data.currentTriage', null)
        ->assertJsonPath('data.pastTriages', ['data' => [], 'total' => 0]);
});

it('never mixes the triages of two patients', function () {
    $other = recordApiPatient('Roy', 'ROYM90010101');
    recordApiVisit($other, '2026-12-13 14:00:00');

    $this->actingAs($this->doctor)
        ->getJson("/api/patients/{$this->patientId}")
        ->assertJsonPath('data.currentTriage', null)
        ->assertJsonPath('data.pastTriages.total', 0);
});

it('records each access to the record in the audit log', function () {
    $this->actingAs($this->doctor)->getJson("/api/patients/{$this->patientId}")->assertOk();

    expect(DB::table('audit_entries')->where('action', 'patient.record_viewed')->get(['user_id', 'patient_id'])->all())
        ->toEqual([(object) ['user_id' => $this->doctor->id, 'patient_id' => $this->patientId]]);
});

it('reveals the NAM on request and records it', function () {
    $this->actingAs($this->doctor)
        ->postJson("/api/patients/{$this->patientId}/nam/reveal")
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson(['data' => ['nam' => 'TREJ85061512']]);

    expect(DB::table('audit_entries')->where('action', 'patient.nam_revealed')->pluck('patient_id')->all())
        ->toBe([$this->patientId]);
});

it('answers 404 without any technical detail for an unknown patient', function (string $method, string $suffix) {
    $count = DB::table('audit_entries')->count();

    $this->actingAs($this->doctor)
        ->json($method, "/api/patients/00000000-0000-4000-8000-000000000000{$suffix}")
        ->assertNotFound()
        ->assertExactJson(['message' => 'Patient introuvable.']);

    expect(DB::table('audit_entries')->count())->toBe($count);
})->with([
    'record' => ['GET', ''],
    'NAM' => ['POST', '/nam/reveal'],
]);

it('answers 404 for an identifier that is not a uuid', function () {
    $this->actingAs($this->doctor)
        ->getJson('/api/patients/pas-un-identifiant')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Patient introuvable.']);
});

it('lets only doctors see the record and reveal the NAM', function (Role $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->getJson("/api/patients/{$this->patientId}")->assertForbidden();
    $this->postJson("/api/patients/{$this->patientId}/nam/reveal")->assertForbidden();
})->with([Role::Nurse, Role::Admin]);

it('asks a visitor to log in', function (string $method, string $suffix) {
    auth()->guard('web')->logout();

    $this->json($method, "/api/patients/{$this->patientId}{$suffix}")->assertUnauthorized();
})->with([
    'record' => ['GET', ''],
    'NAM' => ['POST', '/nam/reveal'],
]);
