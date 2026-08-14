<?php

use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\AiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BodyCorporateController;
use App\Http\Controllers\Api\V1\CalculationController;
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
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
    });

    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    Route::prefix('knowledge')->group(function () {
        Route::get('/facts', [KnowledgeFactController::class, 'index']);
        Route::post('/facts', [KnowledgeFactController::class, 'store']);
        Route::get('/facts/{knowledgeFact}', [KnowledgeFactController::class, 'show']);
        Route::get('/facts/{knowledgeFact}/evidence', [KnowledgeFactController::class, 'evidence']);
    });

    Route::apiResource('evidence', EvidenceController::class);
    Route::apiResource('observations', ObservationController::class);

    Route::prefix('timeline')->group(function () {
        Route::get('/{entityType}/{entityId}', [TimelineController::class, 'index']);
        Route::post('/', [TimelineController::class, 'store']);
    });

    Route::apiResource('properties', PropertyController::class);
    Route::get('properties/{property}/price-history', [PropertyController::class, 'priceHistory']);
    Route::apiResource('complexes', ComplexController::class);
    Route::apiResource('suburbs', SuburbController::class);
    Route::apiResource('municipalities', MunicipalityController::class);
    Route::apiResource('developers', DeveloperController::class);
    Route::apiResource('managing-agents', ManagingAgentController::class);
    Route::apiResource('body-corporates', BodyCorporateController::class);
    Route::apiResource('estate-agents', EstateAgentController::class);
    Route::apiResource('inspections', InspectionController::class);

    Route::get('documents', [DocumentController::class, 'index']);
    Route::get('documents/{document}', [DocumentController::class, 'show']);

    Route::post('ingest', [IngestController::class, 'store']);

    Route::prefix('calculations')->group(function () {
        Route::post('/financial/{property}', [CalculationController::class, 'financial']);
        Route::post('/risk/{property}', [CalculationController::class, 'risk']);
        Route::post('/investment/{property}', [CalculationController::class, 'investment']);
    });

    Route::prefix('deals')->group(function () {
        Route::get('/', [DealController::class, 'index']);
        Route::get('/{deal}', [DealController::class, 'show']);
        Route::patch('/{deal}/dismiss', [DealController::class, 'dismiss']);
        Route::post('/{deal}/rescore', [DealController::class, 'rescore']);
        Route::post('/{deal}/explain', [DealController::class, 'explain']);
    });

    Route::get('search', [SearchController::class, 'index']);

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::patch('/users/{user}', [AdminUserController::class, 'update']);
        Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword']);
    });

    Route::prefix('ai')->group(function () {
        Route::post('/complete', [AiController::class, 'complete']);
    });
});
