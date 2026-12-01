<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FieldOpsController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupplyController;
use App\Http\Middleware\VerifyCookieOrigin;
use App\Services\MasterService;
use Illuminate\Support\Facades\Route;

/*
 * /api/v1 — every operation of the API contract (../Jubicare/docs/api/openapi.yaml). The `role:` list on each route IS the
 * RBAC matrix (contract §11, src/contracts/route-table.ts). `role` with no list = any signed-in role.
 * Unknown routes and non-matching params fall through to 404.
 */

$A = 'role:ADMIN';
$C = 'role:COUNSELLOR';
$D = 'role:DOCTOR';
$P = 'role:PHARMACIST';
$ALL = 'role';

Route::pattern('id', '[0-9]{1,18}');
Route::pattern('caseId', '[0-9]{1,18}');
Route::pattern('medicineId', '[0-9]{1,18}');
Route::pattern('entity', implode('|', MasterService::ENTITIES));
Route::pattern('role', 'doctors|counsellors|pharmacists');
Route::pattern('key', DashboardController::CHART_KEYS);

// §1 Auth (public endpoints are captcha/rate-limited inside AuthService + throttle as a backstop)
Route::prefix('auth')->controller(AuthController::class)->group(function () use ($ALL) {
    Route::get('captcha', 'captcha')->middleware('throttle:30,1');
    Route::post('login', 'login')->middleware(['throttle:30,1', VerifyCookieOrigin::class]);
    Route::post('refresh', 'refresh')->middleware(['throttle:60,1', VerifyCookieOrigin::class]);
    Route::post('logout', 'logout')->middleware(['auth:sanctum', $ALL, VerifyCookieOrigin::class]);
    Route::get('me', 'me')->middleware(['auth:sanctum', $ALL]);
    Route::post('terms', 'acceptTerms')->middleware(['auth:sanctum', $ALL]);
});

Route::middleware(['auth:sanctum', 'throttle:600,1'])->group(function () use ($A, $C, $D, $P, $ALL) {
    // §2 Master data (literal paths before /master/{entity})
    Route::controller(MasterController::class)->group(function () use ($A, $ALL) {
        Route::get('master/options/{entity}', 'options')->middleware($ALL);
        Route::get('master/bundle', 'bundle')->middleware($ALL);
        Route::get('master/{entity}', 'index')->middleware($A);
        Route::post('master/{entity}', 'store')->middleware($A);
        Route::patch('master/{entity}/{id}', 'update')->middleware($A);
    });

    // §3 Staff
    Route::controller(StaffController::class)->group(function () use ($A) {
        Route::get('staff/doctors/options', 'doctorOptions')->middleware('role:ADMIN,COUNSELLOR');
        Route::get('staff/{role}', 'index')->middleware($A);
        Route::post('staff/{role}', 'store')->middleware($A);
        Route::get('staff/{role}/{id}', 'show')->middleware($A);
        Route::patch('staff/{role}/{id}', 'update')->middleware($A);
        Route::post('staff/{role}/{id}/reset-password', 'resetPassword')->middleware($A);
        Route::get('staff/{role}/{id}/summary', 'summary')->middleware($A);
        Route::get('staff/{role}/{id}/patients', 'patients')->middleware($A);
    });

    // §4 Families & patients
    Route::controller(PatientController::class)->group(function () use ($A, $C, $ALL) {
        Route::post('families', 'storeFamily')->middleware($C);
        Route::get('families', 'families')->middleware($C);
        Route::get('patients/lookup', 'lookup')->middleware($C);
        Route::get('patients', 'index')->middleware($ALL);
        Route::get('patients/{id}', 'show')->middleware($ALL);
        Route::get('patients/{id}/history', 'history')->middleware('role:ADMIN,DOCTOR');
        Route::get('patients/{id}/opd-card', 'opdCard')->middleware($A);
        Route::get('reports/patients', 'report')->middleware($A);
    });

    // §5 Appointments & cases
    Route::controller(AppointmentController::class)->group(function () use ($C, $D, $ALL) {
        Route::get('appointments/status-summary', 'statusSummary')->middleware($C);
        Route::post('appointments', 'store')->middleware($C);
        Route::get('appointments', 'index')->middleware($C);
        Route::patch('appointments/{id}/assign', 'assign')->middleware($C);
        Route::get('cases/summary', 'caseSummary')->middleware('role:COUNSELLOR,DOCTOR');
        Route::get('cases/pending-by-district', 'pendingByDistrict')->middleware($D);
        Route::get('cases', 'cases')->middleware('role:DOCTOR,COUNSELLOR');
        Route::get('cases/{id}', 'showCase')->middleware($ALL);
        Route::post('cases/{id}/submit', 'submitCase')->middleware($D);
    });

    // §6 Dispensing, stock & medicine requests
    Route::controller(SupplyController::class)->group(function () use ($A, $P) {
        Route::get('dispensing/summary', 'dispensingSummary')->middleware('role:PHARMACIST,COUNSELLOR');
        Route::get('dispensing', 'dispensing')->middleware('role:PHARMACIST,COUNSELLOR');
        Route::post('dispensing/{caseId}/deliver', 'deliver')->middleware($P);
        Route::get('stock', 'stock')->middleware($P);
        Route::put('stock/{medicineId}', 'setStock')->middleware($P);
        Route::get('medicine-requests', 'requests')->middleware('role:ADMIN,PHARMACIST');
        Route::post('medicine-requests', 'storeRequest')->middleware($P);
        Route::get('medicine-requests/{id}', 'showRequest')->middleware('role:ADMIN,PHARMACIST');
        Route::post('medicine-requests/{id}/transition', 'transition')->middleware('role:ADMIN,PHARMACIST');
        Route::post('medicine-requests/{id}/revert', 'revert')->middleware($A);
    });

    // §7 Field operations
    Route::controller(FieldOpsController::class)->group(function () use ($A, $C) {
        Route::get('attendance/today', 'attendanceToday')->middleware($C);
        Route::put('attendance/today', 'upsertAttendance')->middleware($C);
        Route::get('checkins', 'checkIns')->middleware('role:COUNSELLOR,DOCTOR,PHARMACIST');
        Route::post('checkins', 'checkIn')->middleware('role:COUNSELLOR,DOCTOR,PHARMACIST');
        Route::get('activities', 'activities')->middleware('role:ADMIN,COUNSELLOR');
        Route::post('activities', 'storeActivity')->middleware($C);
        Route::get('activities/{id}', 'showActivity')->middleware('role:ADMIN,COUNSELLOR');
        Route::patch('activities/{id}', 'updateActivity')->middleware($C);
        Route::get('device-reports/latest', 'latestDeviceReport')->middleware($C);
        Route::put('device-reports/today', 'upsertDeviceReport')->middleware($C);
        Route::get('device-reports/monthly', 'monthlyDeviceReport')->middleware($C);
        Route::get('pregnant-women', 'pregnant')->middleware($A);
    });

    // §8–9 Dashboard & home
    Route::controller(DashboardController::class)->group(function () use ($A) {
        Route::get('dashboard/summary', 'summary')->middleware($A);
        Route::get('dashboard/charts/{key}', 'chart')->middleware($A);
        Route::get('home/summary', 'home')->middleware('role:COUNSELLOR,DOCTOR,PHARMACIST');
    });

    // §10 Uploads
    Route::post('uploads', [FileController::class, 'store'])->middleware([$ALL, 'throttle:60,1']);
    Route::get('files/{id}', [FileController::class, 'show'])->middleware($ALL);
});
