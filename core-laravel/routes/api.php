<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->middleware('throttle:attendance')
        ->name('api.attendance.store');
});
