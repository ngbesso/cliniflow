<?php

use App\Features\Audit\Domain\AuditAction;
use App\Features\Patient\Application\Exceptions\PatientNotFound;
use App\Features\Patient\Application\RevealNam\RevealNam;
use App\Features\Patient\Application\ViewPatientRecord\CurrentTriage;
use App\Features\Patient\Application\ViewPatientRecord\LabResult;
use App\Features\Patient\Application\ViewPatientRecord\PastTriage;
use App\Features\Patient\Application\ViewPatientRecord\ViewPatientRecord;
use App\Features\Patient\Domain\Nam;
use App\Features\Patient\Domain\Patient;
use App\Features\Patient\Domain\PatientId;
use App\Features\Shared\Application\ClinicCalendar;
use Tests\Doubles\Audit\InMemoryAuditLog;
use Tests\Doubles\FixedClock;
use Tests\Doubles\Patient\InMemoryPatientLabResults;
use Tests\Doubles\Patient\InMemoryPatientRepository;
use Tests\Doubles\Patient\InMemoryPatientTriages;

const RECORD_PATIENT_ID = '11111111-1111-4111-8111-111111111111';

function recordPatients(): InMemoryPatientRepository
{
    $patients = new InMemoryPatientRepository;
    $patients->add(Patient::reconstitute(
        PatientId::fromString(RECORD_PATIENT_ID),
        'Tremblay',
        'Julie',
        new DateTimeImmutable('1985-12-14'),
        Nam::fromString('TREJ85621412'),
    ));

    return $patients;
}

function recordCurrentTriage(): CurrentTriage
{
    return new CurrentTriage(
        id: 'current',
        status: 'taken_in_charge',
        priority: 3,
        priorityLabel: 'Urgent',
        reasons: ['Douleur 6/10'],
        vitals: ['spo2' => 98, 'heartRate' => 80, 'respiratoryRate' => 16, 'systolicBloodPressure' => 120, 'temperature' => 37.0, 'pain' => 6, 'consciousness' => 'alert'],
        symptoms: [],
        recordedAt: new DateTimeImmutable('2026-12-13 14:00:00'),
        nurseName: 'Sophie Infirmière',
        validatedAt: new DateTimeImmutable('2026-12-13 14:05:00'),
        takenInChargeAt: new DateTimeImmutable('2026-12-13 14:30:00'),
        doctorName: 'Marc Médecin',
    );
}

/**
 * @return list<PastTriage>
 */
function recordPastTriages(int $count): array
{
    return array_map(fn (int $i) => new PastTriage(
        "past{$i}",
        new DateTimeImmutable("2026-11-30 -{$i} days"),
        4,
        'Moins urgent',
        'Sophie Infirmière',
    ), $count === 0 ? [] : range(1, $count));
}

function viewRecord(
    InMemoryPatientTriages $triages,
    InMemoryAuditLog $audit = new InMemoryAuditLog,
    InMemoryPatientLabResults $labResults = new InMemoryPatientLabResults,
): ViewPatientRecord {
    // 13 décembre, 22 h à Montréal : déjà le 14 décembre en UTC.
    $clock = new FixedClock(new DateTimeImmutable('2026-12-14 03:00:00 UTC'));

    return new ViewPatientRecord(
        recordPatients(),
        $triages,
        $labResults,
        $audit,
        new ClinicCalendar($clock, new DateTimeZone('America/Toronto')),
    );
}

it('gives the identity with a masked NAM and the age at the clinic', function () {
    $record = viewRecord(new InMemoryPatientTriages)(RECORD_PATIENT_ID);

    expect($record->lastName)->toBe('Tremblay')
        ->and($record->firstName)->toBe('Julie')
        ->and($record->birthDate)->toBe('1985-12-14')
        // Anniversaire le 14 : pas encore atteint le 13 au soir à la clinique.
        ->and($record->age)->toBe(40)
        ->and($record->maskedNam)->toBe('•••• •••• 1412')
        ->and($record->maskedNam)->not->toContain('TREJ');
});

it('shows the current triage and the most recent past ones', function () {
    $triages = new InMemoryPatientTriages(recordCurrentTriage(), recordPastTriages(7));

    $record = viewRecord($triages)(RECORD_PATIENT_ID);

    expect($record->currentTriage?->id)->toBe('current')
        ->and(array_column($record->pastTriages->triages, 'id'))->toBe(['past1', 'past2', 'past3', 'past4', 'past5'])
        ->and($record->pastTriages->total)->toBe(7)
        ->and($triages->beforeCalls)->toBe([['current', ViewPatientRecord::RECENT_PAST_TRIAGES]]);
});

it('has neither current nor past triage for a patient never triaged', function () {
    $record = viewRecord(new InMemoryPatientTriages)(RECORD_PATIENT_ID);

    expect($record->currentTriage)->toBeNull()
        ->and($record->pastTriages->triages)->toBe([])
        ->and($record->pastTriages->total)->toBe(0);
});

it('shows the most recent lab results and counts all of them', function () {
    $results = array_map(fn (int $i) => new LabResult(
        "r{$i}", new DateTimeImmutable("2026-12-13 -{$i} hours"), '2823-3', 'Potassium', 4.2, 'mmol/L', 3.5, 5.0,
    ), range(1, 25));

    $record = viewRecord(new InMemoryPatientTriages, labResults: new InMemoryPatientLabResults($results))(RECORD_PATIENT_ID);

    expect($record->labResults->results)->toHaveCount(ViewPatientRecord::RECENT_LAB_RESULTS)
        ->and($record->labResults->results[0]->id)->toBe('r1')
        ->and($record->labResults->total)->toBe(25);
});

it('records the access in the audit log', function () {
    $audit = new InMemoryAuditLog;

    viewRecord(new InMemoryPatientTriages, $audit)(RECORD_PATIENT_ID);

    expect($audit->entries)->toBe([[AuditAction::PatientRecordViewed, RECORD_PATIENT_ID]]);
});

it('refuses an unknown patient without recording anything', function () {
    $audit = new InMemoryAuditLog;

    expect(fn () => viewRecord(new InMemoryPatientTriages, $audit)('00000000-0000-4000-8000-000000000000'))
        ->toThrow(PatientNotFound::class, 'Patient introuvable.')
        ->and($audit->entries)->toBe([]);
});

it('reveals the NAM and records it separately', function () {
    $audit = new InMemoryAuditLog;

    $nam = (new RevealNam(recordPatients(), $audit))(RECORD_PATIENT_ID);

    expect($nam)->toBe('TREJ85621412')
        ->and($audit->entries)->toBe([[AuditAction::PatientNamRevealed, RECORD_PATIENT_ID]]);
});

it('refuses to reveal the NAM of an unknown patient', function () {
    $audit = new InMemoryAuditLog;

    expect(fn () => (new RevealNam(recordPatients(), $audit))('00000000-0000-4000-8000-000000000000'))
        ->toThrow(PatientNotFound::class)
        ->and($audit->entries)->toBe([]);
});
