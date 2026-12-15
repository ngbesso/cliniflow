<?php

use App\Enums\Role;
use App\Features\Lab\Application\Ports\EmrGateway;
use App\Features\Lab\Domain\LabResult;
use App\Features\Lab\Domain\ReferenceRange;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Tests\Doubles\Lab\InMemoryEmrGateway;

function labPatient(string $lastName, string $nam): string
{
    return test()->actingAs(User::factory()->create(['role' => Role::Nurse]))
        ->withHeader('Origin', 'http://localhost:5173')
        ->postJson('/api/patients', [
            'lastName' => $lastName,
            'firstName' => 'Julie',
            'birthDate' => '1985-06-15',
            'nam' => $nam,
        ])->json('data.id');
}

function emrResult(string $externalId, string $nam, float $value = 5.8, ?float $low = 3.5, ?float $high = 5.0): LabResult
{
    return LabResult::fromEmr(
        $externalId, $nam, '2823-3', 'Potassium', $value, 'mmol/L',
        ReferenceRange::between($low, $high), new DateTimeImmutable('2026-12-13T09:20:00-05:00'),
    );
}

beforeEach(function () {
    Date::setTestNow('2026-12-15 12:00:00');
    $this->emr = new InMemoryEmrGateway;
    $this->app->instance(EmrGateway::class, $this->emr);
    $this->julie = labPatient('Tremblay', 'TREJ85061512');
});

it('stores the results in the record of the patient with the same NAM', function () {
    $this->emr->add(emrResult('lab-0001', 'trej 8506 1512'), new DateTimeImmutable('2026-12-13 14:35'));

    $this->artisan('lab:import')
        ->expectsOutput('1 résultat(s) lu(s) : 1 ajouté(s), 0 corrigé(s), 0 déjà à jour.')
        ->assertSuccessful();

    $row = DB::table('lab_results')->first();
    expect($row->external_id)->toBe('lab-0001')
        ->and($row->patient_id)->toBe($this->julie)
        ->and($row->code)->toBe('2823-3')
        ->and((float) $row->value)->toBe(5.8)
        ->and((float) $row->reference_low)->toBe(3.5)
        ->and((float) $row->reference_high)->toBe(5.0)
        ->and(substr((string) $row->observed_at, 0, 19))->toBe('2026-12-13 14:20:00');
});

it('can be run again and again without any duplicate', function () {
    $this->emr->add(emrResult('lab-0001', 'TREJ85061512'), new DateTimeImmutable('2026-12-13 14:35'));
    $this->emr->add(emrResult('lab-0002', 'TREJ85061512', 0.03, null, null), new DateTimeImmutable('2026-12-13 14:36'));

    $this->artisan('lab:import')->assertSuccessful();
    $this->artisan('lab:import')
        ->expectsOutput('2 résultat(s) lu(s) : 0 ajouté(s), 0 corrigé(s), 2 déjà à jour.')
        ->assertSuccessful();

    expect(DB::table('lab_results')->count())->toBe(2);
});

it('updates a result corrected by the laboratory instead of adding another one', function () {
    $this->emr->add(emrResult('lab-0001', 'TREJ85061512', 5.8), new DateTimeImmutable('2026-12-13 14:35'));
    $this->artisan('lab:import')->assertSuccessful();
    Date::setTestNow('2026-12-15 13:00:00');

    $corrected = new InMemoryEmrGateway;
    $corrected->add(emrResult('lab-0001', 'TREJ85061512', 4.9), new DateTimeImmutable('2026-12-13 16:00'));
    $this->app->instance(EmrGateway::class, $corrected);

    $this->artisan('lab:import')
        ->expectsOutput('1 résultat(s) lu(s) : 0 ajouté(s), 1 corrigé(s), 0 déjà à jour.')
        ->assertSuccessful();

    $row = DB::table('lab_results')->sole();
    expect((float) $row->value)->toBe(4.9)
        ->and((string) $row->updated_at)->toStartWith('2026-12-15 13:00:00');
});

it('sets aside the results of an unknown NAM and imports the others', function () {
    $this->emr->add(emrResult('lab-0010', 'XXXX00000000'), new DateTimeImmutable('2026-12-13 14:35'));
    $this->emr->add(emrResult('lab-0011', 'pas un NAM'), new DateTimeImmutable('2026-12-13 14:36'));
    $this->emr->add(emrResult('lab-0001', 'TREJ85061512'), new DateTimeImmutable('2026-12-13 14:37'));

    $this->artisan('lab:import')
        ->expectsOutput('3 résultat(s) lu(s) : 1 ajouté(s), 0 corrigé(s), 0 déjà à jour.')
        ->expectsOutput('2 résultat(s) sans dossier correspondant, mis de côté à rapprocher : lab-0010, lab-0011.')
        ->assertSuccessful();

    expect(DB::table('lab_results')->pluck('external_id')->all())->toBe(['lab-0001'])
        ->and(DB::table('pending_lab_results')->orderBy('external_id')->pluck('external_id')->all())->toBe(['lab-0010', 'lab-0011']);
});

it('keeps the NAM of a set-aside result encrypted', function () {
    $this->emr->add(emrResult('lab-0010', 'XXXX00000000'), new DateTimeImmutable('2026-12-13 14:35'));

    $this->artisan('lab:import')->assertSuccessful();

    $stored = DB::table('pending_lab_results')->value('nam_encrypted');
    expect($stored)->not->toContain('XXXX00000000')
        ->and(decrypt($stored, false))->toBe('XXXX00000000');
});

it('sets a result aside only once, however often it is imported', function () {
    $this->emr->add(emrResult('lab-0010', 'XXXX00000000'), new DateTimeImmutable('2026-12-13 14:35'));

    $this->artisan('lab:import')->assertSuccessful();
    Date::setTestNow('2026-12-15 13:00:00');
    $this->artisan('lab:import')->assertSuccessful();

    $row = DB::table('pending_lab_results')->sole();
    expect((string) $row->created_at)->toStartWith('2026-12-15 12:00:00');
});

it('attaches a set-aside result once its patient is registered', function () {
    $this->emr->add(emrResult('lab-0008', 'GAGL72031408'), new DateTimeImmutable('2026-12-13 14:35'));
    $this->artisan('lab:import')->assertSuccessful();

    $louise = labPatient('Gagnon', 'GAGL72031408');

    $this->artisan('lab:import', ['--since' => '2026-12-14T00:00:00Z'])
        ->expectsOutput('0 résultat(s) lu(s) : 0 ajouté(s), 0 corrigé(s), 0 déjà à jour.')
        ->expectsOutput('1 résultat(s) mis de côté rattaché(s) à leur dossier.')
        ->assertSuccessful();

    expect(DB::table('lab_results')->pluck('patient_id', 'external_id')->all())->toBe(['lab-0008' => $louise])
        ->and(DB::table('pending_lab_results')->count())->toBe(0);
});

it('never attaches a result to another patient', function () {
    $marc = labPatient('Roy', 'ROYM90010101');
    $this->emr->add(emrResult('lab-0001', 'TREJ85061512'), new DateTimeImmutable('2026-12-13 14:35'));
    $this->emr->add(emrResult('lab-0005', 'ROYM90010101'), new DateTimeImmutable('2026-12-13 14:36'));

    $this->artisan('lab:import')->assertSuccessful();

    expect(DB::table('lab_results')->orderBy('external_id')->pluck('patient_id', 'external_id')->all())
        ->toBe(['lab-0001' => $this->julie, 'lab-0005' => $marc]);
});

it('imports nothing and says so when the EMR is unavailable', function () {
    $this->emr->breakDown();

    $this->artisan('lab:import')
        ->expectsOutput('DME indisponible : panne simulée. Aucun résultat importé.')
        ->assertFailed();

    expect(DB::table('lab_results')->count())->toBe(0);
});

it('refuses an unreadable date', function () {
    $this->artisan('lab:import', ['--since' => 'hier'])->assertExitCode(2);

    expect($this->emr->calls)->toBe([]);
});
