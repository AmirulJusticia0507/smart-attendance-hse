<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\FaceEnrollmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/employees', [EmployeeController::class, 'index'])
            ->name('employees.index');

        Route::get('/employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'create'])
            ->name('employees.face.create');

        Route::post('/employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'store'])
            ->name('employees.face.store');
    });
