<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AftercareController;
use App\Http\Controllers\ApprovalInboxController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientPimifoController;
use App\Http\Controllers\ClinicalController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\InventoryAndKitchenController;
use App\Http\Controllers\MaintenanceAndExpenseController;
use App\Http\Controllers\MobileAppController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\OrgStructureController;
use App\Http\Controllers\ParentReportController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\ReportHubController;
use App\Http\Controllers\SecureFileController;
use App\Http\Controllers\SettingsCenterController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::post('/context/locale', [ContextController::class, 'switchLocale'])->name('context.locale');
Route::get('/branding/logo', [SettingsCenterController::class, 'serveLogo'])->name('branding.logo');
Route::get('/manifest.webmanifest', [MobileAppController::class, 'manifest'])->name('pwa.manifest');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::post('/context/centre', [ContextController::class, 'switchCentre'])->name('context.centre');

    // Authenticated Private File Streaming (PHI & Financial Uploads)
    Route::get('/files/labs/{labRecord}', [SecureFileController::class, 'labRecord'])->name('files.lab');
    Route::get('/files/clients/{client}/photo', [SecureFileController::class, 'clientPhoto'])->name('files.client.photo');
    Route::get('/files/incidents/{incident}/photo', [SecureFileController::class, 'incidentPhoto'])->name('files.incident.photo');
    Route::get('/files/maintenance/{ticket}/{type}', [SecureFileController::class, 'maintenancePhoto'])->whereIn('type', ['before', 'after'])->name('files.maintenance.photo');
    Route::get('/files/requisitions/{requisition}/quote', [SecureFileController::class, 'requisitionQuote'])->name('files.requisition.quote');
    Route::get('/files/retirements/{retirement}/{index}', [SecureFileController::class, 'retirementReceipt'])->whereNumber('index')->name('files.retirement.receipt');
    Route::get('/files/retirements/{retirement}/after-photo', [SecureFileController::class, 'retirementAfterPhoto'])->name('files.retirement.after');
    Route::get('/files/intakes/{intake}/documents/{index}', [SecureFileController::class, 'intakeDocument'])->whereNumber('index')->name('files.intake.document');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');

    // Mobile PWA & Flutter Android App Endpoints (Ping, Alerts Poll, Device Tokens & Offline Sync)
    Route::get('/mobile/ping', [MobileAppController::class, 'ping'])->name('mobile.ping');
    Route::get('/mobile/notifications/poll', [MobileAppController::class, 'pollNotifications'])->name('mobile.notifications.poll');
    Route::post('/mobile/device-tokens', [MobileAppController::class, 'registerDeviceToken'])->name('mobile.device-tokens.store');
    Route::delete('/mobile/device-tokens', [MobileAppController::class, 'unregisterDeviceToken'])->name('mobile.device-tokens.destroy');
    Route::post('/mobile/offline-sync', [MobileAppController::class, 'offlineSync'])->name('mobile.offline-sync');

    // Residential Reception & Intake Management (Screens A, B, C, D + Reports)
    Route::get('/reception', [ReceptionController::class, 'index'])->name('reception.index');
    Route::get('/reception/search-clients', [ReceptionController::class, 'searchClients'])->name('reception.search-clients');
    Route::get('/reception/reports', [ReceptionController::class, 'reports'])->name('reception.reports');
    Route::post('/reception/intakes', [ReceptionController::class, 'storeIntake'])->name('reception.intakes.store');
    Route::get('/reception/intakes/{intake}', [ReceptionController::class, 'showIntake'])->name('reception.intakes.show');
    Route::put('/reception/intakes/{intake}', [ReceptionController::class, 'updateIntake'])->name('reception.intakes.update');
    Route::post('/reception/intakes/{intake}/emergency', [ReceptionController::class, 'triggerEmergency'])->name('reception.intakes.emergency');
    Route::post('/reception/intakes/{intake}/withdraw', [ReceptionController::class, 'withdrawIntake'])->name('reception.intakes.withdraw');
    Route::post('/reception/intakes/{intake}/recommend', [ReceptionController::class, 'recommendIntake'])->name('reception.intakes.recommend');
    Route::post('/reception/intakes/{intake}/decision', [ReceptionController::class, 'decideIntake'])->name('reception.intakes.decision');
    Route::post('/reception/intakes/{intake}/documents', [ReceptionController::class, 'storeDocument'])->name('reception.intakes.documents.store');
    Route::post('/reception/inquiries', [ReceptionController::class, 'storeInquiry'])->name('reception.inquiries.store');
    Route::put('/reception/inquiries/{inquiry}', [ReceptionController::class, 'updateInquiry'])->name('reception.inquiries.update');
    Route::post('/reception/inquiries/{inquiry}/close', [ReceptionController::class, 'closeInquiry'])->name('reception.inquiries.close');
    // Legacy OPD routes retained strictly for historical record compatibility
    Route::post('/reception/walk-in', [ReceptionController::class, 'storeWalkIn'])->name('reception.walk-in');
    Route::post('/reception/consultations/{consultation}/status', [ReceptionController::class, 'updateConsultationStatus'])->name('reception.consultation.status');

    // Admissions & Bed Lifecycle
    Route::get('/admissions/create', [AdmissionController::class, 'create'])->name('admissions.create');
    Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store');
    Route::post('/admissions/{admission}/transfer', [AdmissionController::class, 'transfer'])->name('admissions.transfer');
    Route::post('/admissions/{admission}/discharge', [AdmissionController::class, 'discharge'])->name('admissions.discharge');
    Route::post('/admissions/{admission}/onboard', [AdmissionController::class, 'onboard'])->name('admissions.onboard');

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

    // Daily Operations & Accountability (Hub, Roll Call, Sessions, Incidents, Dorm Sweeps, Visitors, 24/7 Handover)
    Route::get('/operations', [OperationsController::class, 'hub'])->name('operations.hub');
    Route::get('/operations/roll-call', [OperationsController::class, 'rollCall'])->name('operations.roll-call');
    Route::post('/operations/roll-call', [OperationsController::class, 'storeRollCall'])->name('operations.roll-call.store');
    Route::get('/operations/sessions', [OperationsController::class, 'sessions'])->name('operations.sessions');
    Route::post('/operations/sessions', [OperationsController::class, 'storeSession'])->name('operations.sessions.store');
    Route::get('/operations/sessions/{session}', [OperationsController::class, 'showSession'])->name('operations.sessions.show');
    Route::put('/operations/sessions/{session}', [OperationsController::class, 'updateSession'])->name('operations.sessions.update');
    Route::get('/operations/incidents', [OperationsController::class, 'incidents'])->name('operations.incidents');
    Route::post('/operations/incidents', [OperationsController::class, 'storeIncident'])->name('operations.incidents.store');
    Route::post('/operations/incidents/{incident}/review', [OperationsController::class, 'reviewIncident'])->name('operations.incidents.review');
    Route::post('/operations/inspections', [OperationsController::class, 'storeRoomInspection'])->name('operations.inspections.store');
    Route::get('/operations/visitors', [OperationsController::class, 'visitors'])->name('operations.visitors');
    Route::post('/operations/visitors', [OperationsController::class, 'storeVisitorPass'])->name('operations.visitors.store');
    Route::post('/operations/visitors/{visitPass}/complete', [OperationsController::class, 'completeVisitorPass'])->name('operations.visitors.complete');
    Route::post('/operations/visitors/{visitPass}/escalate', [OperationsController::class, 'escalateOverduePass'])->name('operations.visitors.escalate');
    Route::get('/operations/visitors/{visitPass}/print', [OperationsController::class, 'printVisitorPass'])->name('operations.visitors.print');
    Route::get('/operations/handover', [OperationsController::class, 'handover'])->name('operations.handover');
    Route::post('/operations/handover', [OperationsController::class, 'storeHandover'])->name('operations.handover.store');
    Route::post('/operations/handover/{handover}/acknowledge', [OperationsController::class, 'acknowledgeHandover'])->name('operations.handover.acknowledge');

    // Clinical & Psychosocial Suite
    Route::get('/clinical/doctor', [ClinicalController::class, 'doctor'])->name('clinical.doctor');
    Route::post('/clinical/intakes/{intake}/assess', [ClinicalController::class, 'assessIntake'])->name('clinical.intakes.assess');
    Route::post('/clinical/intakes/{intake}/doctor-clearance', [ClinicalController::class, 'doctorClearIntake'])->name('clinical.intakes.doctor-clearance');
    Route::post('/clinical/doctor/opd/{consultation}/review', [ClinicalController::class, 'reviewOpd'])->name('clinical.doctor.opd.review');
    Route::post('/clinical/doctor/consultations', [ClinicalController::class, 'storeConsultation'])->name('clinical.doctor.consultations.store');
    Route::post('/clinical/doctor/labs', [ClinicalController::class, 'storeLabRecord'])->name('clinical.doctor.labs.store');
    Route::post('/clinical/doctor/labs/{labRecord}/review', [ClinicalController::class, 'reviewLabRecord'])->name('clinical.doctor.labs.review');
    Route::post('/clinical/doctor/vitals/{vital}/acknowledge', [ClinicalController::class, 'acknowledgeVital'])->name('clinical.doctor.vitals.acknowledge');
    Route::post('/clinical/doctor/prescriptions', [ClinicalController::class, 'storePrescription'])->name('clinical.doctor.prescriptions.store');
    Route::post('/clinical/doctor/prescriptions/{prescription}/discontinue', [ClinicalController::class, 'discontinuePrescription'])->name('clinical.doctor.prescriptions.discontinue');
    Route::post('/clinical/doctor/referrals', [ClinicalController::class, 'storeReferral'])->name('clinical.doctor.referrals.store');
    Route::post('/clinical/doctor/referrals/{referral}/status', [ClinicalController::class, 'updateReferralStatus'])->name('clinical.doctor.referrals.status');
    Route::post('/clinical/doctor/admissions/{admission}/medical-closure', [ClinicalController::class, 'storeMedicalClosure'])->name('clinical.doctor.medical-closure.store');
    Route::post('/clinical/doctor/break-glass/{client}/activate', [ClinicalController::class, 'activateBreakGlass'])->name('clinical.doctor.break-glass.activate');
    Route::post('/clinical/doctor/break-glass/{grant}/revoke', [ClinicalController::class, 'revokeBreakGlass'])->name('clinical.doctor.break-glass.revoke');

    Route::get('/clinical/nurse', [ClinicalController::class, 'nurse'])->name('clinical.nurse');
    Route::post('/clinical/nurse/mar', [ClinicalController::class, 'storeMar'])->name('clinical.nurse.mar.store');
    Route::post('/clinical/nurse/vitals', [ClinicalController::class, 'storeVitals'])->name('clinical.nurse.vitals.store');

    Route::get('/clinical/psychologist', [ClinicalController::class, 'psychologist'])->name('clinical.psychologist');
    Route::post('/clinical/psychologist/sessions', [ClinicalController::class, 'storeTherapy'])->name('clinical.psychologist.store');

    // Complete Cashier Management System (Screens A–G + Caution Deposits + Reports)
    Route::get('/cashier', [CashierController::class, 'dashboard'])->name('cashier.dashboard');
    Route::get('/cashier/shifts', [CashierController::class, 'shiftsIndex'])->name('cashier.shifts.index');
    Route::post('/cashier/shifts/open', [CashierController::class, 'openShift'])->name('cashier.shifts.open');
    Route::get('/cashier/shifts/{shift}', [CashierController::class, 'showShift'])->name('cashier.shifts.show');
    Route::post('/cashier/shifts/{shift}/close', [CashierController::class, 'closeShift'])->name('cashier.shifts.close');
    Route::post('/cashier/shifts/{shift}/verify', [CashierController::class, 'verifyShift'])->name('cashier.shifts.verify');
    Route::get('/cashier/payments/create', [CashierController::class, 'createPayment'])->name('cashier.payments.create');
    Route::post('/cashier/payments', [CashierController::class, 'storePayment'])->name('cashier.payments.store');
    Route::post('/cashier/clients/{client}/charges', [CashierController::class, 'storeCharge'])->name('cashier.charges.store');
    Route::get('/cashier/invoices/{invoice}', [CashierController::class, 'showInvoice'])->name('cashier.invoices.show');
    Route::get('/cashier/invoices/{invoice}/pdf', [CashierController::class, 'downloadInvoicePdf'])->name('cashier.invoices.pdf');
    Route::get('/cashier/payments', [CashierController::class, 'paymentsIndex'])->name('cashier.payments.index');
    Route::get('/cashier/receipts', [CashierController::class, 'receiptsIndex'])->name('cashier.receipts.index');
    Route::get('/cashier/receipts/{payment}', [CashierController::class, 'showReceipt'])->name('cashier.receipts.show');
    Route::get('/cashier/receipts/{payment}/pdf', [CashierController::class, 'downloadReceiptPdf'])->name('cashier.receipts.pdf');
    Route::post('/cashier/receipts/{payment}/reprint', [CashierController::class, 'reprintReceipt'])->name('cashier.receipts.reprint');
    Route::get('/cashier/refunds', [CashierController::class, 'refundsIndex'])->name('cashier.refunds.index');
    Route::post('/cashier/refunds', [CashierController::class, 'storeRefund'])->name('cashier.refunds.store');
    Route::post('/cashier/refunds/{refund}/decide', [CashierController::class, 'decideRefund'])->name('cashier.refunds.decide');
    Route::post('/cashier/refunds/{refund}/execute', [CashierController::class, 'executeRefund'])->name('cashier.refunds.execute');
    Route::get('/cashier/deposits', [CashierController::class, 'depositsIndex'])->name('cashier.deposits.index');
    Route::post('/cashier/deposits/{deposit}/receive', [CashierController::class, 'receiveDeposit'])->name('cashier.deposits.receive');
    Route::post('/cashier/deposits/{deposit}/request', [CashierController::class, 'requestDepositAction'])->name('cashier.deposits.request');
    Route::post('/cashier/deposits/{deposit}/decide', [CashierController::class, 'decideDepositAction'])->name('cashier.deposits.decide');
    Route::post('/cashier/deposits/{deposit}/execute', [CashierController::class, 'executeDepositRefund'])->name('cashier.deposits.execute');
    Route::post('/cashier/intakes/{intake}/setup-billing', [CashierController::class, 'setupIntakeBilling'])->name('cashier.intakes.setup-billing');
    Route::post('/cashier/intakes/{intake}/clearance-exception', [CashierController::class, 'applyClearanceException'])->name('cashier.intakes.clearance-exception');
    Route::post('/cashier/invoices/{invoice}/adjustments', [CashierController::class, 'requestAdjustment'])->name('cashier.adjustments.store');
    Route::get('/cashier/reports', [CashierController::class, 'reports'])->name('cashier.reports');
    Route::get('/cashier/reports/csv', [CashierController::class, 'exportReportsCsv'])->name('cashier.reports.csv');

    // Unified Authorization-Controlled Approval Inbox
    Route::get('/approvals', [ApprovalInboxController::class, 'index'])->name('approvals.index');
    Route::post('/approvals/intakes/{intake}/emergency-bypass', [ReceptionController::class, 'authorizeEmergencyBypass'])->name('approvals.intakes.emergency-bypass');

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
    Route::put('/billing/tariffs/{tariff}', [BillingController::class, 'updateTariff'])->name('billing.tariffs.update');
    Route::post('/billing/shift/open', [BillingController::class, 'openShift'])->name('billing.shift.open');
    Route::post('/billing/shift/close', [BillingController::class, 'closeShift'])->name('billing.shift.close');
    Route::post('/billing/shift/{shift}/verify', [BillingController::class, 'verifyShift'])->name('billing.shift.verify');

    // Kitchen Meals & 4-Store Stock Control
    Route::get('/kitchen/meals', [InventoryAndKitchenController::class, 'meals'])->name('kitchen.meals');
    Route::post('/kitchen/meals', [InventoryAndKitchenController::class, 'storeMeal'])->name('kitchen.meals.store');
    Route::post('/kitchen/meals/usage', [InventoryAndKitchenController::class, 'storeUsage'])->name('kitchen.usage.store');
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
    Route::get('/requisitions/{requisition}/pdf', [MaintenanceAndExpenseController::class, 'downloadVoucherPdf'])->name('requisitions.pdf');
    Route::post('/requisitions', [MaintenanceAndExpenseController::class, 'storeRequisition'])->name('requisitions.store');
    Route::post('/requisitions/{requisition}/endorse', [MaintenanceAndExpenseController::class, 'endorse'])->name('requisitions.endorse');
    Route::post('/requisitions/{requisition}/decide', [MaintenanceAndExpenseController::class, 'approveAndDisburse'])->name('requisitions.decide');
    Route::post('/requisitions/{requisition}/retire', [MaintenanceAndExpenseController::class, 'submitRetirement'])->name('requisitions.retire');
    Route::post('/requisitions/{requisition}/verify-retirement', [MaintenanceAndExpenseController::class, 'verifyRetirement'])->name('requisitions.verify');
    Route::post('/requisitions/{requisition}/receive-stock', [MaintenanceAndExpenseController::class, 'receiveIntoStock'])->name('requisitions.receive-stock');

    // Parent Report & Official 20 Reports Hub
    Route::get('/reports', [ReportHubController::class, 'index'])->name('reports.hub');
    Route::get('/reports/parent/{client}', [ParentReportController::class, 'show'])->name('reports.parent');
    Route::post('/reports/parent/{client}/dispatch', [ParentReportController::class, 'dispatch'])->name('reports.parent.dispatch');
    Route::get('/reports/client/{client}/statement', [ReportHubController::class, 'clientStatement'])->name('reports.client.statement');
    Route::get('/reports/admission/{admission}/intake-sheet', [ReportHubController::class, 'clientIntakeSheet'])->name('reports.client.intake');
    Route::get('/reports/admission/{admission}/clearance-cert', [ReportHubController::class, 'clientClearanceCert'])->name('reports.client.clearance');
    Route::get('/reports/{code}/csv', [ReportHubController::class, 'exportCsv'])->name('reports.csv');
    Route::get('/reports/{code}', [ReportHubController::class, 'show'])->name('reports.show');

    // Aftercare & Relapse Prevention Follow-Up
    Route::get('/aftercare', [AftercareController::class, 'index'])->name('aftercare.index');
    Route::get('/aftercare/pdf', [AftercareController::class, 'exportPdf'])->name('aftercare.pdf');
    Route::post('/aftercare/followups', [AftercareController::class, 'store'])->name('aftercare.store');
    Route::post('/aftercare/followups/{followup}/complete', [AftercareController::class, 'complete'])->name('aftercare.complete');
    Route::post('/aftercare/followups/{followup}/missed', [AftercareController::class, 'markMissed'])->name('aftercare.missed');
    Route::post('/aftercare/clients/{client}/refer-readmission', [AftercareController::class, 'referReadmission'])->name('aftercare.refer-readmission');

    // Human Resources (Employees, Attendance, Leave & Payroll)
    Route::get('/hr', [HrController::class, 'index'])->name('hr.index');
    Route::post('/hr/attendance', [HrController::class, 'storeAttendance'])->name('hr.attendance.store');
    Route::post('/hr/leave', [HrController::class, 'storeLeave'])->name('hr.leave.store');
    Route::post('/hr/leave/{leaveRequest}/decide', [HrController::class, 'decideLeave'])->name('hr.leave.decide');
    Route::post('/hr/payroll/generate', [HrController::class, 'generatePayroll'])->name('hr.payroll.generate');
    Route::post('/hr/payroll/{payrollRun}/approve', [HrController::class, 'approvePayroll'])->name('hr.payroll.approve');
    Route::get('/hr/payroll/pdf', [HrController::class, 'exportPayrollPdf'])->name('hr.payroll.pdf');
    // Live Organization Structure (Organogram & Reporting Lines)
    Route::get('/organization/structure', [OrgStructureController::class, 'index'])->name('organization.structure');
    Route::post('/organization/structure/{staffMember}/reporting', [OrgStructureController::class, 'updateReporting'])->name('organization.structure.reporting');

    // Enterprise Settings Center
    Route::get('/settings/center', [SettingsCenterController::class, 'index'])->name('settings.center');
    Route::post('/settings/center/company-profile/logo', [SettingsCenterController::class, 'updateCompanyLogo'])->name('settings.center.company-profile.logo');
    Route::post('/settings/center/departments', [SettingsCenterController::class, 'storeDepartment'])->name('settings.center.departments.store');
    Route::put('/settings/center/departments/{department}', [SettingsCenterController::class, 'updateDepartment'])->name('settings.center.departments.update');
    Route::post('/settings/center/departments/{department}/toggle', [SettingsCenterController::class, 'toggleDepartment'])->name('settings.center.departments.toggle');
    Route::post('/settings/center/positions', [SettingsCenterController::class, 'storePosition'])->name('settings.center.positions.store');
    Route::put('/settings/center/positions/{position}', [SettingsCenterController::class, 'updatePosition'])->name('settings.center.positions.update');
    Route::post('/settings/center/positions/{position}/toggle', [SettingsCenterController::class, 'togglePosition'])->name('settings.center.positions.toggle');
    Route::post('/settings/center/roles', [SettingsCenterController::class, 'storeRole'])->name('settings.center.roles.store');
    Route::post('/settings/center/roles/{role}/permissions', [SettingsCenterController::class, 'syncRolePermissions'])->name('settings.center.roles.permissions');
    Route::post('/settings/center/roles/{role}/toggle', [SettingsCenterController::class, 'toggleRole'])->name('settings.center.roles.toggle');
    Route::post('/settings/center/users/{staffMember}/assign', [SettingsCenterController::class, 'assignUserRolesAndOrg'])->name('settings.center.users.assign');
    Route::post('/settings/center/sessions/{sessionId}/terminate', [SettingsCenterController::class, 'terminateSession'])->name('settings.center.sessions.terminate');
    Route::post('/settings/center/system/clear-cache', [SettingsCenterController::class, 'clearSystemCache'])->name('settings.center.system.clear-cache');
    Route::get('/settings/center/{category}', [SettingsCenterController::class, 'show'])->name('settings.center.show');
    Route::post('/settings/center/{category}', [SettingsCenterController::class, 'update'])->name('settings.center.update');

    // HQ Governance, System Settings & Audit Logs
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/lookups', [SettingsController::class, 'storeLookup'])->name('settings.lookups.store');
    Route::post('/settings/lookups/{lookup}/toggle', [SettingsController::class, 'toggleLookup'])->name('settings.lookups.toggle');
    Route::post('/settings/centres', [SettingsController::class, 'storeCentre'])->name('settings.centres.store');
    Route::post('/settings/centres/{centre}/beds', [SettingsController::class, 'storeBed'])->name('settings.beds.store');
    Route::post('/settings/beds/{bed}/toggle-status', [SettingsController::class, 'toggleBedStatus'])->name('settings.beds.toggle');
    Route::post('/settings/policies', [SettingsController::class, 'updatePolicies'])->name('settings.policies.update');
    Route::get('/settings/password-generator', [SettingsController::class, 'generatePassword'])->name('settings.passwordGenerator');
    Route::get('/admin/users', [GovernanceController::class, 'users'])->name('admin.users');
    Route::post('/admin/users', [GovernanceController::class, 'storeUser'])->name('admin.users.store');
    Route::put('/admin/users/{staffMember}', [GovernanceController::class, 'updateUser'])->name('admin.users.update');
    Route::post('/admin/users/{staffMember}/centres', [GovernanceController::class, 'updateUserCentres'])->name('admin.users.centres');
    Route::get('/admin/audit-logs', [GovernanceController::class, 'auditLogs'])->name('admin.audit');
    Route::get('/admin/audit-logs/export', [GovernanceController::class, 'exportAuditLogs'])->name('admin.audit.export');
});
