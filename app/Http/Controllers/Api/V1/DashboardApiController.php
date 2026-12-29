<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AppSetting;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\DailyMealLog;
use App\Models\DailyRollCall;
use App\Models\ExpenseRequisition;
use App\Models\HrAttendance;
use App\Models\HrLeaveRequest;
use App\Models\InventoryItem;
use App\Models\MaintenanceTicket;
use App\Models\NursingVital;
use App\Models\PaymentRefund;
use App\Models\RoomBed;
use App\Models\User;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    public function index(
        Request $request,
        CentreScopeService $scope,
        AuthorizationService $authz
    ): JsonResponse {
        $user = $request->user();
        $accessibleIds = $user->accessibleCentreIds();
        $requestedCentreId = $request->filled('centre_id') && is_numeric($request->query('centre_id'))
            ? (int) $request->query('centre_id')
            : null;

        if ($requestedCentreId !== null) {
            abort_unless(in_array($requestedCentreId, $accessibleIds, true), 403, 'Unauthorized centre scope.');
            $centreIds = [$requestedCentreId];
        } else {
            $centreIds = $accessibleIds;
        }

        $today = now()->toDateString();
        $currency = (string) (AppSetting::getVal('default_currency', 'TZS') ?: 'TZS');
        // Executive revenue strictly limited to HQ Finance / Management roles (never Doctor, Nurse, Cook, or Supervisors)
        $canViewFinance = in_array($user->roleEnum()->value, ['top_director', 'manager', 'assistant_manager', 'accountant'], true)
            || $authz->hasAnyPermission($user, ['finance.approve', 'reports.executive']);
        $canViewClinical = $authz->canViewClinicalChart($user);
        $canApprove = $authz->hasAnyPermission($user, ['finance.approve', 'hr.manage', 'admissions.approve']);

        // 1. Census & Bed Occupancy
        $activeResidents = empty($centreIds)
            ? 0
            : Admission::whereIn('centre_id', $centreIds)->where('admission_status', 'active')->count();
        $totalBeds = empty($centreIds)
            ? 0
            : RoomBed::whereIn('centre_id', $centreIds)->where('is_active', true)->count();
        $occupancyPct = $totalBeds > 0 ? (int) round(($activeResidents / $totalBeds) * 100) : 0;
        $admittedThisWeek = empty($centreIds)
            ? 0
            : Admission::whereIn('centre_id', $centreIds)
                ->where('admitted_at', '>=', now()->startOfWeek()->toDateString())
                ->count();

        // 2. Today's Roll Call Summary
        $rollCounts = empty($centreIds)
            ? collect()
            : DailyRollCall::whereIn('centre_id', $centreIds)
                ->whereDate('roll_date', $today)
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

        $rollSummary = [
            'present' => (int) ($rollCounts['present'] ?? 0),
            'sick' => (int) (($rollCounts['sick'] ?? 0) + ($rollCounts['hospital'] ?? 0)),
            'missing' => (int) ($rollCounts['absent_missing'] ?? 0),
            'leave' => (int) ($rollCounts['authorized_leave'] ?? 0),
        ];

        // 3. Financial Snapshot (gated by finance permissions)
        $todayCash = 0.0;
        $monthRevenue = 0.0;
        $debtorsTotal = 0.0;
        $debtorsCount = 0;
        $monthlyTrend = [];

        if ($canViewFinance && ! empty($centreIds)) {
            $todayCash = (float) ClientPayment::whereIn('centre_id', $centreIds)
                ->whereDate('paid_at', $today)
                ->whereNull('reversed_payment_id')
                ->sum('amount');

            $monthRevenue = (float) ClientPayment::whereIn('centre_id', $centreIds)
                ->whereYear('paid_at', now()->year)
                ->whereMonth('paid_at', now()->month)
                ->whereNull('reversed_payment_id')
                ->sum('amount');

            $unpaidInvoices = ClientInvoice::whereIn('centre_id', $centreIds)
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->get(['client_id', 'net_total', 'amount_paid']);

            $debtorsTotal = (float) $unpaidInvoices->sum(fn ($inv) => max(0, (float) $inv->net_total - (float) $inv->amount_paid));
            $debtorsCount = $unpaidInvoices
                ->filter(fn ($inv) => ((float) $inv->net_total - (float) $inv->amount_paid) > 0)
                ->pluck('client_id')
                ->unique()
                ->count();

            // 6-month revenue trend
            $startMonth = Carbon::now()->startOfMonth()->subMonths(5);
            $payments6m = ClientPayment::whereIn('centre_id', $centreIds)
                ->where('paid_at', '>=', $startMonth)
                ->whereNull('reversed_payment_id')
                ->get(['paid_at', 'amount']);

            $byYm = [];
            foreach ($payments6m as $p) {
                $ym = Carbon::parse($p->paid_at)->format('Y-m');
                $byYm[$ym] = ($byYm[$ym] ?? 0.0) + (float) $p->amount;
            }

            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->startOfMonth()->subMonths($i);
                $ym = $dt->format('Y-m');
                $monthlyTrend[] = [
                    'month' => $dt->format('M'),
                    'year' => (int) $dt->year,
                    'revenue' => round($byYm[$ym] ?? 0.0, 2),
                ];
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->startOfMonth()->subMonths($i);
                $monthlyTrend[] = ['month' => $dt->format('M'), 'year' => (int) $dt->year, 'revenue' => 0];
            }
        }

        // 4. Operational Pulse (Clinical strictly Option A-safe)
        $abnormalVitalsToday = ($canViewClinical && ! empty($centreIds))
            ? NursingVital::whereIn('centre_id', $centreIds)
                ->whereDate('recorded_at', $today)
                ->where('is_abnormal_flagged', true)
                ->count()
            : 0;

        $lowStockCount = empty($centreIds)
            ? 0
            : InventoryItem::whereIn('centre_id', $centreIds)
                ->where('is_active', true)
                ->whereColumn('current_stock', '<=', 'reorder_level')
                ->count();

        $mealsLoggedToday = empty($centreIds)
            ? 0
            : DailyMealLog::whereIn('centre_id', $centreIds)
                ->whereDate('meal_date', $today)
                ->count();

        $openTickets = empty($centreIds)
            ? 0
            : MaintenanceTicket::whereIn('centre_id', $centreIds)
                ->where('status', '!=', 'verified_closed')
                ->count();

        $criticalTickets = empty($centreIds)
            ? 0
            : MaintenanceTicket::whereIn('centre_id', $centreIds)
                ->where('status', '!=', 'verified_closed')
                ->where('urgency', 'critical')
                ->count();

        $totalStaff = User::where('is_active', true)->count();
        $staffPresentToday = HrAttendance::whereDate('work_date', $today)
            ->whereIn('status', ['present', 'late'])
            ->distinct('user_id')
            ->count('user_id');

        // 5. Pending Approvals Count
        $pendingReqs = ($canApprove && ! empty($centreIds))
            ? ExpenseRequisition::whereIn('centre_id', $centreIds)
                ->whereIn('status', ['submitted', 'endorsed'])
                ->count()
            : 0;
        $pendingLeaves = $canApprove
            ? HrLeaveRequest::where('status', 'pending')->count()
            : 0;
        $pendingRefunds = ($canApprove && ! empty($centreIds))
            ? PaymentRefund::whereIn('centre_id', $centreIds)
                ->where('status', 'pending')
                ->count()
            : 0;

        $unreadNotifications = $user->systemNotifications()->whereNull('read_at')->count();

        return response()->json([
            'ok' => true,
            'currency' => $currency,
            'active_centre_id' => $requestedCentreId,
            'centres_count' => count($accessibleIds),
            'census' => [
                'active_residents' => $activeResidents,
                'total_beds' => $totalBeds,
                'occupancy_pct' => $occupancyPct,
                'admitted_this_week' => $admittedThisWeek,
            ],
            'roll_call' => $rollSummary,
            'finance' => [
                'visible' => $canViewFinance,
                'today_cash' => round($todayCash, 2),
                'month_revenue' => round($monthRevenue, 2),
                'debtors_total' => round($debtorsTotal, 2),
                'debtors_count' => $debtorsCount,
                'monthly_trend' => $monthlyTrend,
            ],
            'pulse' => [
                'clinical_visible' => $canViewClinical,
                'abnormal_vitals_today' => $abnormalVitalsToday,
                'low_stock_count' => $lowStockCount,
                'meals_logged_today' => $mealsLoggedToday,
                'open_maintenance_tickets' => $openTickets,
                'critical_maintenance_tickets' => $criticalTickets,
                'staff_total' => $totalStaff,
                'staff_present_today' => $staffPresentToday,
                'pending_leaves' => $pendingLeaves,
            ],
            'pending_approvals' => $pendingReqs + $pendingLeaves + $pendingRefunds,
            'unread_notifications' => $unreadNotifications,
        ]);
    }
}
