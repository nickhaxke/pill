<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AftercareFollowup;
use App\Models\AppSetting;
use App\Models\BehaviorIncident;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\ClinicalLabRecord;
use App\Models\ClinicalReferral;
use App\Models\DailyCentreHandover;
use App\Models\DailyMealLog;
use App\Models\DailyRollCall;
use App\Models\ExpenseRequisition;
use App\Models\HrAttendance;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollRun;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\MaintenanceTicket;
use App\Models\MedicalConsultation;
use App\Models\MedicationAdministration;
use App\Models\NursingVital;
use App\Models\Prescription;
use App\Models\ProgramSession;
use App\Models\ResidentVisitPass;
use App\Models\StockTake;
use App\Models\StockTransfer;
use App\Models\TherapySession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function __construct(
        private readonly AuthorizationService $authz,
        private readonly CentreScopeService $scope,
        private readonly AccountabilityService $acc,
    ) {}

    /**
     * Build the complete permission-first, centre-scoped Dashboard view payload.
     * Queries are executed lazily ONLY for components authorized by effective permissions.
     *
     * @return array<string, mixed>
     */
    public function build(User $user): array
    {
        $perms = $this->authz->effectivePermissions($user);
        $has = static fn (string $slug): bool => isset($perms[$slug]);

        $accessibleIds = $user->accessibleCentreIds();
        $activeCentreSession = session('active_centre_id', 'all');
        $isDrilledCentre = is_numeric($activeCentreSession) && in_array((int) $activeCentreSession, $accessibleIds, true);
        $scopedCentreIds = $isDrilledCentre ? [(int) $activeCentreSession] : $accessibleIds;

        $today = today()->toDateString();
        $monthStart = today()->startOfMonth()->toDateString();

        // Institutional identity & currency (single settings lookup)
        $settingsMap = AppSetting::whereIn('key', ['institution_name', 'default_currency'])
            ->pluck('value', 'key');
        $institutionName = (string) ($settingsMap['institution_name'] ?? 'Pillimissanah Foundation (PIMIFO) Sober House');
        if (trim($institutionName) === '') {
            $institutionName = 'Pillimissanah Foundation (PIMIFO) Sober House';
        }
        $currency = (string) ($settingsMap['default_currency'] ?? 'TZS');
        if (trim($currency) === '') {
            $currency = 'TZS';
        }

        // Exact Phase 1.8 Permission Flags
        $canClientsView = $has('clients.view');
        $canReception = $has('reception.manage');
        $canAdmissions = $has('admissions.manage');
        $canOpsWrite = $has('operations.write');
        $canOpsOverride = $has('operations.override');
        $canKitchen = $has('kitchen.manage');
        $canInventory = $has('inventory.manage');
        $canDoctor = $has('clinical.doctor');
        $canNurse = $has('clinical.nurse');
        $canPsych = $has('clinical.psychology') || $has('clinical.counselling');
        $isCounsellorOnly = $has('clinical.counselling') && ! $has('clinical.psychology');
        $canProgramItp = $has('program.itp.view');
        $canAftercareView = $has('aftercare.view');
        $canAftercareManage = $has('aftercare.manage');
        $canBilling = $has('finance.billing');
        $canFinanceApprove = $has('finance.approve');
        $canReqEndorse = $has('finance.requisitions.endorse');
        $canReqApprove = $has('finance.requisitions.approve');
        $canHrView = $has('hr.view');
        $canHrManage = $has('hr.manage');
        $canAudit = $has('settings.security');

        $isPureDoctor = $canDoctor && ! $canReception && ! $canAdmissions && ! $canOpsWrite && ! $canNurse && ! $canPsych;
        $isPureNurse = $canNurse && ! $canReception && ! $canAdmissions && ! $canOpsWrite && ! $canDoctor && ! $canPsych;
        $isPurePsych = $canPsych && ! $canReception && ! $canAdmissions && ! $canOpsOverride && ! $canDoctor && ! $canNurse && ! $canBilling && ! $canInventory;
        $isPureCook = $canKitchen && ! $canOpsWrite && ! $canAdmissions && ! $canBilling && ! $canDoctor && ! $canNurse && ! $canPsych;
        $isPureAccountant = $canBilling && ! $canOpsWrite && ! $canAdmissions && ! $canFinanceApprove && ! $canReqApprove && ! $canKitchen && ! $canHrManage;
        $isPureSpecialist = $isPureDoctor || $isPureNurse || $isPurePsych || $isPureCook || $isPureAccountant;

        // Architecture-dependency helpers (explicitly tracked in Phase 1.8 §1.3)
        $canMaintenance = $this->authz->canAccessMaintenance($user, $perms);
        $canRequisitions = $this->authz->canAccessRequisitions($user, $perms);

        // Phase 1.8 Confirmed 5-Permission Active Residents Aggregate Rule
        $canActiveResidents = $canClientsView || $canAdmissions || $canOpsWrite || $canKitchen || $canInventory;

        // Inventory store category restriction for dedicated Cook/Nurse specialists
        $inventoryCategoryLock = null;
        if ($canInventory && ! $canOpsWrite && ! $canAdmissions && ! $has('settings.inventory')) {
            if ($canKitchen && ! $canNurse && $user->roleEnum() === UserRole::Cook) {
                $inventoryCategoryLock = 'kitchen_food';
            } elseif ($canNurse && ! $canKitchen && $user->roleEnum() === UserRole::Nurse) {
                $inventoryCategoryLock = 'pharmacy_medical';
            }
        }

        // 1. Centres & Occupancy (only if authorized for Active Residents or Matrix)
        $matrixShowOccupancy = $canActiveResidents;
        $matrixShowOps = $canOpsWrite && ! $isPurePsych;
        $matrixShowMeals = $canKitchen;
        $matrixShowMar = $canNurse || $canDoctor;
        $showCentreMatrix = ($matrixShowOps || $matrixShowMeals || $matrixShowMar || ($matrixShowOccupancy && count($scopedCentreIds) > 1))
            && ! $isPureSpecialist;

        $accessibleCentres = empty($accessibleIds)
            ? collect()
            : Centre::query()
                ->whereIn('id', $accessibleIds)
                ->when($canActiveResidents, fn ($q) => $q->withCount([
                    'activeAdmissions',
                    'beds as total_beds_count' => fn ($bq) => $bq->where('is_active', true),
                    'beds as available_beds_count' => fn ($bq) => $bq->where('is_active', true)->where('status', 'available'),
                ]))
                ->orderBy('id')
                ->get();

        $canSwitchCentres = $accessibleCentres->count() > 1;
        $activeCentre = $isDrilledCentre ? $accessibleCentres->firstWhere('id', (int) $activeCentreSession) : null;
        $centres = $isDrilledCentre
            ? $accessibleCentres->where('id', (int) $activeCentreSession)->values()
            : $accessibleCentres;

        $activeResidentsCount = 0;
        $totalBedsCount = 0;
        $availableBedsCount = 0;
        $occupancyPercent = 0;
        $admissionsMtdCount = 0;
        $dischargesMtdCount = 0;

        if ($canActiveResidents && $centres->isNotEmpty()) {
            $activeResidentsCount = (int) $centres->sum('active_admissions_count');
            $totalBedsCount = (int) $centres->sum('total_beds_count');
            $availableBedsCount = (int) $centres->sum('available_beds_count');
            $occupancyPercent = $totalBedsCount > 0 ? (int) round(($activeResidentsCount / $totalBedsCount) * 100) : 0;
        }

        $sixMonthStart = today()->subMonths(5)->startOfMonth();
        $sixMonthStartStr = $sixMonthStart->toDateString();
        $admissionsTrendBuckets = null;

        if ($canClientsView && ! empty($scopedCentreIds)) {
            $admBuckets = [];
            for ($m = 5; $m >= 0; $m--) {
                $dt = today()->subMonths($m)->startOfMonth();
                $admBuckets[$dt->format('Y-m')] = [
                    'label' => $dt->format('M'),
                    'a' => 0,
                    'b' => 0,
                ];
            }

            $admRows = Admission::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->where(fn ($q) => $q->where('admitted_at', '>=', $sixMonthStart)->orWhere('actual_discharge_at', '>=', $sixMonthStart))
                ->get(['admitted_at', 'actual_discharge_at']);

            foreach ($admRows as $ar) {
                if ($ar->admitted_at !== null) {
                    $admDate = $ar->admitted_at->toDateString();
                    if ($admDate >= $monthStart) {
                        $admissionsMtdCount++;
                    }
                    $admYm = $ar->admitted_at->format('Y-m');
                    if (isset($admBuckets[$admYm])) {
                        $admBuckets[$admYm]['a']++;
                    }
                }
                if ($ar->actual_discharge_at !== null) {
                    $disDate = $ar->actual_discharge_at->toDateString();
                    if ($disDate >= $monthStart) {
                        $dischargesMtdCount++;
                    }
                    $disYm = $ar->actual_discharge_at->format('Y-m');
                    if (isset($admBuckets[$disYm])) {
                        $admBuckets[$disYm]['b']++;
                    }
                }
            }
            $admissionsTrendBuckets = array_values($admBuckets);
        }

        // 2. Reception Arrivals Today (reception.manage — counts active residential AdmissionIntakes)
        $opdTodayCount = ($canReception && ! empty($scopedCentreIds))
            ? AdmissionIntake::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereDate('arrival_at', $today)
                ->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES)
                ->count()
            : 0;

        // 3. Financial Panels F1-F4 & F6 (F5 Institutional Overdue Marejesho strictly HIDDEN)
        $finance = [
            'show_billing' => $canBilling,
            'today_collections' => 0.0,
            'mtd_collections' => 0.0,
            'arrears_balance' => 0.0,
            'overdue_invoices_count' => 0,
            'aging' => ['d0_30' => 0.0, 'd31_60' => 0.0, 'd60_plus' => 0.0],
            'sparkline' => [],
            'open_shifts_count' => 0,
            'unverified_shifts_count' => 0,
            'pending_adjustments_count' => 0,
        ];

        $revenueTrendData = null;

        if (($canBilling || $canFinanceApprove) && ! empty($scopedCentreIds)) {
            $monthBuckets = [];
            for ($m = 5; $m >= 0; $m--) {
                $dt = today()->subMonths($m)->startOfMonth();
                $monthBuckets[$dt->format('Y-m')] = [
                    'label' => $dt->format('M'),
                    'collections' => 0.0,
                    'unpaid' => 0.0,
                ];
            }

            // Single grouped query covers today_total, mtd_total, 7-day sparkline, and 6-month trend
            $dailyPay = ClientPayment::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereDate('paid_at', '>=', $sixMonthStartStr)
                ->selectRaw('DATE(paid_at) as pay_day, SUM(amount) as total')
                ->groupBy(DB::raw('DATE(paid_at)'))
                ->pluck('total', 'pay_day');

            foreach ($dailyPay as $dayStr => $tot) {
                $ym = substr((string) $dayStr, 0, 7);
                if (isset($monthBuckets[$ym])) {
                    $monthBuckets[$ym]['collections'] += (float) $tot;
                }
            }

            if ($canBilling) {
                $finance['today_collections'] = (float) ($dailyPay[$today] ?? 0);
                $finance['mtd_collections'] = (float) $dailyPay
                    ->filter(fn ($val, $day) => (string) $day >= $monthStart)
                    ->sum();

                $sparkPoints = [];
                for ($i = 6; $i >= 0; $i--) {
                    $d = today()->subDays($i)->toDateString();
                    $sparkPoints[] = [
                        'date' => $d,
                        'amount' => (float) ($dailyPay[$d] ?? 0),
                    ];
                }
                $finance['sparkline'] = $sparkPoints;
            }

            // Single query computes Arrears + 3-Bucket Aging + 6-Month Unpaid Billed trend
            $d30 = today()->subDays(30)->toDateString();
            $d60 = today()->subDays(60)->toDateString();
            $invRows = ClientInvoice::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereNotIn('status', ['voided', 'waived'])
                ->get(['net_total', 'amount_paid', 'due_date', 'created_at']);

            $totalArrears = 0.0;
            $overdueCnt = 0;
            $b0_30 = 0.0;
            $b31_60 = 0.0;
            $b60_plus = 0.0;

            foreach ($invRows as $ir) {
                $bal = max(0.0, (float) $ir->net_total - (float) $ir->amount_paid);
                if ($bal <= 0) {
                    continue;
                }
                $totalArrears += $bal;
                $dueStr = $ir->due_date?->toDateString();
                if ($dueStr !== null && $dueStr < $today) {
                    $overdueCnt++;
                }
                if ($dueStr === null || $dueStr >= $d30) {
                    $b0_30 += $bal;
                } elseif ($dueStr >= $d60) {
                    $b31_60 += $bal;
                } else {
                    $b60_plus += $bal;
                }
                $ym = $ir->created_at?->format('Y-m');
                if ($ym && isset($monthBuckets[$ym])) {
                    $monthBuckets[$ym]['unpaid'] += $bal;
                }
            }

            if ($canBilling) {
                $finance['arrears_balance'] = $totalArrears;
                $finance['overdue_invoices_count'] = $overdueCnt;
                $finance['aging'] = [
                    'd0_30' => $b0_30,
                    'd31_60' => $b31_60,
                    'd60_plus' => $b60_plus,
                ];
            }

            $revenueTrendData = [
                'labels' => array_column($monthBuckets, 'label'),
                'collections' => array_column($monthBuckets, 'collections'),
                'unpaid' => array_column($monthBuckets, 'unpaid'),
            ];
        }

        // Combined CashierShift status count (open + closed_pending_verify in 1 query)
        if (($canBilling || $canFinanceApprove) && ! empty($scopedCentreIds)) {
            $shiftAgg = CashierShift::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->selectRaw(
                    "SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_cnt,
                     SUM(CASE WHEN status = 'closed_pending_verify' THEN 1 ELSE 0 END) as unverified_cnt"
                )
                ->first();
            if ($canBilling) {
                $finance['open_shifts_count'] = (int) ($shiftAgg->open_cnt ?? 0);
            }
            if ($canFinanceApprove) {
                $finance['unverified_shifts_count'] = (int) ($shiftAgg->unverified_cnt ?? 0);
            }
        }

        // F2: Billing Governance Approvals (finance.approve)
        if ($canFinanceApprove && ! empty($scopedCentreIds)) {
            $finance['pending_adjustments_count'] = BillAdjustment::query()
                ->where('status', 'pending')
                ->whereHas('invoice', fn ($q) => $q->whereIn('centre_id', $scopedCentreIds))
                ->count();
        }

        // F3 / F4: Requisition Endorsement & Approval Queues (zero duplicate counts)
        $pendingReqEndorseCount = 0;
        $pendingReqApproveCount = 0;
        $pendingRetirementVerifyCount = 0;
        $pendingStockTakeApproveCount = 0;

        if ($canReqApprove && ! empty($scopedCentreIds)) {
            $reqAgg = ExpenseRequisition::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->selectRaw(
                    "SUM(CASE WHEN status IN ('submitted', 'endorsed_centre') AND NOT EXISTS (SELECT 1 FROM expense_disbursements WHERE expense_disbursements.requisition_id = expense_requisitions.id) THEN 1 ELSE 0 END) as approve_cnt,
                     SUM(CASE WHEN status = 'retired_pending_verify' THEN 1 ELSE 0 END) as retire_cnt"
                )
                ->first();
            $pendingReqApproveCount = (int) ($reqAgg->approve_cnt ?? 0);
            $pendingRetirementVerifyCount = (int) ($reqAgg->retire_cnt ?? 0);
            $pendingStockTakeApproveCount = StockTake::query()
                ->where('status', 'submitted')
                ->whereHas('item', fn ($q) => $q->whereIn('centre_id', $scopedCentreIds))
                ->count();
        } elseif ($canReqEndorse && ! empty($scopedCentreIds)) {
            $pendingReqEndorseCount = ExpenseRequisition::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('status', 'submitted')
                ->count();
        }

        // F6: Personal Rule 7.3 Overdue Advance Lock Notice (STRICTLY self-only: custodian_user_id = $user->id)
        $personalOverdueAdvances = $this->acc->overdueUnretiredDisbursements($user->id);

        // 4. Clinical Sub-Panels C1-C4 (Strictly separated, ZERO confidential psych notes;
        // C4 non-confidential ITP completion is also visible to authorized Program ITP oversight)
        $clinical = [
            'show_any' => $canDoctor || $canNurse || $canPsych || $canProgramItp,
            'show_c1' => $canDoctor,
            'show_c2' => $canNurse,
            'show_c3' => $canDoctor || $canPsych,
            'show_c4' => $canNurse || $canPsych || $canProgramItp,
            'doctor_opd_queue_count' => 0,
            'arrivals_list' => collect(),
            'pending_lab_reviews_count' => 0,
            'flagged_vitals_count' => 0,
            'reviews_due_count' => 0,
            'open_referrals_count' => 0,
            'mar_done_today' => 0,
            'mar_active_rx' => 0,
            'high_risk_active' => collect(),
            'itp_completion_pct' => 0,
            'itp_completed_count' => 0,
            'itp_total_active' => 0,
            'missing_itp_admissions' => collect(),
        ];

        $clinicalCentreIds = $this->authz->accessibleClinicalCentreIds($user);
        $scopedClinicalCentreIds = $isDrilledCentre
            ? array_values(array_intersect($clinicalCentreIds, [(int) $activeCentreSession]))
            : $clinicalCentreIds;

        if ($clinical['show_c1'] && ! empty($scopedClinicalCentreIds)) {
            $arrivalsBase = AdmissionIntake::query()
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->whereNull('doctor_cleared_at')
                ->whereIn('intake_stage', [
                    AdmissionIntake::STAGE_EMERGENCY_HOLD,
                    AdmissionIntake::STAGE_AWAITING_CLINICAL,
                    AdmissionIntake::STAGE_CLINICAL_COMPLETED,
                    AdmissionIntake::STAGE_PENDING_ASSESSMENT,
                ]);
            $clinical['doctor_opd_queue_count'] = (clone $arrivalsBase)->count();
            $clinical['arrivals_list'] = (clone $arrivalsBase)
                ->with(['client:id,full_name,alias_name,client_code,gender', 'centre:id,code,name'])
                ->orderByDesc('emergency_flag')
                ->orderByDesc('arrival_at')
                ->limit(6)
                ->get();
            $clinical['pending_lab_reviews_count'] = ClinicalLabRecord::query()
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->whereNull('reviewed_at')
                ->count();
            $clinical['flagged_vitals_count'] = NursingVital::query()
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->where('is_abnormal_flagged', true)
                ->whereNull('doctor_reviewed_at')
                ->count();
            $clinical['reviews_due_count'] = MedicalConsultation::query()
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->whereNotNull('follow_up_date')
                ->whereDate('follow_up_date', '<=', today()->addDays(3))
                ->whereHas('admission', fn ($q) => $q->where('admission_status', 'active'))
                ->count();
            $clinical['open_referrals_count'] = ClinicalReferral::query()
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->whereIn('status', ClinicalReferral::OPEN_STATUSES)
                ->count();
        }

        if ($clinical['show_c2'] && ! empty($scopedClinicalCentreIds)) {
            $clinical['mar_active_rx'] = Prescription::query()
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->where('status', 'active')
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->count();
            $clinical['mar_done_today'] = MedicationAdministration::query()
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->whereDate('scheduled_date', $today)
                ->count();
        }

        if ($clinical['show_c3'] && ! empty($scopedClinicalCentreIds)) {
            // Fixed Phase 1 defect: strictly active admissions only!
            $clinical['high_risk_active'] = ClientAssessment::query()
                ->with(['client:id,full_name,alias_name,client_code', 'admission:id,centre_id,admission_status'])
                ->whereIn('centre_id', $scopedClinicalCentreIds)
                ->whereHas('admission', fn ($q) => $q->where('admission_status', 'active'))
                ->where(function ($q) {
                    $q->where('suicide_risk_level', 'high_urgent')
                        ->orWhereIn('withdrawal_risk_level', ['high', 'severe']);
                })
                ->latest('updated_at')
                ->limit(5)
                ->get();
        }

        if ($clinical['show_c4'] && ! empty($scopedCentreIds)) {
            $totalActiveForItp = $canActiveResidents
                ? $activeResidentsCount
                : Admission::whereIn('centre_id', $scopedCentreIds)->where('admission_status', 'active')->count();
            $missingCount = Admission::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('admission_status', 'active')
                ->whereDoesntHave('client.treatmentPlans')
                ->count();
            $clinical['itp_total_active'] = $totalActiveForItp;
            $clinical['itp_completed_count'] = max(0, $totalActiveForItp - $missingCount);
            $clinical['itp_completion_pct'] = $totalActiveForItp > 0
                ? (int) round(($clinical['itp_completed_count'] / $totalActiveForItp) * 100)
                : 100;
            $clinical['missing_itp_admissions'] = Admission::query()
                ->with(['client:id,full_name,alias_name,client_code', 'centre:id,code,name'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('admission_status', 'active')
                ->whereDoesntHave('client.treatmentPlans')
                ->orderBy('admitted_at')
                ->limit(6)
                ->get();
        }

        // 5. Specialist Domain Summaries: HR, Kitchen, Inventory, Aftercare
        $hr = [
            'show' => $canHrView,
            'can_manage' => $canHrManage,
            'active_staff_count' => 0,
            'attendance_today_count' => 0,
            'pending_leave_count' => 0,
            'draft_payroll_count' => 0,
        ];

        if ($canHrView && ! empty($scopedCentreIds)) {
            $allActiveCentresCount = Centre::where('is_active', true)->count();
            $isAllCentresSelected = count($scopedCentreIds) >= $allActiveCentresCount && $activeCentre === null;

            $hr['active_staff_count'] = User::query()
                ->where('is_active', true)
                ->when(! $isAllCentresSelected, fn ($q) => $q->whereHas('centres', fn ($cq) => $cq->whereIn('centres.id', $scopedCentreIds)))
                ->count();

            $hr['attendance_today_count'] = HrAttendance::query()
                ->whereDate('work_date', $today)
                ->when(! $isAllCentresSelected, fn ($q) => $q->whereIn('centre_id', $scopedCentreIds))
                ->count();

            $hr['pending_leave_count'] = HrLeaveRequest::query()
                ->where('status', 'pending')
                ->when(! $isAllCentresSelected, fn ($q) => $q->whereIn('centre_id', $scopedCentreIds))
                ->count();

            if ($canHrManage) {
                $hr['draft_payroll_count'] = HrPayrollRun::query()
                    ->where('status', 'draft')
                    ->when(! $isAllCentresSelected, fn ($q) => $q->where(fn ($sq) => $sq->whereIn('centre_id', $scopedCentreIds)->orWhereNull('centre_id')))
                    ->count();
            }
        }

        $kitchen = [
            'show' => $canKitchen,
            'meals_served_today' => 0,
        ];
        $mealsByCentre = collect();
        if ($canKitchen && ! empty($scopedCentreIds)) {
            $mealsByCentre = DailyMealLog::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereDate('meal_date', $today)
                ->selectRaw('centre_id, COUNT(*) as cnt')
                ->groupBy('centre_id')
                ->pluck('cnt', 'centre_id');
            $kitchen['meals_served_today'] = (int) $mealsByCentre->sum();
        }

        $inventory = [
            'show' => $canInventory,
            'category_lock' => $inventoryCategoryLock,
            'total_items' => 0,
            'low_stock_count' => 0,
            'expiring_batches_count' => 0,
            'pending_transfers_count' => 0,
        ];
        if ($canInventory && ! empty($scopedCentreIds)) {
            $invAgg = InventoryItem::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->when($inventoryCategoryLock !== null, fn ($q) => $q->where('store_category', $inventoryCategoryLock))
                ->selectRaw('COUNT(*) as total_cnt, SUM(CASE WHEN current_stock <= reorder_level THEN 1 ELSE 0 END) as low_cnt')
                ->first();
            $inventory['total_items'] = (int) ($invAgg->total_cnt ?? 0);
            $inventory['low_stock_count'] = (int) ($invAgg->low_cnt ?? 0);

            $inventory['expiring_batches_count'] = InventoryBatch::query()
                ->where('qty_remaining', '>', 0)
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', today()->addDays(60)->toDateString())
                ->whereHas('item', fn ($q) => $q
                    ->whereIn('centre_id', $scopedCentreIds)
                    ->when($inventoryCategoryLock !== null, fn ($iq) => $iq->where('store_category', $inventoryCategoryLock)))
                ->count();

            $inventory['pending_transfers_count'] = StockTransfer::query()
                ->where('status', 'dispatched')
                ->whereIn('to_centre_id', $scopedCentreIds)
                ->count();
        }

        $aftercare = [
            'show' => $canAftercareView,
            'can_manage' => $canAftercareManage,
            'alumni_count' => 0,
            'due_7d_count' => 0,
            'at_risk_count' => 0,
        ];
        if ($canAftercareView && ! empty($scopedCentreIds)) {
            $aftercare['alumni_count'] = Client::query()
                ->whereIn('status', ['aftercare', 'discharged'])
                ->whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedCentreIds))
                ->count();
            $aftAgg = AftercareFollowup::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->selectRaw(
                    "SUM(CASE WHEN status = 'scheduled' AND DATE(followup_date) <= ? THEN 1 ELSE 0 END) as due_cnt,
                     SUM(CASE WHEN sobriety_status = 'relapsed' OR risk_level = 'high' THEN 1 ELSE 0 END) as risk_cnt",
                    [today()->addDays(7)->toDateString()]
                )
                ->first();
            $aftercare['due_7d_count'] = (int) ($aftAgg->due_cnt ?? 0);
            $aftercare['at_risk_count'] = (int) ($aftAgg->risk_cnt ?? 0);
        }

        // 6. Centre Performance Matrix (Grouped SQL — ZERO N+1 queries!)
        $matrix = [
            'show' => $showCentreMatrix && $centres->isNotEmpty(),
            'can_switch' => $canSwitchCentres,
            'cols' => [
                'occupancy' => $matrixShowOccupancy,
                'ops' => $matrixShowOps,
                'meals' => $matrixShowMeals,
                'mar' => $matrixShowMar,
            ],
            'rows' => collect(),
        ];

        $unreviewedIncidentsCount = 0;
        $activeVisitorsCount = 0;
        $openTicketsCount = 0;

        if ($canOpsOverride && ! empty($scopedCentreIds)) {
            $unreviewedIncidentsCount = BehaviorIncident::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereNull('reviewed_at')
                ->count();
        }
        if ($canOpsWrite && ! empty($scopedCentreIds)) {
            $activeVisitorsCount = ResidentVisitPass::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('status', 'active')
                ->count();
        }
        if ($canMaintenance && ! empty($scopedCentreIds)) {
            $openTicketsCount = MaintenanceTicket::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereNotIn('status', ['verified_closed'])
                ->count();
        }

        $amByCentre = collect();
        $pmByCentre = collect();
        $sessionsByCentre = collect();
        $handoverByCentre = collect();
        $rxByCentre = collect();
        $marByCentre = collect();

        if ($matrix['show']) {
            if ($matrixShowOps) {
                $rollGrouped = DailyRollCall::query()
                    ->whereIn('centre_id', $scopedCentreIds)
                    ->whereDate('roll_date', $today)
                    ->selectRaw("centre_id, SUM(CASE WHEN shift = 'morning' THEN 1 ELSE 0 END) as am_cnt, SUM(CASE WHEN shift = 'evening' THEN 1 ELSE 0 END) as pm_cnt")
                    ->groupBy('centre_id')
                    ->get()
                    ->keyBy('centre_id');
                $amByCentre = $rollGrouped->map(fn ($r) => (int) $r->am_cnt);
                $pmByCentre = $rollGrouped->map(fn ($r) => (int) $r->pm_cnt);

                $sessionsByCentre = ProgramSession::query()
                    ->whereIn('centre_id', $scopedCentreIds)
                    ->whereDate('session_date', $today)
                    ->selectRaw('centre_id, COUNT(*) as cnt')
                    ->groupBy('centre_id')
                    ->pluck('cnt', 'centre_id');

                $handoverByCentre = DailyCentreHandover::query()
                    ->whereIn('centre_id', $scopedCentreIds)
                    ->whereDate('log_date', $today)
                    ->pluck('centre_id')
                    ->flip();
            }

            if ($matrixShowMar) {
                $rxByCentre = Prescription::query()
                    ->whereIn('centre_id', $scopedCentreIds)
                    ->where('status', 'active')
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->selectRaw('centre_id, COUNT(*) as cnt')
                    ->groupBy('centre_id')
                    ->pluck('cnt', 'centre_id');

                $marByCentre = MedicationAdministration::query()
                    ->whereIn('centre_id', $scopedCentreIds)
                    ->whereDate('scheduled_date', $today)
                    ->selectRaw('centre_id, COUNT(*) as cnt')
                    ->groupBy('centre_id')
                    ->pluck('cnt', 'centre_id');
            }

            $matrix['rows'] = $centres->map(function (Centre $centre) use (
                $matrixShowOccupancy,
                $matrixShowOps,
                $matrixShowMar,
                $amByCentre,
                $pmByCentre,
                $sessionsByCentre,
                $handoverByCentre,
                $mealsByCentre,
                $rxByCentre,
                $marByCentre,
            ): array {
                $active = $matrixShowOccupancy ? (int) ($centre->active_admissions_count ?? 0) : 0;
                $beds = $matrixShowOccupancy ? (int) ($centre->total_beds_count ?? 0) : 0;
                $occ = $beds > 0 ? (int) round(($active / $beds) * 100) : 0;
                $am = (int) ($amByCentre[$centre->id] ?? 0);
                $pm = (int) ($pmByCentre[$centre->id] ?? 0);
                $rx = (int) ($rxByCentre[$centre->id] ?? 0);
                $mar = (int) ($marByCentre[$centre->id] ?? 0);

                return [
                    'centre' => $centre,
                    'active_count' => $active,
                    'beds_count' => $beds,
                    'occupancy_pct' => $occ,
                    'am_count' => $am,
                    'am_done' => $matrixShowOps && ($active > 0 ? $am >= $active : $am > 0),
                    'pm_count' => $pm,
                    'pm_done' => $matrixShowOps && ($active > 0 ? $pm >= $active : $pm > 0),
                    'sessions_count' => (int) ($sessionsByCentre[$centre->id] ?? 0),
                    'handover_done' => $handoverByCentre->has($centre->id),
                    'meals_count' => (int) ($mealsByCentre[$centre->id] ?? 0),
                    'mar_count' => $mar,
                    'mar_done' => $matrixShowMar && ($rx === 0 || $mar > 0),
                ];
            });
        }

        // Operational Pulse Strip (independently permission-gated pills)
        $pulse = [];
        if ($canReception) {
            $pulse[] = ['label' => __('shms.dash_reception_arrivals'), 'value' => $opdTodayCount, 'url' => route('reception.index'), 'tone' => 'teal'];
        }
        if ($canOpsWrite && ! $isPurePsych) {
            $pulse[] = ['label' => __('shms.dash_active_passes'), 'value' => $activeVisitorsCount, 'url' => route('operations.visitors'), 'tone' => 'slate'];
        }
        if ($canMaintenance) {
            $pulse[] = ['label' => __('shms.dash_open_tickets'), 'value' => $openTicketsCount, 'url' => route('maintenance.index'), 'tone' => $openTicketsCount > 0 ? 'amber' : 'slate'];
        }
        if ($canInventory && $inventory['pending_transfers_count'] > 0) {
            $pulse[] = ['label' => __('shms.dash_pending_transfers'), 'value' => $inventory['pending_transfers_count'], 'url' => route('inventory.index'), 'tone' => 'amber'];
        }

        // 7. Management Attention Queue (Independently Authorized, Zero Duplicate Approval Counts)
        $attentionItems = [];
        $totalPendingApprovals = 0;

        if ($canReqApprove && $pendingReqApproveCount > 0) {
            $totalPendingApprovals += $pendingReqApproveCount;
            $attentionItems[] = ['key' => 'req_approve', 'label' => __('shms.dash_att_req_approve'), 'count' => $pendingReqApproveCount, 'severity' => 'amber', 'url' => route('requisitions.index')];
        }
        if ($canReqApprove && $pendingRetirementVerifyCount > 0) {
            $totalPendingApprovals += $pendingRetirementVerifyCount;
            $attentionItems[] = ['key' => 'ret_verify', 'label' => __('shms.dash_att_ret_verify'), 'count' => $pendingRetirementVerifyCount, 'severity' => 'amber', 'url' => route('requisitions.index')];
        }
        if (! $canReqApprove && $canReqEndorse && $pendingReqEndorseCount > 0) {
            $attentionItems[] = ['key' => 'req_endorse', 'label' => __('shms.dash_att_req_endorse'), 'count' => $pendingReqEndorseCount, 'severity' => 'amber', 'url' => route('requisitions.index')];
        }
        if ($canFinanceApprove && $finance['pending_adjustments_count'] > 0) {
            $totalPendingApprovals += $finance['pending_adjustments_count'];
            $attentionItems[] = ['key' => 'bill_adj', 'label' => __('shms.dash_att_bill_adj'), 'count' => $finance['pending_adjustments_count'], 'severity' => 'amber', 'url' => route('billing.tariffs')];
        }
        if ($canFinanceApprove && $finance['unverified_shifts_count'] > 0) {
            $totalPendingApprovals += $finance['unverified_shifts_count'];
            $attentionItems[] = ['key' => 'shift_verify', 'label' => __('shms.dash_att_shift_verify'), 'count' => $finance['unverified_shifts_count'], 'severity' => 'amber', 'url' => route('billing.tariffs')];
        }
        if ($canReqApprove && $pendingStockTakeApproveCount > 0) {
            $totalPendingApprovals += $pendingStockTakeApproveCount;
            $attentionItems[] = ['key' => 'stock_take', 'label' => __('shms.dash_att_stock_take'), 'count' => $pendingStockTakeApproveCount, 'severity' => 'amber', 'url' => route('inventory.index')];
        }
        if ($canHrManage && $hr['pending_leave_count'] > 0) {
            $totalPendingApprovals += $hr['pending_leave_count'];
            $attentionItems[] = ['key' => 'hr_leave', 'label' => __('shms.dash_att_hr_leave'), 'count' => $hr['pending_leave_count'], 'severity' => 'amber', 'url' => route('hr.index', ['tab' => 'leave'])];
        }
        if ($canHrManage && $hr['draft_payroll_count'] > 0) {
            $totalPendingApprovals += $hr['draft_payroll_count'];
            $attentionItems[] = ['key' => 'hr_payroll', 'label' => __('shms.dash_att_hr_payroll'), 'count' => $hr['draft_payroll_count'], 'severity' => 'amber', 'url' => route('hr.index', ['tab' => 'payroll'])];
        }
        if ($canOpsOverride && $unreviewedIncidentsCount > 0) {
            $attentionItems[] = ['key' => 'inc_review', 'label' => __('shms.dash_att_incidents'), 'count' => $unreviewedIncidentsCount, 'severity' => 'red', 'url' => route('operations.incidents')];
        }
        if ($clinical['show_c3'] && $clinical['high_risk_active']->isNotEmpty()) {
            $attentionItems[] = ['key' => 'clin_risk', 'label' => __('shms.dash_att_high_risk'), 'count' => $clinical['high_risk_active']->count(), 'severity' => 'red', 'url' => '#clinical-panels'];
        }
        if ($clinical['show_c1'] && $clinical['doctor_opd_queue_count'] > 0) {
            $attentionItems[] = ['key' => 'doc_opd', 'label' => __('shms.dash_att_doctor_opd'), 'count' => $clinical['doctor_opd_queue_count'], 'severity' => 'teal', 'url' => route('clinical.doctor')];
        }
        if ($canInventory && $inventory['low_stock_count'] > 0) {
            $attentionItems[] = ['key' => 'low_stock', 'label' => __('shms.low_stock'), 'count' => $inventory['low_stock_count'], 'severity' => 'amber', 'url' => route('inventory.index', $inventoryCategoryLock ? ['category' => $inventoryCategoryLock] : [])];
        }
        if ($canAftercareView && $aftercare['due_7d_count'] > 0) {
            $attentionItems[] = ['key' => 'aftercare_due', 'label' => __('shms.dash_aftercare_due'), 'count' => $aftercare['due_7d_count'], 'severity' => 'teal', 'url' => route('aftercare.index')];
        }

        // Unread personal notifications (scoped to current user)
        $notifications = $user->systemNotifications()
            ->whereNull('read_at')
            ->latest()
            ->limit(6)
            ->get();

        // 8. Quick Actions (Phase 1.8 §5 — Strict View vs. Action Separation)
        $singleCentreParam = $activeCentre ? ['centre_id' => $activeCentre->id] : (count($scopedCentreIds) === 1 ? ['centre_id' => $scopedCentreIds[0]] : []);
        $quickActions = [];
        if ($canReception) {
            $quickActions[] = ['label' => __('shms.nav_reception'), 'url' => route('reception.index', $singleCentreParam), 'badge' => $opdTodayCount > 0 ? (string) $opdTodayCount : null, 'mode' => 'action'];
        }
        if ($canAdmissions) {
            $quickActions[] = ['label' => __('shms.direct_admission'), 'url' => route('admissions.create'), 'badge' => null, 'mode' => 'action'];
        }
        if ($canOpsWrite && ! $isPurePsych) {
            $quickActions[] = ['label' => __('shms.nav_sub_ops_roll_call'), 'url' => route('operations.roll-call', $singleCentreParam), 'badge' => null, 'mode' => 'action'];
        }
        if ($canDoctor) {
            $quickActions[] = ['label' => 'Waiting Arrivals', 'url' => route('clinical.doctor', array_merge($singleCentreParam, ['view' => 'arrivals'])), 'badge' => $clinical['doctor_opd_queue_count'] > 0 ? (string) $clinical['doctor_opd_queue_count'] : null, 'mode' => 'action'];
            $quickActions[] = ['label' => 'Needs Attention', 'url' => route('clinical.doctor', array_merge($singleCentreParam, ['view' => 'attention'])), 'badge' => ($clinical['pending_lab_reviews_count'] + $clinical['flagged_vitals_count']) > 0 ? (string) ($clinical['pending_lab_reviews_count'] + $clinical['flagged_vitals_count']) : null, 'mode' => 'action'];
            $quickActions[] = ['label' => 'All Residents', 'url' => route('clinical.doctor', array_merge($singleCentreParam, ['view' => 'all'])), 'badge' => null, 'mode' => 'view'];
        }
        if ($canNurse) {
            if ($isPureNurse) {
                $quickActions[] = ['label' => 'Medication Rounds (MAR)', 'url' => route('clinical.nurse', $singleCentreParam), 'badge' => $clinical['mar_active_rx'] > 0 ? $clinical['mar_done_today'].'/'.$clinical['mar_active_rx'] : null, 'mode' => 'action'];
                $quickActions[] = ['label' => 'Day-1 Arrivals & Vitals', 'url' => route('clinical.nurse', array_merge($singleCentreParam, ['view' => 'arrivals'])), 'badge' => null, 'mode' => 'action'];
                $quickActions[] = ['label' => 'All Residents', 'url' => route('clinical.nurse', array_merge($singleCentreParam, ['view' => 'residents'])), 'badge' => null, 'mode' => 'view'];
            } else {
                $quickActions[] = ['label' => __('shms.nav_sub_clinical_nurse'), 'url' => route('clinical.nurse', $singleCentreParam), 'badge' => null, 'mode' => 'action'];
            }
        }
        if ($canPsych) {
            if ($isPurePsych) {
                $quickActions[] = ['label' => 'Needs Attention', 'url' => route('clinical.psychologist', $singleCentreParam), 'badge' => $clinical['high_risk_active']->count() > 0 ? (string) $clinical['high_risk_active']->count() : null, 'mode' => 'action'];
                $quickActions[] = ['label' => 'High Risk Watchlist', 'url' => route('clinical.psychologist', array_merge($singleCentreParam, ['view' => 'risk'])), 'badge' => $clinical['high_risk_active']->count() > 0 ? (string) $clinical['high_risk_active']->count() : null, 'mode' => 'action'];
                $quickActions[] = ['label' => 'All Residents', 'url' => route('clinical.psychologist', array_merge($singleCentreParam, ['view' => 'all'])), 'badge' => null, 'mode' => 'view'];
                $quickActions[] = ['label' => __('shms.nav_sub_ops_sessions'), 'url' => route('operations.sessions', $singleCentreParam), 'badge' => null, 'mode' => 'action'];
            } else {
                $quickActions[] = ['label' => __('shms.nav_sub_clinical_psych'), 'url' => route('clinical.psychologist', $singleCentreParam), 'badge' => null, 'mode' => 'action'];
            }
        }
        if ($canBilling) {
            $quickActions[] = ['label' => __('shms.cash_dashboard_title'), 'url' => route('cashier.dashboard'), 'badge' => null, 'mode' => 'action'];
        }
        if ($canFinanceApprove) {
            $quickActions[] = ['label' => __('shms.dash_qa_approve_finance'), 'url' => route('cashier.shifts.index'), 'badge' => null, 'mode' => 'approval'];
        }
        if ($canKitchen) {
            $quickActions[] = ['label' => __('shms.nav_sub_kitchen_service'), 'url' => route('kitchen.meals', $singleCentreParam), 'badge' => $kitchen['meals_served_today'].'/4', 'mode' => 'action'];
        }
        if ($canInventory) {
            $invLabel = $isPureCook ? __('shms.kitchen_food_store') : ($isPureNurse ? __('shms.pharmacy_stock') : __('shms.nav_sub_inv_stock'));
            $quickActions[] = ['label' => $invLabel, 'url' => route('inventory.index', $inventoryCategoryLock ? ['category' => $inventoryCategoryLock] : []), 'badge' => $inventory['low_stock_count'] > 0 ? (string) $inventory['low_stock_count'] : null, 'mode' => 'action'];
        }
        if ($canMaintenance) {
            $quickActions[] = ['label' => __('shms.nav_sub_inv_maintenance'), 'url' => route('maintenance.index'), 'badge' => $openTicketsCount > 0 ? (string) $openTicketsCount : null, 'mode' => 'action'];
        }
        if ($canRequisitions && ! $isPureNurse && ! $isPurePsych) {
            $reqLabel = $isPureCook ? __('shms.kitchen_requests') : __('shms.nav_sub_inv_requisitions');
            $quickActions[] = ['label' => $reqLabel, 'url' => route('requisitions.index'), 'badge' => null, 'mode' => 'action'];
        }
        if ($canAftercareManage) {
            $quickActions[] = ['label' => __('shms.dash_qa_log_aftercare'), 'url' => route('aftercare.index'), 'badge' => null, 'mode' => 'action'];
        } elseif ($canAftercareView) {
            $quickActions[] = ['label' => __('shms.dash_qa_view_aftercare'), 'url' => route('aftercare.index'), 'badge' => null, 'mode' => 'view'];
        }
        if ($canHrManage) {
            $quickActions[] = ['label' => __('shms.dash_qa_manage_hr'), 'url' => route('hr.index', ['tab' => 'leave']), 'badge' => null, 'mode' => 'action'];
        } elseif ($canHrView) {
            $quickActions[] = ['label' => __('shms.dash_qa_view_hr'), 'url' => route('hr.index', ['tab' => 'employees']), 'badge' => null, 'mode' => 'view'];
        }
        if ($canClientsView && ! $isPureDoctor && ! $isPureNurse && ! $isPurePsych && count($quickActions) < 8) {
            $quickActions[] = ['label' => __('shms.nav_sub_clients_dir'), 'url' => route('clients.index'), 'badge' => null, 'mode' => 'view'];
        }
        $quickActions = array_slice($quickActions, 0, 4);

        // 9. Primary KPI Cards (Exactly 4 for Executive/Multi-Domain; zero fake padding for narrow roles)
        $kpiCards = [];
        if ($canActiveResidents) {
            $kpiCards[] = [
                'key' => 'active_residents',
                'label' => __('shms.active_residents'),
                'value' => $activeResidentsCount.' / '.max(0, $totalBedsCount),
                'sub' => $canClientsView
                    ? "+{$admissionsMtdCount} ".__('shms.dash_adm_short')." · {$dischargesMtdCount} ".__('shms.dash_dis_short')
                    : $occupancyPercent.'% '.__('shms.bed_occupancy'),
                'progress' => $occupancyPercent,
                'tone' => $occupancyPercent >= 90 ? 'amber' : 'teal',
                'url' => $isPureDoctor
                    ? route('clinical.doctor', ['view' => 'all'])
                    : ($isPureNurse
                        ? route('clinical.nurse', ['view' => 'residents'])
                        : ($isPurePsych ? route('clinical.psychologist', ['view' => 'all']) : ($canClientsView ? route('clients.index') : null))),
            ];
        }
        if ($canBilling) {
            $kpiCards[] = [
                'key' => 'collections',
                'label' => __('shms.today_collections'),
                'value' => $currency.' '.number_format($finance['today_collections']),
                'sub' => __('shms.dash_mtd').': '.$currency.' '.number_format($finance['mtd_collections']),
                'sparkline' => $finance['sparkline'],
                'tone' => 'teal',
                'url' => route('cashier.dashboard'),
            ];
            $kpiCards[] = [
                'key' => 'arrears',
                'label' => __('shms.arrears'),
                'value' => $currency.' '.number_format($finance['arrears_balance']),
                'sub' => $finance['overdue_invoices_count'].' '.__('shms.dash_overdue_invoices'),
                'tone' => $finance['arrears_balance'] > 0 ? 'amber' : 'emerald',
                'url' => route('cashier.dashboard'),
            ];
        }
        if ($canReqApprove || $canFinanceApprove || $canHrManage) {
            $kpiCards[] = [
                'key' => 'pending_approvals',
                'label' => __('shms.pending_approvals'),
                'value' => (string) $totalPendingApprovals,
                'sub' => $totalPendingApprovals > 0 ? __('shms.dash_review_below') : __('shms.dash_all_clear'),
                'tone' => $totalPendingApprovals > 0 ? 'amber' : 'emerald',
                'url' => '#management-attention',
            ];
        } elseif ($canBilling && count($kpiCards) < 4) {
            $finQueueCount = $finance['open_shifts_count'] + $pendingReqEndorseCount;
            $kpiCards[] = [
                'key' => 'pending_finance_queue',
                'label' => __('shms.dash_kpi_finance_queue'),
                'value' => (string) $finQueueCount,
                'sub' => $finance['open_shifts_count'].' '.__('shms.dash_open_shifts'),
                'tone' => $finQueueCount > 0 ? 'amber' : 'emerald',
                'url' => route('cashier.shifts.index'),
            ];
        }
        if ($canDoctor && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'doctor_opd',
                'label' => 'New Arrivals (Day-1)',
                'value' => (string) $clinical['doctor_opd_queue_count'],
                'sub' => $clinical['doctor_opd_queue_count'] > 0 ? 'Awaiting Section R clearance' : 'All arrivals cleared',
                'tone' => $clinical['doctor_opd_queue_count'] > 0 ? 'amber' : 'emerald',
                'url' => route('clinical.doctor', ['view' => 'arrivals']),
            ];
        }
        if ($canDoctor && count($kpiCards) < 4) {
            $pendingClin = $clinical['pending_lab_reviews_count'] + $clinical['flagged_vitals_count'];
            $kpiCards[] = [
                'key' => 'mar_today',
                'label' => 'Labs & Vitals To Review',
                'value' => (string) $pendingClin,
                'sub' => "{$clinical['pending_lab_reviews_count']} labs · {$clinical['flagged_vitals_count']} flagged vitals",
                'tone' => $pendingClin > 0 ? 'red' : 'emerald',
                'url' => route('clinical.doctor', ['view' => 'attention']),
            ];
        }
        if ($canNurse && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'mar_today',
                'label' => __('shms.dash_kpi_mar_today'),
                'value' => $clinical['mar_done_today'].' / '.$clinical['mar_active_rx'],
                'sub' => __('shms.nav_sub_clinical_nurse'),
                'tone' => 'teal',
                'url' => route('clinical.nurse'),
            ];
        }
        if (($canDoctor || $canPsych) && count($kpiCards) < 4) {
            $riskCnt = $clinical['high_risk_active']->count();
            $kpiCards[] = [
                'key' => 'active_high_risk',
                'label' => __('shms.dash_kpi_high_risk'),
                'value' => (string) $riskCnt,
                'sub' => $canDoctor ? "{$clinical['reviews_due_count']} reviews due · {$clinical['open_referrals_count']} referrals" : __('shms.dash_active_only'),
                'tone' => $riskCnt > 0 ? 'red' : 'emerald',
                'url' => '#clinical-panels',
            ];
        }
        if (($canDoctor || $canNurse || $canPsych) && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'itp_completion',
                'label' => __('shms.dash_kpi_itp_pct'),
                'value' => $clinical['itp_completion_pct'].'%',
                'sub' => $clinical['itp_completed_count'].'/'.$clinical['itp_total_active'].' '.__('shms.dash_residents_short'),
                'progress' => $clinical['itp_completion_pct'],
                'tone' => 'teal',
                'url' => '#clinical-panels',
            ];
        }
        if ($canPsych && count($kpiCards) < 4 && ! empty($scopedCentreIds)) {
            $weekStart = today()->subDays(6)->toDateString();
            $therapyWeek = TherapySession::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereDate('session_date', '>=', $weekStart)
                ->count();
            $groupToday = ProgramSession::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->when($isCounsellorOnly, fn ($q) => $q->whereDate('session_date', $today), fn ($q) => $q->whereDate('session_date', '>=', $weekStart))
                ->count();
            $sessVal = $isCounsellorOnly ? $groupToday : ($therapyWeek + $groupToday);
            $kpiCards[] = [
                'key' => 'sessions_week',
                'label' => $isCounsellorOnly ? __('shms.dash_kpi_sessions_today') : __('shms.dash_kpi_sessions_week'),
                'value' => (string) $sessVal,
                'sub' => __('shms.nav_sub_ops_sessions'),
                'tone' => 'teal',
                'url' => route('operations.sessions'),
            ];
        }
        if ($canReception && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'opd_queue',
                'label' => __('shms.dash_reception_arrivals'),
                'value' => (string) $opdTodayCount,
                'sub' => __('shms.nav_reception'),
                'tone' => 'teal',
                'url' => route('reception.index'),
            ];
        }
        if ($canKitchen && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'meals_today',
                'label' => __('shms.meals_logged'),
                'value' => $kitchen['meals_served_today'].' / 4',
                'sub' => __('shms.nav_sub_kitchen_service'),
                'tone' => $kitchen['meals_served_today'] >= 4 ? 'emerald' : 'amber',
                'url' => route('kitchen.meals'),
            ];
        }
        if ($isPureCook && count($kpiCards) < 4 && ! empty($scopedCentreIds)) {
            $pendingKitchenReqs = ExpenseRequisition::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('category', 'kitchen')
                ->whereIn('status', ['submitted', 'endorsed_centre', 'approved', 'disbursed'])
                ->count();
            $kpiCards[] = [
                'key' => 'pending_requests',
                'label' => __('shms.dash_kpi_pending_requests'),
                'value' => (string) $pendingKitchenReqs,
                'sub' => __('shms.kitchen_requests'),
                'tone' => $pendingKitchenReqs > 0 ? 'amber' : 'emerald',
                'url' => route('requisitions.index'),
            ];
        }
        if ($canInventory && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'low_stock',
                'label' => __('shms.low_stock'),
                'value' => (string) $inventory['low_stock_count'],
                'sub' => $inventory['total_items'].' '.__('shms.dash_total_items'),
                'tone' => $inventory['low_stock_count'] > 0 ? 'amber' : 'emerald',
                'url' => route('inventory.index', $inventoryCategoryLock ? ['category' => $inventoryCategoryLock] : []),
            ];
        }
        if ($canInventory && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'expiring_stock',
                'label' => __('shms.dash_kpi_expiring'),
                'value' => (string) $inventory['expiring_batches_count'],
                'sub' => __('shms.dash_next_60_days'),
                'tone' => $inventory['expiring_batches_count'] > 0 ? 'amber' : 'emerald',
                'url' => route('inventory.index', $inventoryCategoryLock ? ['category' => $inventoryCategoryLock] : []),
            ];
        }
        if ($canHrView && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'active_staff',
                'label' => __('shms.dash_hr_team'),
                'value' => (string) $hr['active_staff_count'],
                'sub' => $hr['attendance_today_count'].' '.__('shms.dash_att_today'),
                'tone' => 'teal',
                'url' => route('hr.index', ['tab' => 'employees']),
            ];
        }
        if ($canHrView && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'pending_leave',
                'label' => __('shms.dash_pending_leave'),
                'value' => (string) $hr['pending_leave_count'],
                'sub' => __('shms.nav_sub_hr_leave'),
                'tone' => $hr['pending_leave_count'] > 0 ? 'amber' : 'emerald',
                'url' => route('hr.index', ['tab' => 'leave']),
            ];
        }
        if ($canAftercareView && count($kpiCards) < 4) {
            $kpiCards[] = [
                'key' => 'aftercare_due',
                'label' => __('shms.dash_aftercare_due'),
                'value' => (string) $aftercare['due_7d_count'],
                'sub' => $aftercare['alumni_count'].' '.__('shms.dash_alumni'),
                'tone' => $aftercare['due_7d_count'] > 0 ? 'amber' : 'teal',
                'url' => route('aftercare.index'),
            ];
        }
        $kpiCards = array_slice($kpiCards, 0, 4);

        // Header Primary CTAs (max 2 high-priority actions)
        $headerCtas = [];
        if ($canAdmissions) {
            $headerCtas[] = ['label' => __('shms.direct_admission'), 'url' => route('admissions.create'), 'primary' => true];
        }
        if ($canBilling && count($headerCtas) < 2) {
            $headerCtas[] = ['label' => __('shms.cash_dashboard_title'), 'url' => route('cashier.dashboard'), 'primary' => empty($headerCtas)];
        }
        if ($canDoctor && count($headerCtas) < 2) {
            $headerCtas[] = ['label' => $isPureDoctor ? 'Open Patients' : __('shms.nav_sub_clinical_doctor'), 'url' => route('clinical.doctor'), 'primary' => empty($headerCtas)];
        } elseif ($canNurse && count($headerCtas) < 2) {
            $headerCtas[] = ['label' => __('shms.nav_sub_clinical_nurse'), 'url' => route('clinical.nurse'), 'primary' => empty($headerCtas)];
        } elseif ($canPsych && count($headerCtas) < 2) {
            $headerCtas[] = ['label' => $isCounsellorOnly ? __('shms.nav_sub_clinical_counselling') : __('shms.nav_sub_clinical_psych'), 'url' => route('clinical.psychologist'), 'primary' => empty($headerCtas)];
        } elseif ($canKitchen && count($headerCtas) < 2) {
            $headerCtas[] = ['label' => __('shms.nav_sub_kitchen_service'), 'url' => route('kitchen.meals'), 'primary' => empty($headerCtas)];
        } elseif ($canHrManage && count($headerCtas) < 2) {
            $headerCtas[] = ['label' => __('shms.nav_hr'), 'url' => route('hr.index'), 'primary' => empty($headerCtas)];
        } elseif ($canAftercareManage && count($headerCtas) < 2) {
            $headerCtas[] = ['label' => __('shms.nav_aftercare'), 'url' => route('aftercare.index'), 'primary' => empty($headerCtas)];
        }
        $headerCtas = array_slice($headerCtas, 0, 2);

        // 10. Pure-SVG Visual Analytics Charts (Strictly Permission-Gated & Centre-Scoped; Zero PHI)
        $charts = [
            'occupancy' => [],
            'revenue_trend' => null,
            'admissions_trend' => null,
            'ops_compliance' => [],
            'specialist' => null,
        ];

        // Chart #1: Centre Bed Occupancy Bars (5-perm Active Residents rule)
        if ($canActiveResidents && $centres->isNotEmpty() && ! $isPureSpecialist) {
            $charts['occupancy'] = $centres->map(static function (Centre $c): array {
                $active = (int) ($c->active_admissions_count ?? 0);
                $beds = (int) ($c->total_beds_count ?? 0);
                $pct = $beds > 0 ? (int) round(($active / $beds) * 100) : 0;

                return [
                    'label' => $c->name,
                    'value' => $active,
                    'max' => max(1, $beds),
                    'meta' => "{$active}/{$beds} ({$pct}%)",
                    'tone' => $pct >= 90 ? 'amber' : 'teal',
                ];
            })->all();
        }

        // Chart #2: 6-Month Collections vs Unpaid Billed Trend (reuses single finance query above)
        if ($revenueTrendData !== null) {
            $charts['revenue_trend'] = $revenueTrendData;
        }

        // Chart #4: 6-Month Admissions vs Graduations/Discharges (reuses single admissions query above)
        $canCensusTrend = $canClientsView && ($canAdmissions || $canReqApprove || $canFinanceApprove || $canOpsOverride || $canAftercareManage);
        if ($canCensusTrend && ! $isPureSpecialist && $admissionsTrendBuckets !== null) {
            $charts['admissions_trend'] = $admissionsTrendBuckets;
        }

        // Chart #5: 7-Day Daily Ops Compliance Spark-Bars (single consolidated 7d roll-call + meal check)
        if ($canOpsWrite && ! $isPurePsych && ! empty($scopedCentreIds)) {
            $sevenStart = today()->subDays(6)->toDateString();
            $rollDays = DailyRollCall::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereDate('roll_date', '>=', $sevenStart)
                ->selectRaw('DATE(roll_date) as d, COUNT(DISTINCT centre_id) as cnt')
                ->groupBy(DB::raw('DATE(roll_date)'))
                ->pluck('cnt', 'd');
            $mealDays = DailyMealLog::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereDate('meal_date', '>=', $sevenStart)
                ->selectRaw('DATE(meal_date) as d, COUNT(DISTINCT centre_id) as cnt')
                ->groupBy(DB::raw('DATE(meal_date)'))
                ->pluck('cnt', 'd');

            $centreDenom = max(1, count($scopedCentreIds));
            $opsSeries = [];
            for ($i = 6; $i >= 0; $i--) {
                $dt = today()->subDays($i);
                $ds = $dt->toDateString();
                $score = (min($centreDenom, (int) ($rollDays[$ds] ?? 0))
                    + min($centreDenom, (int) ($mealDays[$ds] ?? 0))) / ($centreDenom * 2);
                $pct = (int) round($score * 100);
                $opsSeries[] = [
                    'label' => $dt->format('D'),
                    'value' => $pct,
                    'max' => 100,
                    'tone' => $pct >= 80 ? 'teal' : ($pct >= 50 ? 'amber' : 'red'),
                ];
            }
            $charts['ops_compliance'] = $opsSeries;
        }

        // Specialist role compact widget chart (replaces executive Centre Matrix)
        if ($isPureCook && ! empty($scopedCentreIds)) {
            $sevenStart = today()->subDays(6)->toDateString();
            $portionsByDay = DailyMealLog::query()
                ->whereIn('centre_id', $scopedCentreIds)
                ->whereDate('meal_date', '>=', $sevenStart)
                ->selectRaw('DATE(meal_date) as d, SUM(portions_served) as total')
                ->groupBy(DB::raw('DATE(meal_date)'))
                ->pluck('total', 'd');
            $cookBars = [];
            for ($i = 6; $i >= 0; $i--) {
                $dt = today()->subDays($i);
                $cookBars[] = [
                    'label' => $dt->format('D'),
                    'value' => (int) ($portionsByDay[$dt->toDateString()] ?? 0),
                    'tone' => 'teal',
                ];
            }
            $charts['specialist'] = [
                'type' => 'cook_portions',
                'title' => __('shms.dash_chart_portions'),
                'items' => $cookBars,
            ];
        } elseif ($isPureNurse) {
            $charts['specialist'] = [
                'type' => 'mar_donut',
                'title' => __('shms.dash_chart_mar_progress'),
                'done' => $clinical['mar_done_today'],
                'total' => max(1, $clinical['mar_active_rx']),
            ];
        } elseif ($isPurePsych) {
            $charts['specialist'] = [
                'type' => 'itp_donut',
                'title' => __('shms.dash_chart_itp_progress'),
                'done' => $clinical['itp_completed_count'],
                'total' => max(1, $clinical['itp_total_active']),
            ];
        }

        return [
            'user' => $user,
            'institutionName' => $institutionName,
            'currency' => $currency,
            'activeCentre' => $activeCentre,
            'accessibleCentresCount' => $accessibleCentres->count(),
            'canSwitchCentres' => $canSwitchCentres,
            'allRoleSlugs' => $user->allRoleSlugs(),
            'headerCtas' => $headerCtas,
            'kpiCards' => $kpiCards,
            'attentionItems' => $attentionItems,
            'notifications' => $notifications,
            'personalOverdueAdvances' => $personalOverdueAdvances,
            'quickActions' => $quickActions,
            'matrix' => $matrix,
            'pulse' => $pulse,
            'clinical' => $clinical,
            'finance' => $finance,
            'hr' => $hr,
            'kitchen' => $kitchen,
            'inventory' => $inventory,
            'aftercare' => $aftercare,
            'charts' => $charts,
        ];
    }
}
