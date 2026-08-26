<?php

use App\Http\Controllers\Api\V1\AcquisitionController;
use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BondController;
use App\Http\Controllers\Api\V1\ChangeController;
use App\Http\Controllers\Api\V1\ComplexController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\FinancialPeriodController;
use App\Http\Controllers\Api\V1\LeaseController;
use App\Http\Controllers\Api\V1\MaintenanceController;
use App\Http\Controllers\Api\V1\OtherIncomeController;
use App\Http\Controllers\Api\V1\OwnershipEntityController;
use App\Http\Controllers\Api\V1\PartyController;
use App\Http\Controllers\Api\V1\PortfolioController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\ProposedRecordController;
use App\Http\Controllers\Api\V1\ScenarioController;
use App\Http\Controllers\Api\V1\SettingsController;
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

    Route::middleware('abilities:pmd:read')->group(function () {
        Route::get('ownership-entities', [OwnershipEntityController::class, 'index']);
        Route::get('ownership-entities/{ownership_entity}', [OwnershipEntityController::class, 'show'])->whereUuid('ownership_entity');
        Route::get('ownership-entities/{ownership_entity}/dashboard', [DashboardController::class, 'show'])->whereUuid('ownership_entity');
        Route::get('ownership-entities/{ownership_entity}/portfolio', [PortfolioController::class, 'show'])->whereUuid('ownership_entity');
        Route::get('ownership-entities/{ownership_entity}/capacity', [PortfolioController::class, 'capacity'])->whereUuid('ownership_entity');

        Route::get('properties', [PropertyController::class, 'index']);
        Route::get('properties/{property}', [PropertyController::class, 'show'])->whereUuid('property');
        Route::get('properties/{property}/cash-flow', [PropertyController::class, 'cashFlow'])->whereUuid('property');
        Route::get('properties/{property}/periods', [FinancialPeriodController::class, 'index'])->whereUuid('property');
        Route::get('properties/{property}/year', [FinancialPeriodController::class, 'year'])->whereUuid('property');

        Route::get('expenses', [ExpenseController::class, 'index']);
        Route::get('bonds', [BondController::class, 'index']);
        Route::get('bonds/{bond}', [BondController::class, 'show'])->whereUuid('bond');
        Route::get('bonds/{bond}/schedule', [BondController::class, 'schedule'])->whereUuid('bond');
        Route::get('leases', [LeaseController::class, 'index']);
        Route::get('other-incomes', [OtherIncomeController::class, 'index']);
        Route::get('proposed-records', [ProposedRecordController::class, 'index']);
        Route::get('changes', [ChangeController::class, 'index']);
        Route::get('scenarios', [ScenarioController::class, 'index']);
        Route::get('scenarios/{scenario}/compute', [ScenarioController::class, 'compute'])->whereUuid('scenario');
        Route::get('scenarios/{left}/compare/{right}', [ScenarioController::class, 'compare'])->whereUuid('left')->whereUuid('right');
        Route::get('assumptions', [SettingsController::class, 'indexAssumptions']);
        Route::get('strategy-rules', [SettingsController::class, 'indexStrategyRules']);
        Route::get('complexes', [ComplexController::class, 'index']);
        Route::get('documents', [DocumentController::class, 'index']);
        Route::get('parties', [PartyController::class, 'indexPeople']);
        Route::get('maintenance-events', [MaintenanceController::class, 'index']);
        Route::get('timeline', [TimelineController::class, 'index']);
    });

    Route::middleware('abilities:pmd:write')->group(function () {
        Route::post('ownership-entities', [OwnershipEntityController::class, 'store']);
        Route::patch('ownership-entities/{ownership_entity}', [OwnershipEntityController::class, 'update'])->whereUuid('ownership_entity');
        Route::post('ownership-entities/{ownership_entity}/grants', [OwnershipEntityController::class, 'storeGrant'])->whereUuid('ownership_entity');
        Route::delete('ownership-entities/{ownership_entity}/grants/{user}', [OwnershipEntityController::class, 'destroyGrant'])->whereUuid('ownership_entity');
        Route::post('ownership-entities/{ownership_entity}/transfer', [OwnershipEntityController::class, 'transfer'])->whereUuid('ownership_entity');
        Route::delete('ownership-entities/{ownership_entity}', [OwnershipEntityController::class, 'destroy'])->whereUuid('ownership_entity');

        Route::post('properties', [PropertyController::class, 'store']);
        Route::post('properties/from-pip', [PropertyController::class, 'fromPip']);
        Route::post('purchases/{purchase}/costs', [AcquisitionController::class, 'storeCost'])->whereUuid('purchase');
        Route::post('properties/{property}/valuations', [AcquisitionController::class, 'storeValuation'])->whereUuid('property');

        Route::post('expenses', [ExpenseController::class, 'store']);
        Route::post('expenses/{expense}/confirm', [ExpenseController::class, 'confirm'])->whereUuid('expense');

        Route::post('bonds', [BondController::class, 'store']);
        Route::post('bonds/{bond}/rate-changes', [BondController::class, 'storeRateChange'])->whereUuid('bond');
        Route::post('bonds/{bond}/movements', [BondController::class, 'storeMovement'])->whereUuid('bond');
        Route::post('bonds/{bond}/statements', [BondController::class, 'storeStatement'])->whereUuid('bond');

        Route::post('leases', [LeaseController::class, 'store']);
        Route::post('leases/{lease}/escalations', [LeaseController::class, 'storeEscalation'])->whereUuid('lease');
        Route::post('leases/{lease}/receipts', [LeaseController::class, 'storeReceipt'])->whereUuid('lease');
        Route::post('leases/{lease}/invoices', [LeaseController::class, 'storeInvoice'])->whereUuid('lease');
        Route::post('leases/{lease}/vacancies', [LeaseController::class, 'storeVacancy'])->whereUuid('lease');
        Route::post('leases/{lease}/write-offs', [LeaseController::class, 'storeWriteOff'])->whereUuid('lease');
        Route::post('leases/{lease}/deposit-interest', [LeaseController::class, 'storeDepositInterest'])->whereUuid('lease');

        Route::post('other-incomes', [OtherIncomeController::class, 'store']);

        Route::post('improvements', [SettingsController::class, 'storeImprovement']);
        Route::post('scenarios', [ScenarioController::class, 'store']);
        Route::post('proposed-records/{proposed_record}/confirm', [ProposedRecordController::class, 'confirm'])->whereUuid('proposed_record');
        Route::post('proposed-records/{proposed_record}/reject', [ProposedRecordController::class, 'reject'])->whereUuid('proposed_record');

        Route::post('complexes', [ComplexController::class, 'store']);
        Route::post('complexes/{complex}/body-corporates', [ComplexController::class, 'storeBodyCorporate'])->whereUuid('complex');
        Route::post('complexes/{complex}/agms', [ComplexController::class, 'storeAgm'])->whereUuid('complex');

        Route::post('documents', [DocumentController::class, 'store']);
        Route::post('documents/{document}/evidence', [DocumentController::class, 'storeEvidence'])->whereUuid('document');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->whereUuid('document');

        Route::post('persons', [PartyController::class, 'storePerson']);
        Route::post('organisations', [PartyController::class, 'storeOrganisation']);
        Route::post('maintenance-events', [MaintenanceController::class, 'store']);
    });

    Route::middleware('abilities:pmd:admin')->group(function () {
        Route::post('assumptions', [SettingsController::class, 'storeAssumption']);
        Route::post('assumptions/copy', [SettingsController::class, 'copyAssumptions']);
        Route::post('strategy-rules', [SettingsController::class, 'storeStrategyRule']);
    });

    Route::post('proposed-records', [ProposedRecordController::class, 'store'])
        ->middleware('abilities:pmd:ingest');

    Route::middleware('admin')->group(function () {
        Route::get('admin/users', [AdminUserController::class, 'index']);
        Route::post('admin/users', [AdminUserController::class, 'store']);
        Route::patch('admin/users/{user}', [AdminUserController::class, 'update']);
        Route::post('admin/users/{user}/reset-password', [AdminUserController::class, 'resetPassword']);
    });
});
