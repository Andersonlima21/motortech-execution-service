<?php

use App\Http\Controllers\ExecucaoController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'index']);

Route::prefix('execution')->group(function () {
    Route::get('/fila', [ExecucaoController::class, 'fila']);
    Route::get('/{osId}', [ExecucaoController::class, 'show']);
    Route::post('/{osId}/diagnostico', [ExecucaoController::class, 'diagnosticar']);
    Route::post('/{osId}/reparo', [ExecucaoController::class, 'reparar']);
    Route::post('/{osId}/finalizar', [ExecucaoController::class, 'finalizar']);
});
