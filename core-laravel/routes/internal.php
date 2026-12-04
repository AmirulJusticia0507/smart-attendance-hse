<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Internal\SafetyViolationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Internal API (service-to-service)
|--------------------------------------------------------------------------
|
| Rute di sini didaftarkan tanpa middleware `web`, sehingga tidak terkena
| verifikasi CSRF. Akses dibatasi oleh header `X-Internal-Token` melalui
| middleware `internal.token`.
|
*/

Route::post('/safety-violations', [SafetyViolationController::class, 'store'])
    ->name('api.internal.safety-violations.store');
