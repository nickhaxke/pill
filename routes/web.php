<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientPimifoController;
use App\Http\Controllers\ClinicalController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\InventoryAndKitchenController;
use App\Http\Controllers\MaintenanceAndExpenseController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ParentReportController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\ReportHubController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::post('/context/locale', [ContextController::class, 'switchLocale'])->name('context.locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::post('/context/centre', [ContextController::class, 'switchCentre'])->name('context.centre');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');

    // Reception & OPD Queue
    Route::get('/reception', [ReceptionController::class, 'index'])->name('reception.index');
    Route::post('/reception/inquiries', [ReceptionController::class, 'storeInquiry'])->name('reception.inquiries.store');
    Route::post('/reception/inquiries/{inquiry}/close', [ReceptionController::class, 'closeInquiry'])->name('reception.inquiries.close');
    Route::post('/reception/walk-in', [ReceptionController::class, 'storeWalkIn'])->name('reception.walk-in');
    Route::post('/reception/consultations/{consultation}/status', [ReceptionController::class, 'updateConsultationStatus'])->name('reception.consultation.status');

    // Admissions & Bed Lifecycle
    Route::get('/admissions/create', [AdmissionController::class, 'create'])->name('admissions.create');
    Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store');
    Route::post('/admissions/{admission}/transfer', [AdmissionController::class, 'transfer'])->name('admissions.transfer');
    Route::post('/admissions/{admission}/discharge', [AdmissionController::class, 'discharge'])->name('admissions.discharge');

    // Unified Client Master File ("Faili Moja" — 8-Tab Hospital EMR)
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/lookup', [ClientController::class, 'lookup'])->name('clients.lookup');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::post('/clients/{client}/guardians', [ClientController::class, 'storeGuardian'])->name('clients.guardians.store');
    Route::post('/guardians/{guardian}/toggle-reports', [ClientController::class, 'toggleGuardianReports'])->name('guardians.toggle-reports');
    Route::post('/admissions/{admission}/belongings', [ClientController::class, 'storeBelonging'])->name('belongings.store');
    Route::post('/belongings/{belonging}/status', [ClientController::class, 'updateBelongingStatus'])->name('belongings.status');

    // PIMIFO Screening, Comprehensive Assessment, ITP & Multi-Role Sign-Offs
    Route::post('/clients/{client}/pimifo/assessment', [ClientPimifoController::class, 'saveAssessment'])->name('clients.pimifo.assessment.save');
    Route::post('/clients/{client}/pimifo/scores', [ClientPimifoController::class, 'storeScore'])->name('clients.pimifo.scores.store');
    Route::post('/clients/{client}/pimifo/itp', [ClientPimifoController::class, 'saveTreatmentPlan'])->name('clients.pimifo.itp.save');
    Route::post('/clients/{client}/pimifo/approve', [ClientPimifoController::class, 'signApproval'])->name('clients.pimifo.approve');

    // Daily Operations & Accountability
    Route::get('/operations/roll-call', [OperationsController::class, 'rollCall'])->name('operations.roll-call');
    Route::post('/operations/roll-call', [OperationsController::class, 'storeRollCall'])->name('operations.roll-call.store');
    Route::get('/operations/sessions', [OperationsController::class, 'sessions'])->name('operations.sessions');
    Route::post('/operations/sessions', [OperationsController::class, 'storeSession'])->name('operations.sessions.store');
    Route::get('/operations/incidents', [OperationsController::class, 'incidents'])->name('operations.incidents');
    Route::post('/operations/incidents', [OperationsController::class, 'storeIncident'])->name('operations.incidents.store');
    Route::post('/operations/incidents/{incident}/review', [OperationsController::class, 'reviewIncident'])->name('operations.incidents.review');
    Route::get('/operations/visitors', [OperationsController::class, 'visitors'])->name('operations.visitors');
    Route::post('/operations/visitors', [OperationsController::class, 'storeVisitorPass'])->name('operations.visitors.store');
    Route::post('/operations/visitors/{visitPass}/complete', [OperationsController::class, 'completeVisitorPass'])->name('operations.visitors.complete');
    Route::get('/operations/handover', [OperationsController::class, 'handover'])->name('operations.handover');
    Route::post('/operations/handover', [OperationsController::class, 'storeHandover'])->name('operations.handover.store');

    // Clinical & Psychosocial Suite
    Route::get('/clinical/doctor', [ClinicalController::class, 'doctor'])->name('clinical.doctor');
    Route::post('/clinical/doctor/opd/{consultation}/review', [ClinicalController::class, 'reviewOpd'])->name('clinical.doctor.opd.review');
    Route::post('/clinical/doctor/consultations', [ClinicalController::class, 'storeConsultation'])->name('clinical.doctor.consultations.store');
    Route::post('/clinical/doctor/labs', [ClinicalController::class, 'storeLabRecord'])->name('clinical.doctor.labs.store');
    Route::post('/clinical/doctor/prescriptions', [ClinicalController::class, 'storePrescription'])->name('clinical.doctor.prescriptions.store');
    Route::post('/clinical/doctor/prescriptions/{prescription}/discontinue', [ClinicalController::class, 'discontinuePrescription'])->name('clinical.doctor.prescriptions.discontinue');

    Route::get('/clinical/nurse', [ClinicalController::class, 'nurse'])->name('clinical.nurse');
    Route::post('/clinical/nurse/mar', [ClinicalController::class, 'storeMar'])->name('clinical.nurse.mar.store');
    Route::post('/clinical/nurse/vitals', [ClinicalController::class, 'storeVitals'])->name('clinical.nurse.vitals.store');

    Route::get('/clinical/psychologist', [ClinicalController::class, 'psychologist'])->name('clinical.psychologist');
    Route::post('/clinical/psychologist/sessions', [ClinicalController::class, 'storeTherapy'])->name('clinical.psychologist.store');

    // Client Billing, Tariffs & Cashier Counter
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/generate-monthly', [BillingController::class, 'generateMonthlyBills'])->name('billing.generate-monthly');
    Route::post('/billing/clients/{client}/charges', [BillingController::class, 'postCharge'])->name('billing.charges.store');
    Route::post('/billing/admissions/{admission}/agreement', [BillingController::class, 'saveAgreement'])->name('billing.agreement.store');
    Route::post('/billing/clients/{client}/payments', [BillingController::class, 'recordPayment'])->name('billing.payments.store');
    Route::post('/billing/clients/{client}/pocket-money', [BillingController::class, 'storePocketTransaction'])->name('billing.pocket.store');
    Route::get('/billing/payments/{payment}/receipt', [BillingController::class, 'receipt'])->name('billing.receipt');
    Route::post('/billing/invoices/{invoice}/adjustments', [BillingController::class, 'requestAdjustment'])->name('billing.adjustments.store');
    Route::post('/billing/adjustments/{adjustment}/decide', [BillingController::class, 'decideAdjustment'])->name('billing.adjustments.decide');
    Route::post('/billing/admissions/{admission}/credit-clearance', [BillingController::class, 'approveCreditClearance'])->name('billing.credit-clearance');
    Route::get('/billing/tariffs', [BillingController::class, 'tariffs'])->name('billing.tariffs');
    Route::post('/billing/tariffs', [BillingController::class, 'storeTariff'])->name('billing.tariffs.store');
    Route::post('/billing/shift/open', [BillingController::class, 'openShift'])->name('billing.shift.open');
    Route::post('/billing/shift/close', [BillingController::class, 'closeShift'])->name('billing.shift.close');
    Route::post('/billing/shift/{shift}/verify', [BillingController::class, 'verifyShift'])->name('billing.shift.verify');

    // Kitchen Meals & 4-Store Stock Control
    Route::get('/kitchen/meals', [InventoryAndKitchenController::class, 'meals'])->name('kitchen.meals');
    Route::post('/kitchen/meals', [InventoryAndKitchenController::class, 'storeMeal'])->name('kitchen.meals.store');
    Route::get('/inventory', [InventoryAndKitchenController::class, 'inventory'])->name('inventory.index');
    Route::post('/inventory/items', [InventoryAndKitchenController::class, 'storeItem'])->name('inventory.items.store');
    Route::post('/inventory/items/{item}/movements', [InventoryAndKitchenController::class, 'recordMovement'])->name('inventory.movements.store');
    Route::post('/inventory/items/{item}/stock-take', [InventoryAndKitchenController::class, 'storeStockTake'])->name('inventory.stock-take.store');
    Route::post('/inventory/stock-takes/{stockTake}/approve', [InventoryAndKitchenController::class, 'approveStockTake'])->name('inventory.stock-take.approve');
    Route::post('/inventory/transfers/dispatch', [InventoryAndKitchenController::class, 'dispatchTransfer'])->name('inventory.transfers.dispatch');
    Route::post('/inventory/transfers/{transfer}/receive', [InventoryAndKitchenController::class, 'receiveTransfer'])->name('inventory.transfers.receive');

    // Facility Maintenance & Expense Requisitions (Marejesho)
    Route::get('/maintenance', [MaintenanceAndExpenseController::class, 'maintenance'])->name('maintenance.index');
    Route::post('/maintenance/assets', [MaintenanceAndExpenseController::class, 'storeAsset'])->name('maintenance.assets.store');
    Route::post('/maintenance/tickets', [MaintenanceAndExpenseController::class, 'storeTicket'])->name('maintenance.tickets.store');
    Route::post('/maintenance/tickets/{ticket}/resolve', [MaintenanceAndExpenseController::class, 'resolveTicket'])->name('maintenance.tickets.resolve');
    Route::get('/requisitions', [MaintenanceAndExpenseController::class, 'requisitions'])->name('requisitions.index');
    Route::post('/requisitions', [MaintenanceAndExpenseController::class, 'storeRequisition'])->name('requisitions.store');
    Route::post('/requisitions/{requisition}/endorse', [MaintenanceAndExpenseController::class, 'endorse'])->name('requisitions.endorse');
    Route::post('/requisitions/{requisition}/decide', [MaintenanceAndExpenseController::class, 'approveAndDisburse'])->name('requisitions.decide');
    Route::post('/requisitions/{requisition}/retire', [MaintenanceAndExpenseController::class, 'submitRetirement'])->name('requisitions.retire');
    Route::post('/requisitions/{requisition}/verify-retirement', [MaintenanceAndExpenseController::class, 'verifyRetirement'])->name('requisitions.verify');

    // Parent Report & Official 20 Reports Hub
    Route::get('/reports', [ReportHubController::class, 'index'])->name('reports.hub');
    Route::get('/reports/parent/{client}', [ParentReportController::class, 'show'])->name('reports.parent');
    Route::post('/reports/parent/{client}/dispatch', [ParentReportController::class, 'dispatch'])->name('reports.parent.dispatch');
    Route::get('/reports/client/{client}/statement', [ReportHubController::class, 'clientStatement'])->name('reports.client.statement');
    Route::get('/reports/admission/{admission}/intake-sheet', [ReportHubController::class, 'clientIntakeSheet'])->name('reports.client.intake');
    Route::get('/reports/admission/{admission}/clearance-cert', [ReportHubController::class, 'clientClearanceCert'])->name('reports.client.clearance');
    Route::get('/reports/{code}/csv', [ReportHubController::class, 'exportCsv'])->name('reports.csv');
    Route::get('/reports/{code}', [ReportHubController::class, 'show'])->name('reports.show');

    // HQ Governance, System Settings & Audit Logs
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/lookups', [SettingsController::class, 'storeLookup'])->name('settings.lookups.store');
    Route::post('/settings/lookups/{lookup}/toggle', [SettingsController::class, 'toggleLookup'])->name('settings.lookups.toggle');
    Route::post('/settings/centres', [SettingsController::class, 'storeCentre'])->name('settings.centres.store');
    Route::post('/settings/centres/{centre}/beds', [SettingsController::class, 'storeBed'])->name('settings.beds.store');
    Route::post('/settings/beds/{bed}/toggle-status', [SettingsController::class, 'toggleBedStatus'])->name('settings.beds.toggle');
    Route::post('/settings/policies', [SettingsController::class, 'updatePolicies'])->name('settings.policies.update');
    Route::get('/admin/users', [GovernanceController::class, 'users'])->name('admin.users');
    Route::post('/admin/users', [GovernanceController::class, 'storeUser'])->name('admin.users.store');
    Route::put('/admin/users/{staffMember}', [GovernanceController::class, 'updateUser'])->name('admin.users.update');
    Route::post('/admin/users/{staffMember}/centres', [GovernanceController::class, 'updateUserCentres'])->name('admin.users.centres');
    Route::get('/admin/audit-logs', [GovernanceController::class, 'auditLogs'])->name('admin.audit');
    Route::get('/admin/audit-logs/export', [GovernanceController::class, 'exportAuditLogs'])->name('admin.audit.export');
});
