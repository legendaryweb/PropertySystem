<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\TaxEntityController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    // Human session surface (no machine ability) — for the SPA only.
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
    });

    // Read — requires `tax:read` for machine tokens (D §4.2).
    Route::middleware('abilities:tax:read')->group(function () {
        Route::apiResource('tax-entities', TaxEntityController::class)->only(['index', 'show']);
    });

    // Mutation — requires `tax:write` for machine tokens.
    Route::middleware('abilities:tax:write')->group(function () {
        Route::apiResource('tax-entities', TaxEntityController::class)->only(['store', 'update', 'destroy']);
    });
});
