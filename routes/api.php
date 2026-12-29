<?php

use App\Http\Controllers\Api\V1\ApprovalsApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\OrgAndAppApiController;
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
