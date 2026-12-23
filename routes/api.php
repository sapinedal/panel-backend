<?php

use App\Http\Controllers\Api\AuditSessionController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas Públicas (con limitación de tasa / Rate Limiting)
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::post('/sessions/heartbeat', [AuditSessionController::class, 'storeOrUpdate'])
    ->middleware('throttle:60,1');

/*
|--------------------------------------------------------------------------
| Rutas Protegidas del Panel de Administración (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::prefix('admin')->group(function () {
        Route::get('/sessions', [AuditSessionController::class, 'index']);
        Route::get('/sessions/stats', [AuditSessionController::class, 'stats']);
        Route::patch('/sessions/{id}/status', [AuditSessionController::class, 'updateStatus'])
            ->whereNumber('id');
    });
});
