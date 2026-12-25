<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GearController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ReservationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (prefix: /api)
|--------------------------------------------------------------------------
*/

Route::get('/health', HealthController::class)
    ->withoutMiddleware('throttle:api')
    ->name('health');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/gear-options', [GearController::class, 'options'])->name('gears.options');
    Route::put('/gears/{gear}/cleaning', [GearController::class, 'cleaning'])->name('gears.cleaning');
    Route::apiResource('gears', GearController::class);

    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
});
