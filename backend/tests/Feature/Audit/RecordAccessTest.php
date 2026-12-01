<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

const AUDIT_VITALS = [
    'spo2' => 98,
    'heartRate' => 80,
    'respiratoryRate' => 16,
    'systolicBloodPressure' => 120,
    'temperature' => 37.0,
    'pain' => 6,
    'consciousness' => 'alert',
    'symptoms' => [],
];

const AUDIT_PATIENT = [
    'lastName' => 'Tremblay',
    'firstName' => 'Julie',
    'birthDate' => '1985-12-01',
    'nam' => 'TREJ85120112',
];

/**
 * @return list<string> actions du journal, dans l'ordre
 */
function auditedActions(): array
{
    return DB::table('audit_entries')->orderBy('id')->pluck('action')->all();
}

/**
 * Vraie panne : la base refuse toute nouvelle entrée du journal.
 */
function breakAudit(): void
{
    DB::unprepared("CREATE TRIGGER audit_down BEFORE INSERT ON audit_entries BEGIN SELECT RAISE(ABORT, 'audit en panne'); END");
}

beforeEach(function () {
    $this->withHeader('Origin', 'http://localhost:5173')
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
    Date::setTestNow('2026-11-30 10:45:00');
    $this->nurse = User::factory()->create(['role' => Role::Nurse]);
    $this->doctor = User::factory()->doctor()->create();

    $this->actingAs($this->nurse);
    $this->patientId = $this->postJson('/api/patients', AUDIT_PATIENT)->assertCreated()->json('data.id');
    $this->recordTriage = fn () => $this->postJson("/api/patients/{$this->patientId}/triages", AUDIT_VITALS);
});

it('records who, what, which patient, when and from which IP address', function () {
    $entry = (array) DB::table('audit_entries')->sole();
    unset($entry['id']);

    expect($entry)->toBe([
        'user_id' => $this->nurse->id,
        'action' => 'patient.registered',
        'patient_id' => $this->patientId,
        'ip_address' => '203.0.113.7',
        'occurred_at' => '2026-11-30 10:45:00',
    ]);
});

it('has no column that could hold medical data', function () {
    expect(Schema::getColumnListing('audit_entries'))
        ->toBe(['id', 'user_id', 'action', 'patient_id', 'ip_address', 'occurred_at']);
});

it('records every action on a record with its author', function () {
    $triageId = ($this->recordTriage)()->assertCreated()->json('data.id');
    $this->putJson("/api/triages/{$triageId}", AUDIT_VITALS)->assertOk();
    $this->postJson("/api/triages/{$triageId}/validate")->assertOk();
    $this->actingAs($this->doctor);
    $this->postJson("/api/triages/{$triageId}/take-charge")->assertOk();
    $this->getJson("/api/patients/{$this->patientId}/triages")->assertOk();
    $this->getJson('/api/patients?q=tremblay')->assertOk();

    expect(DB::table('audit_entries')->orderBy('id')->get(['action', 'user_id'])->map(fn ($e) => [$e->action, $e->user_id])->all())
        ->toBe([
            ['patient.registered', $this->nurse->id],
            ['triage.recorded', $this->nurse->id],
            ['triage.revised', $this->nurse->id],
            ['triage.validated', $this->nurse->id],
            ['patient.taken_in_charge', $this->doctor->id],
            ['triage.history_viewed', $this->doctor->id],
            ['patient.identity_viewed', $this->doctor->id],
        ])
        ->and(DB::table('audit_entries')->distinct()->pluck('patient_id')->all())->toBe([$this->patientId]);
});

it('records the access when a conflict shows existing data', function () {
    $this->postJson('/api/patients', AUDIT_PATIENT)->assertConflict();
    ($this->recordTriage)()->assertCreated();
    ($this->recordTriage)()->assertConflict();

    expect(auditedActions())->toBe([
        'patient.registered',
        'patient.identity_viewed',
        'triage.recorded',
        'triage.viewed',
    ]);
});

it('records nothing when the action is refused and shows nothing', function () {
    $triageId = ($this->recordTriage)()->json('data.id');
    $before = auditedActions();

    $this->postJson("/api/patients/{$this->patientId}/triages", ['spo2' => 120] + AUDIT_VITALS)->assertUnprocessable();
    $this->getJson("/api/patients/{$this->patientId}/triages")->assertForbidden();
    $this->getJson('/api/patients?q=inconnu')->assertOk();
    $this->actingAs($this->doctor)->postJson("/api/triages/{$triageId}/take-charge")->assertUnprocessable();

    expect(auditedActions())->toBe($before);
});

it('ignores an IP address forged by the client', function () {
    $this->withHeader('X-Forwarded-For', '198.51.100.99');

    ($this->recordTriage)()->assertCreated();

    expect(DB::table('audit_entries')->distinct()->pluck('ip_address')->all())->toBe(['203.0.113.7']);
});

it('refuses to change or delete an entry, even directly in the database', function (Closure $tamper) {
    $before = DB::table('audit_entries')->get()->all();

    expect($tamper)->toThrow(QueryException::class, 'append only')
        ->and(DB::table('audit_entries')->get()->all())->toEqual($before);
})->with([
    'update' => [fn () => DB::table('audit_entries')->update(['action' => 'autre'])],
    'delete' => [fn () => DB::table('audit_entries')->delete()],
]);

it('refuses to delete a patient or an author still in the log', function (string $table) {
    expect(fn () => DB::table($table)->delete())->toThrow(QueryException::class, 'FOREIGN KEY')
        ->and(auditedActions())->toBe(['patient.registered']);
})->with(['patients', 'users']);

it('refuses to roll back the migration once the log has entries', function () {
    $migration = require database_path('migrations/2026_11_30_220000_create_audit_entries_table.php');

    expect(fn () => $migration->down())->toThrow(RuntimeException::class)
        ->and(Schema::hasTable('audit_entries'))->toBeTrue();
});

it('cancels a registration when the audit fails', function () {
    breakAudit();

    $this->postJson('/api/patients', ['nam' => 'ROYM85120112'] + AUDIT_PATIENT)->assertServerError();

    expect(DB::table('patients')->count())->toBe(1);
});

it('cancels a new triage when the audit fails', function () {
    breakAudit();

    ($this->recordTriage)()->assertServerError();

    expect(DB::table('triages')->count())->toBe(0);
});

it('cancels any change to a triage when the audit fails', function (bool $validated, string $method, string $path, array $body) {
    $triageId = ($this->recordTriage)()->json('data.id');
    if ($validated) {
        $this->postJson("/api/triages/{$triageId}/validate")->assertOk();
        $this->actingAs($this->doctor);
    }
    $before = DB::table('triages')->first();
    breakAudit();
    Date::setTestNow('2026-11-30 11:00:00');

    $this->json($method, "/api/triages/{$triageId}{$path}", $body)->assertServerError();

    expect(DB::table('triages')->first())->toEqual($before)
        ->and(DB::table('triage_measurements')->count())->toBe(0);
})->with([
    'correction' => [false, 'PUT', '', ['pain' => 9] + AUDIT_VITALS],
    'validation' => [false, 'POST', '/validate', []],
    'taking in charge' => [true, 'POST', '/take-charge', []],
]);

it('shows no data when the audit fails', function (Closure $read) {
    ($this->recordTriage)()->assertCreated();
    config(['app.debug' => false]);
    breakAudit();

    $read->call($this)->assertServerError()->assertExactJson(['message' => 'Server Error']);
})->with([
    'search by name' => [fn () => $this->getJson('/api/patients?q=tremblay')],
    'search by NAM' => [fn () => $this->getJson('/api/patients?q=TREJ85120112')],
    'duplicate patient' => [fn () => $this->postJson('/api/patients', AUDIT_PATIENT)],
    'triage already open' => [fn () => ($this->recordTriage)()],
    'triage history' => [fn () => $this->actingAs($this->doctor)->getJson("/api/patients/{$this->patientId}/triages")],
]);
