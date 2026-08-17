<?php

use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\AiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BodyCorporateController;
use App\Http\Controllers\Api\V1\CalculationController;
use App\Http\Controllers\Api\V1\ChangeController;
use App\Http\Controllers\Api\V1\ComplexController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DealController;
use App\Http\Controllers\Api\V1\DeveloperController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\EstateAgentController;
use App\Http\Controllers\Api\V1\EvidenceController;
use App\Http\Controllers\Api\V1\IngestController;
use App\Http\Controllers\Api\V1\InspectionController;
use App\Http\Controllers\Api\V1\KnowledgeFactController;
use App\Http\Controllers\Api\V1\ManagingAgentController;
use App\Http\Controllers\Api\V1\MunicipalityController;
use App\Http\Controllers\Api\V1\ObservationController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\SuburbController;
use App\Http\Controllers\Api\V1\TimelineController;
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

    // Read — requires `pip:read` for machine tokens (D §4.2).
    Route::middleware('abilities:pip:read')->group(function () {
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

        // Outbox change feed (D §10.2): machine consumers poll for changes.
        Route::get('/changes', [ChangeController::class, 'index']);

        Route::prefix('knowledge')->group(function () {
            Route::get('/facts', [KnowledgeFactController::class, 'index']);
            Route::get('/facts/{knowledgeFact}', [KnowledgeFactController::class, 'show']);
            Route::get('/facts/{knowledgeFact}/evidence', [KnowledgeFactController::class, 'evidence']);
        });

        Route::apiResource('evidence', EvidenceController::class)->only(['index', 'show']);
        Route::apiResource('observations', ObservationController::class)->only(['index', 'show']);

        Route::get('/timeline/{entityType}/{entityId}', [TimelineController::class, 'index']);

        Route::apiResource('properties', PropertyController::class)->only(['index', 'show']);
        Route::get('properties/{property}/price-history', [PropertyController::class, 'priceHistory']);
        Route::apiResource('complexes', ComplexController::class)->only(['index', 'show']);
        Route::apiResource('suburbs', SuburbController::class)->only(['index', 'show']);
        Route::apiResource('municipalities', MunicipalityController::class)->only(['index', 'show']);
        Route::apiResource('developers', DeveloperController::class)->only(['index', 'show']);
        Route::apiResource('managing-agents', ManagingAgentController::class)->only(['index', 'show']);
        Route::apiResource('body-corporates', BodyCorporateController::class)->only(['index', 'show']);
        Route::apiResource('estate-agents', EstateAgentController::class)->only(['index', 'show']);
        Route::apiResource('inspections', InspectionController::class)->only(['index', 'show']);

        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('documents/{document}', [DocumentController::class, 'show']);

        Route::prefix('deals')->group(function () {
            Route::get('/', [DealController::class, 'index']);
            Route::get('/{deal}', [DealController::class, 'show']);
        });

        Route::get('search', [SearchController::class, 'index']);
    });

    // Evidence-backed ingestion — requires `pip:ingest` (D §4.2 guardrail).
    Route::post('ingest', [IngestController::class, 'store'])->middleware('abilities:pip:ingest');

    // Direct mutation — requires `pip:write` for machine tokens.
    Route::middleware('abilities:pip:write')->group(function () {
        Route::post('/knowledge/facts', [KnowledgeFactController::class, 'store']);

        Route::apiResource('evidence', EvidenceController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('observations', ObservationController::class)->only(['store', 'update', 'destroy']);

        Route::post('/timeline', [TimelineController::class, 'store']);

        Route::apiResource('properties', PropertyController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('complexes', ComplexController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('suburbs', SuburbController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('municipalities', MunicipalityController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('developers', DeveloperController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('managing-agents', ManagingAgentController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('body-corporates', BodyCorporateController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('estate-agents', EstateAgentController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('inspections', InspectionController::class)->only(['store', 'update', 'destroy']);

        Route::prefix('calculations')->group(function () {
            Route::post('/financial/{property}', [CalculationController::class, 'financial']);
            Route::post('/risk/{property}', [CalculationController::class, 'risk']);
            Route::post('/investment/{property}', [CalculationController::class, 'investment']);
        });

        Route::prefix('deals')->group(function () {
            Route::patch('/{deal}/dismiss', [DealController::class, 'dismiss']);
            Route::post('/{deal}/rescore', [DealController::class, 'rescore']);
            Route::post('/{deal}/explain', [DealController::class, 'explain']);
        });

        Route::prefix('ai')->group(function () {
            Route::post('/complete', [AiController::class, 'complete']);
        });
    });

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::patch('/users/{user}', [AdminUserController::class, 'update']);
        Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword']);
    });
});
