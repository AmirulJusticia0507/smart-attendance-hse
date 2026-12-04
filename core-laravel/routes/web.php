<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\FaceEnrollmentController;
use App\Http\Controllers\Admin\SafetyViolationController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'redirect'])->name('home');
Route::get('/login', [AuthController::class, 'create'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'store'])->middleware('guest')->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::middleware('can:manage-hr-resources')->prefix('admin')->name('admin.')->group(function (): void {
            Route::get('/employees', [EmployeeController::class, 'index'])
                ->name('employees.index');

            Route::get('/employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'create'])
                ->name('employees.face.create');

            Route::post('/employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'store'])
                ->name('employees.face.store');

        });

        Route::middleware('can:view-hse-dashboard')->prefix('hse')->name('hse.')->group(function (): void {
            Route::get('/safety-violations', [SafetyViolationController::class, 'index'])
                ->name('safety-violations.index');

            Route::get('/safety-violations/data', [SafetyViolationController::class, 'data'])
                ->name('safety-violations.data');
        });

        Route::middleware('can:manage-hr-resources')->prefix('admin')->name('admin.')->group(function (): void {
            Route::get('/safety-violations', [SafetyViolationController::class, 'index'])
                ->name('safety-violations.index');

            Route::get('/safety-violations/data', [SafetyViolationController::class, 'data'])
                ->name('safety-violations.data');
        });
    });
