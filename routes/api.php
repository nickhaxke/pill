<?php

use App\Http\Controllers\Api\V1\ApprovalsApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\ClientsApiController;
use App\Http\Controllers\Api\V1\ClinicalApiController;
use App\Http\Controllers\Api\V1\DashboardApiController;
use App\Http\Controllers\Api\V1\FinanceApiController;
use App\Http\Controllers\Api\V1\HrApiController;
use App\Http\Controllers\Api\V1\InventoryMaintenanceApiController;
use App\Http\Controllers\Api\V1\OperationsApiController;
use App\Http\Controllers\Api\V1\OrgAndAppApiController;
use App\Http\Controllers\Api\V1\ReceptionApiController;
use App\Http\Controllers\Api\V1\ReportsApiController;
use App\Http\Controllers\Api\V1\SettingsApiController;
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
        Route::get('/admissions/ready', [ReceptionApiController::class, 'readyForBed']);
        Route::post('/admissions/assign-bed', [ReceptionApiController::class, 'assignBed']);

        // Phase 2: Daily Operations (Roll Call, Shift Handover, Kitchen Meals, Incidents)
        Route::get('/operations/roll-call', [OperationsApiController::class, 'rollCallIndex']);
        Route::post('/operations/roll-call', [OperationsApiController::class, 'rollCallStore']);
        Route::get('/operations/handovers', [OperationsApiController::class, 'handoversIndex']);
        Route::post('/operations/handovers', [OperationsApiController::class, 'handoversStore']);
        Route::get('/operations/meals', [OperationsApiController::class, 'mealsIndex']);
        Route::post('/operations/meals', [OperationsApiController::class, 'mealsStore']);
        Route::post('/operations/incidents', [OperationsApiController::class, 'incidentsStore']);
        Route::get('/operations/sessions', [OperationsApiController::class, 'sessionsIndex']);
        Route::post('/operations/sessions', [OperationsApiController::class, 'sessionsStore']);

        // Phase 3: Clinical & Nursing Vitals, MAR, Consultations & Aftercare (Option A PHI Protected)
        Route::get('/clinical/overview', [ClinicalApiController::class, 'overview']);
        Route::post('/clinical/vitals', [ClinicalApiController::class, 'storeVital']);
        Route::post('/clinical/mar', [ClinicalApiController::class, 'storeMar']);
        Route::post('/clinical/consultations', [ClinicalApiController::class, 'storeConsultation']);
        Route::post('/clinical/aftercare', [ClinicalApiController::class, 'storeAftercare']);
        Route::post('/clinical/intakes/{intake}/section-r', [ClinicalApiController::class, 'recordSectionR']);

        // Phase 3: Cashier & Billing
        Route::get('/cashier/overview', [FinanceApiController::class, 'overview']);
        Route::post('/cashier/payments', [FinanceApiController::class, 'storePayment']);
        Route::post('/cashier/intakes/{intake}/setup-billing', [FinanceApiController::class, 'setupIntakeBilling']);

        // Phase 3: 4-Store Inventory, Maintenance Tickets (Photo Upload) & Expense Requisitions
        Route::get('/inventory/overview', [InventoryMaintenanceApiController::class, 'inventoryOverview']);
        Route::post('/inventory/movements', [InventoryMaintenanceApiController::class, 'storeMovement']);
        Route::get('/maintenance/overview', [InventoryMaintenanceApiController::class, 'maintenanceOverview']);
        Route::post('/maintenance/tickets', [InventoryMaintenanceApiController::class, 'storeTicket']);
        Route::post('/maintenance/tickets/{ticket}/resolve', [InventoryMaintenanceApiController::class, 'resolveTicket']);
        Route::post('/requisitions', [InventoryMaintenanceApiController::class, 'storeRequisition']);

        // Phase 4: HR & Payroll, Reports Hub (20), and Settings & Centres Management
        Route::get('/hr/overview', [HrApiController::class, 'overview']);
        Route::post('/hr/attendance/clock', [HrApiController::class, 'clock']);
        Route::post('/hr/leave', [HrApiController::class, 'storeLeave']);

        Route::get('/reports/hub', [ReportsApiController::class, 'hub']);

        Route::get('/settings/overview', [SettingsApiController::class, 'overview']);
        Route::post('/settings/centres', [SettingsApiController::class, 'storeCentre']);
        Route::post('/settings/centres/{centre}/beds', [SettingsApiController::class, 'storeBeds']);
        Route::post('/settings/users', [SettingsApiController::class, 'storeUser']);
        Route::post('/settings/users/{staffUser}/toggle-active', [SettingsApiController::class, 'toggleUserActive']);
        Route::post('/settings/users/{staffUser}/centres', [SettingsApiController::class, 'syncUserCentres']);
        Route::post('/settings/company/logo', [SettingsApiController::class, 'uploadLogo']);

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
