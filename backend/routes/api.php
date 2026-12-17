<?php

use App\Enums\Ability;
use App\Features\Lab\Infrastructure\Http\PendingLabResultsController;
use App\Features\Patient\Infrastructure\Http\PatientRecordController;
use App\Features\Patient\Infrastructure\Http\RegisterPatientController;
use App\Features\Patient\Infrastructure\Http\RevealNamController;
use App\Features\Patient\Infrastructure\Http\SearchPatientsController;
use App\Features\Triage\Infrastructure\Http\DoctorPatientsController;
use App\Features\Triage\Infrastructure\Http\RecordTriageController;
use App\Features\Triage\Infrastructure\Http\ReviseTriageController;
use App\Features\Triage\Infrastructure\Http\TakeChargeController;
use App\Features\Triage\Infrastructure\Http\TriageHistoryController;
use App\Features\Triage\Infrastructure\Http\ValidateTriageController;
use App\Features\Triage\Infrastructure\Http\WaitingQueueController;
use App\Http\Controllers\Accounts\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\SetPasswordController;
use App\Http\Controllers\HealthController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

Route::get('/health', HealthController::class)->withoutMiddleware(EnsureFrontendRequestsAreStateful::class);

Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

Route::post('/password/set', SetPasswordController::class)->middleware('throttle:10,1');

Route::get('/user', fn (Request $request) => new UserResource($request->user()))
    ->middleware('auth:sanctum');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:sanctum');

Route::get('/patients', SearchPatientsController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::SearchPatients);

Route::post('/patients', RegisterPatientController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::RegisterPatient);

Route::get('/patients/{patient}', PatientRecordController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::ViewPatientRecord);

// POST : chaque révélation est une action journalisée, jamais une simple lecture.
Route::post('/patients/{patient}/nam/reveal', RevealNamController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::ViewPatientRecord);

Route::get('/patients/{patient}/triages', TriageHistoryController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::ViewTriageHistory);

Route::post('/patients/{patient}/triages', RecordTriageController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::PerformTriage);

Route::put('/triages/{triage}', ReviseTriageController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::PerformTriage);

Route::post('/triages/{triage}/validate', ValidateTriageController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::PerformTriage);

Route::get('/queue', WaitingQueueController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::ViewQueue);

Route::post('/triages/{triage}/take-charge', TakeChargeController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::TakeChargeOfPatient);

Route::get('/my-patients', DoctorPatientsController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::TakeChargeOfPatient);

Route::get('/lab-results/pending', PendingLabResultsController::class)
    ->middleware('auth:sanctum')
    ->can(Ability::ViewLabResults);

Route::middleware('auth:sanctum')->prefix('accounts')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->can(Ability::ManageAccounts);
    Route::post('/', [AccountController::class, 'store'])->can(Ability::ManageAccounts);
    Route::patch('/{user}/deactivate', [AccountController::class, 'deactivate'])->can(Ability::ManageAccounts);
});
