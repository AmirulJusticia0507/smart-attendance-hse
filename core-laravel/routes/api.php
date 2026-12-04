<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\FaceEnrollmentController;
use App\Http\Controllers\Api\WorkSiteController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'store'])
    ->middleware('throttle:login')
    ->name('api.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('api.logout');

    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->middleware('abilities:attendance:create')
        ->middleware('throttle:attendance')
        ->name('api.attendance.store');

    Route::post('/employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'store'])
        ->middleware(['can:enroll-face,employee', 'throttle:face-enrollment'])
        ->name('api.employees.face-enrollment.store');

    Route::middleware(['abilities:*', 'can:manage-hr-resources'])->group(function (): void {
        Route::get('/work-sites', [WorkSiteController::class, 'index'])->name('api.work-sites.index');
        Route::post('/work-sites', [WorkSiteController::class, 'store'])->name('api.work-sites.store');
        Route::patch('/work-sites/{workSite}', [WorkSiteController::class, 'update'])
            ->name('api.work-sites.update');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('api.employees.store');
    });
});
