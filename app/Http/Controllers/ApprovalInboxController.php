<?php

namespace App\Http\Controllers;

use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\ClientCautionDeposit;
use App\Models\ExpenseRequisition;
use App\Models\PaymentRefund;
use App\Services\CentreScopeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalInboxController extends Controller
{
    public function index(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        $canApproveAdmissions = $user->hasPermission('admissions.approve');
        $canApproveFinance = $user->hasPermission('finance.approve');
        $canApproveRequisitions = $user->hasPermission('finance.requisitions.approve');
        $managerLimit = AppSetting::intVal('manager_requisition_limit_tzs', 300000);

        abort_unless($canApproveAdmissions || $canApproveFinance || $canApproveRequisitions, 403, 'You do not hold admission or financial approval authority.');

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $currency = AppSetting::getVal('default_currency', 'TZS') ?: 'TZS';

        // 1. Final Residential Admission Authorizations (Verified Authority Matrix: admissions.approve)
        $pendingAdmissionDecisions = $canApproveAdmissions
            ? AdmissionIntake::query()
                ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'recommender:id,name', 'doctorClearer:id,name'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereIn('intake_stage', [
                    AdmissionIntake::STAGE_AWAITING_GM_DECISION,
                    AdmissionIntake::STAGE_AWAITING_RECOMMENDATION,
                    AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE,
                ])
                ->whereNull('decided_at')
                ->whereNotNull('doctor_cleared_at')
                ->orderByDesc('emergency_flag')
                ->latest('updated_at')
                ->get()
            : collect();

        // 1B. Doctor-Confirmed Acute Emergencies Eligible for Controlled Emergency Bypass
        $pendingEmergencyBypasses = $canApproveAdmissions
            ? AdmissionIntake::query()
                ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'emergencyDoctorConfirmer:id,name', 'emergencyTriggerer:id,name'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('emergency_flag', true)
                ->whereNotNull('emergency_doctor_confirmed_by')
                ->where('emergency_bypass_approved', false)
                ->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES)
                ->latest('emergency_doctor_confirmed_at')
                ->get()
            : collect();

        // 2. Financial Adjustments / Waivers (finance.approve)
        $pendingAdjustments = $canApproveFinance
            ? BillAdjustment::query()
                ->with(['invoice.centre:id,code,name', 'client:id,client_code,full_name', 'requester:id,name'])
                ->where('status', 'pending')
                ->whereHas('invoice', fn ($q) => $q->whereIn('centre_id', $scopedCentreIds))
                ->latest('id')
                ->get()
            : collect();

        // 3. Payment Refund Requests (finance.approve)
        $pendingRefunds = $canApproveFinance
            ? PaymentRefund::query()
                ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'originalPayment:id,receipt_no,amount', 'requester:id,name'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('status', 'pending')
                ->latest('id')
                ->get()
            : collect();

        // 4. Caution Deposit Refund & Forfeiture Requests (finance.approve)
        $pendingDeposits = $canApproveFinance
            ? ClientCautionDeposit::query()
                ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'requester:id,name'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereIn('status', ['refund_requested', 'forfeiture_requested'])
                ->latest('action_requested_at')
                ->get()
            : collect();

        // 5. Cashier Shifts Pending Independent Verification (finance.approve)
        $pendingShifts = $canApproveFinance
            ? CashierShift::query()
                ->with(['centre:id,code,name', 'cashier:id,name'])
                ->where(fn ($q) => $q->whereIn('centre_id', $scopedCentreIds)->orWhereNull('centre_id'))
                ->where('status', 'closed_pending_verify')
                ->latest('closed_at')
                ->get()
            : collect();

        // 6. Pending Kitchen & Expense Requisitions (finance.requisitions.approve)
        $pendingRequisitions = $canApproveRequisitions
            ? ExpenseRequisition::query()
                ->with(['centre:id,code,name', 'requester:id,name', 'endorser:id,name', 'items'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereIn('status', ['submitted', 'endorsed_centre'])
                ->whereDoesntHave('disbursement')
                ->latest('id')
                ->get()
            : collect();

        return view('approvals.index', compact(
            'currency',
            'canApproveAdmissions',
            'canApproveFinance',
            'canApproveRequisitions',
            'managerLimit',
            'pendingAdmissionDecisions',
            'pendingEmergencyBypasses',
            'pendingAdjustments',
            'pendingRefunds',
            'pendingDeposits',
            'pendingShifts',
            'pendingRequisitions',
        ));
    }
}
