<?php

use App\Http\Controllers\Api\V1\ApprovalsApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\ClientsApiController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\OperationsApiController;
use App\Http\Controllers\Api\V1\OrgAndAppApiController;
use App\Http\Controllers\Api\V1\ReceptionApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public endpoints (Auth + 1-Click OTA Version Check)
    Route::post('/auth/login', [AuthApiController::class, 'login']);
    Route::get('/app/version', [OrgAndAppApiController::class, 'appVersion']);

    // Protected Sanctum Bearer-token endpoints
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/auth/me', [AuthApiController::class, 'me']);
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);

        Route::get('/dashboard', [DashboardApiController::class, 'index']);

        // Phase 2: Clients, Client 360 & Complete Reception / Residential Intake Flow
        Route::get('/clients', [ClientsApiController::class, 'index']);
        Route::get('/clients/{client}', [ClientsApiController::class, 'show']);
        Route::get('/reception/workspace', [ReceptionApiController::class, 'workspace']);
        Route::get('/reception/clients/search', [ReceptionApiController::class, 'searchClients']);
        Route::get('/reception/intakes/{intake}', [ReceptionApiController::class, 'showIntake']);
        Route::post('/reception/intakes', [ReceptionApiController::class, 'storeIntake']);
        Route::put('/reception/intakes/{intake}', [ReceptionApiController::class, 'updateIntake']);
        Route::post('/reception/intakes/{intake}/emergency', [ReceptionApiController::class, 'triggerEmergency']);
        Route::post('/reception/intakes/{intake}/withdraw', [ReceptionApiController::class, 'withdrawIntake']);
        Route::post('/reception/intakes/{intake}/recommend', [ReceptionApiController::class, 'recommendIntake']);
        Route::post('/reception/intakes/{intake}/decide', [ReceptionApiController::class, 'decideIntake']);
        Route::get('/reception/inquiries', [ClientsApiController::class, 'inquiries']);
        Route::post('/reception/inquiries', [ReceptionApiController::class, 'storeInquiry']);
        Route::post('/reception/inquiries/{inquiry}/close', [ReceptionApiController::class, 'closeInquiry']);

        // Phase 2: Daily Operations (Roll Call, Shift Handover, Kitchen Meals, Incidents)
        Route::get('/operations/roll-call', [OperationsApiController::class, 'rollCallIndex']);
        Route::post('/operations/roll-call', [OperationsApiController::class, 'rollCallStore']);
        Route::get('/operations/handovers', [OperationsApiController::class, 'handoversIndex']);
        Route::post('/operations/handovers', [OperationsApiController::class, 'handoversStore']);
        Route::get('/operations/meals', [OperationsApiController::class, 'mealsIndex']);
        Route::post('/operations/meals', [OperationsApiController::class, 'mealsStore']);
        Route::post('/operations/incidents', [OperationsApiController::class, 'incidentsStore']);

        Route::get('/approvals', [ApprovalsApiController::class, 'index']);
        Route::post('/approvals/{type}/{id}/decide', [ApprovalsApiController::class, 'decide'])
            ->whereIn('type', ['requisition', 'leave', 'refund']);

        Route::get('/organization/structure', [OrgAndAppApiController::class, 'orgStructure']);
        Route::post('/organization/structure/{staffMember}/reporting', [OrgAndAppApiController::class, 'updateReporting']);

        Route::get('/notifications', [OrgAndAppApiController::class, 'notifications']);
        Route::post('/notifications/{notification}/read', [OrgAndAppApiController::class, 'markNotificationRead']);
        Route::post('/device-tokens', [OrgAndAppApiController::class, 'registerDeviceToken']);
    });
});
