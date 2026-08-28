<?php

use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\IngestController;
use App\Http\Controllers\Api\V1\ProfileGrantController;
use App\Http\Controllers\Api\V1\RuleProposalController;
use App\Http\Controllers\Api\V1\ScenarioController;
use App\Http\Controllers\Api\V1\TaxDocumentController;
use App\Http\Controllers\Api\V1\TaxEntityController;
use App\Http\Controllers\Api\V1\TaxEntityRelationshipController;
use App\Http\Controllers\Api\V1\TaxHealthController;
use App\Http\Controllers\Api\V1\TaxLineItemController;
use App\Http\Controllers\Api\V1\TaxLoanController;
use App\Http\Controllers\Api\V1\TaxProfileController;
use App\Http\Controllers\Api\V1\TaxYearController;
use App\Http\Controllers\Api\V1\YearEndEstimateController;
use App\Http\Controllers\Api\V1\YearEndPackController;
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
        Route::apiResource('tax-entities', TaxEntityController::class)->only(['index', 'show'])->whereUuid('tax_entity');
        Route::get('tax-entities/{tax_entity}/relationships', [TaxEntityRelationshipController::class, 'index'])->whereUuid('tax_entity');

        Route::apiResource('tax-years', TaxYearController::class)->only(['index', 'show'])->whereUuid('tax_year');

        Route::apiResource('tax-profiles', TaxProfileController::class)->only(['index', 'show'])->whereUuid('tax_profile');
        Route::get('tax-profiles/{tax_profile}/grants', [ProfileGrantController::class, 'index'])->whereUuid('tax_profile');
        Route::get('tax-profiles/{tax_profile}/tax-health', [TaxHealthController::class, 'show'])->whereUuid('tax_profile');
        Route::get('tax-profiles/{tax_profile}/estimate', [YearEndEstimateController::class, 'show'])->whereUuid('tax_profile');
        Route::get('tax-profiles/{tax_profile}/year-end-pack', [YearEndPackController::class, 'show'])->whereUuid('tax_profile');

        Route::apiResource('tax-loans', TaxLoanController::class)->only(['index', 'show'])->whereUuid('tax_loan');
        Route::get('tax-loans/{tax_loan}/forecast', [TaxLoanController::class, 'forecast'])->whereUuid('tax_loan');

        Route::get('tax-line-codes', [TaxLineItemController::class, 'catalogue']);
        Route::apiResource('tax-documents', TaxDocumentController::class)->only(['index', 'show'])->whereUuid('tax_document');
        Route::get('tax-documents/{tax_document}/original', [TaxDocumentController::class, 'original'])->whereUuid('tax_document');
        Route::apiResource('tax-line-items', TaxLineItemController::class)->only(['index', 'show'])->whereUuid('tax_line_item');

        Route::post('calculations/scenario', [ScenarioController::class, 'store']);
    });

    // Mutation — requires `tax:write` for machine tokens.
    Route::middleware('abilities:tax:write')->group(function () {
        Route::apiResource('tax-entities', TaxEntityController::class)->only(['store', 'update', 'destroy'])->whereUuid('tax_entity');
        Route::post('tax-entities/{tax_entity}/relationships', [TaxEntityRelationshipController::class, 'store'])->whereUuid('tax_entity');
        Route::delete('tax-entities/{tax_entity}/relationships/{relationship}', [TaxEntityRelationshipController::class, 'destroy'])->whereUuid(['tax_entity', 'relationship']);

        Route::apiResource('tax-profiles', TaxProfileController::class)->only(['store', 'update', 'destroy'])->whereUuid('tax_profile');
        Route::post('tax-profiles/{tax_profile}/grants', [ProfileGrantController::class, 'store'])->whereUuid('tax_profile');
        Route::delete('tax-profiles/{tax_profile}/grants/{user}', [ProfileGrantController::class, 'destroy'])->whereUuid('tax_profile');

        Route::apiResource('tax-loans', TaxLoanController::class)->only(['store', 'update', 'destroy'])->whereUuid('tax_loan');
        Route::post('tax-loans/{tax_loan}/movements', [TaxLoanController::class, 'storeMovement'])->whereUuid('tax_loan');

        Route::apiResource('tax-documents', TaxDocumentController::class)->only(['store', 'update', 'destroy'])->whereUuid('tax_document');
        Route::post('tax-documents/{tax_document}/extract', [TaxDocumentController::class, 'extract'])->whereUuid('tax_document');
        Route::post('tax-documents/{tax_document}/confirm', [TaxDocumentController::class, 'confirm'])->whereUuid('tax_document');

        Route::apiResource('tax-line-items', TaxLineItemController::class)->only(['store', 'update', 'destroy'])->whereUuid('tax_line_item');
        Route::post('tax-line-items/{tax_line_item}/confirm', [TaxLineItemController::class, 'confirm'])->whereUuid('tax_line_item');
        Route::post('tax-line-items/{tax_line_item}/reject', [TaxLineItemController::class, 'reject'])->whereUuid('tax_line_item');
    });

    // PMD push — `tax:ingest` only. Humans (session, no bearer) are not ability-scoped.
    Route::post('ingest', [IngestController::class, 'store'])
        ->middleware('abilities:tax:ingest');

    // Rule proposal workflow (K §13). Machines holding `tax:rules:propose`
    // (e.g. Hermes) may submit PENDING_REVIEW proposals; the decision endpoints
    // are human-admin-only — no token ability can write an ACTIVE rule (K §13.4).
    Route::post('rules/proposals', [RuleProposalController::class, 'store'])
        ->middleware('abilities:tax:rules:propose');

    Route::middleware('admin')->group(function () {
        Route::get('rules/proposals', [RuleProposalController::class, 'index']);
        Route::post('rules/proposals/{proposal}/decision', [RuleProposalController::class, 'decide'])
            ->whereUuid('proposal');

        Route::get('admin/users', [AdminUserController::class, 'index']);
        Route::post('admin/users', [AdminUserController::class, 'store']);
        Route::patch('admin/users/{user}', [AdminUserController::class, 'update']);
        Route::post('admin/users/{user}/reset-password', [AdminUserController::class, 'resetPassword']);
    });
});
