<?php

use App\Http\Controllers\Api\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => config('app.name'),
        'message' => 'SummitGear API. Gunakan endpoint di bawah /api.',
        'health' => url('/api/health'),
    ]);
});

// Same check as /api/health, for tools that expect /health at the root.
Route::get('/health', HealthController::class)->name('health.root');
