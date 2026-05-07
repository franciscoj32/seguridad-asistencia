<?php

use App\Http\Controllers\Api\Admin\CompanyController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\ShiftController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\WorkPointController;
use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CoordinatorController;
use App\Http\Controllers\Api\V3\StructureController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');

    Route::prefix('agent')->middleware('role:agent')->group(function (): void {
        Route::get('/dashboard', [AgentController::class, 'dashboard']);
        Route::get('/current-assignment', [AgentController::class, 'currentAssignment']);
        Route::post('/check-in', [AgentController::class, 'checkIn']);
        Route::post('/check-out', [AgentController::class, 'checkOut']);
        Route::get('/attendance-history', [AgentController::class, 'attendanceHistory']);
    });

    Route::prefix('coordinator')->middleware('role:coordinator')->group(function (): void {
        Route::get('/agents', [CoordinatorController::class, 'agents']);
        Route::post('/agents', [CoordinatorController::class, 'storeAgent']);
        Route::post('/assign-agent', [CoordinatorController::class, 'assignAgent']);
        Route::post('/manual-attendance', [CoordinatorController::class, 'manualAttendance']);
        Route::get('/attendance', [CoordinatorController::class, 'attendance']);
    });

    Route::prefix('admin')->middleware('role:admin')->group(function (): void {
        Route::apiResource('companies', CompanyController::class);
        Route::apiResource('work-points', WorkPointController::class);
        Route::apiResource('users', UserController::class);
        Route::apiResource('shifts', ShiftController::class);
        Route::get('reports', [ReportController::class, 'index']);
    });

    Route::prefix('v3')->middleware('role:admin|super_admin|admin_empresa|coordinator|coordinador_zonal|coordinador_campo')->group(function (): void {
        Route::get('/sites', [StructureController::class, 'sites']);
        Route::get('/posts', [StructureController::class, 'posts']);
        Route::get('/posts/{post}', [StructureController::class, 'showPost']);
    });
});
