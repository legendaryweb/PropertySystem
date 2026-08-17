<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProfileGrantController;
use App\Http\Controllers\Api\V1\TaxEntityController;
use App\Http\Controllers\Api\V1\TaxEntityRelationshipController;
use App\Http\Controllers\Api\V1\TaxProfileController;
use App\Http\Controllers\Api\V1\TaxYearController;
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
        Route::get('tax-entities/{tax_entity}/relationships', [TaxEntityRelationshipController::class, 'index']);

        Route::apiResource('tax-years', TaxYearController::class)->only(['index', 'show']);

        Route::apiResource('tax-profiles', TaxProfileController::class)->only(['index', 'show']);
        Route::get('tax-profiles/{tax_profile}/grants', [ProfileGrantController::class, 'index']);
    });

    // Mutation — requires `tax:write` for machine tokens.
    Route::middleware('abilities:tax:write')->group(function () {
        Route::apiResource('tax-entities', TaxEntityController::class)->only(['store', 'update', 'destroy']);
        Route::post('tax-entities/{tax_entity}/relationships', [TaxEntityRelationshipController::class, 'store']);
        Route::delete('tax-entities/{tax_entity}/relationships/{relationship}', [TaxEntityRelationshipController::class, 'destroy']);

        Route::apiResource('tax-profiles', TaxProfileController::class)->only(['store', 'update', 'destroy']);
        Route::post('tax-profiles/{tax_profile}/grants', [ProfileGrantController::class, 'store']);
        Route::delete('tax-profiles/{tax_profile}/grants/{user}', [ProfileGrantController::class, 'destroy']);
    });
});
