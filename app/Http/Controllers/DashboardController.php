<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\BehaviorIncident;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\Centre;
use App\Models\ClientAssessment;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\DailyCentreHandover;
use App\Models\DailyMealLog;
use App\Models\DailyRollCall;
use App\Models\ExpenseRequisition;
use App\Models\InventoryItem;
use App\Models\MaintenanceTicket;
use App\Models\MedicationAdministration;
use App\Models\OpdConsultation;
use App\Models\Prescription;
use App\Models\ProgramSession;
use App\Models\SystemNotification;
use App\Services\AccountabilityService;
use App\Services\CentreScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, CentreScopeService $scope, AccountabilityService $acc): View
    {
        $user = $request->user();
        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $today = today()->toDateString();

        $centres = Centre::query()
            ->whereIn('id', $scopedCentreIds)
            ->withCount([
                'activeAdmissions',
                'beds as total_beds_count' => fn ($q) => $q->where('is_active', true),
                'beds as available_beds_count' => fn ($q) => $q->where('is_active', true)->where('status', 'available'),
            ])
            ->orderBy('id')
            ->get();

        $activeResidentsCount = $centres->sum('active_admissions_count');
        $totalBedsCount = max(1, $centres->sum('total_beds_count'));
        $availableBedsCount = $centres->sum('available_beds_count');
        $occupancyPercent = (int) round(($activeResidentsCount / $totalBedsCount) * 100);

        $opdTodayCount = OpdConsultation::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereDate('visit_date', $today)
            ->whereNot('consultation_status', 'converted_to_admission')
            ->count();

        $doctorPushedCount = OpdConsultation::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('requires_doctor_review', true)
            ->whereNull('doctor_reviewed_at')
            ->whereNotIn('consultation_status', ['waiting_payment', 'converted_to_admission'])
            ->count();

        $pendingApprovalsCount = ExpenseRequisition::whereIn('centre_id', $scopedCentreIds)->whereIn('status', ['submitted', 'endorsed_centre'])->count()
            + BillAdjustment::where('status', 'pending')->whereHas('invoice', fn ($q) => $q->whereIn('centre_id', $scopedCentreIds))->count();

        $pendingShiftVerificationsCount = CashierShift::whereIn('centre_id', $scopedCentreIds)
            ->where('status', 'closed_pending_verify')
            ->count();

        // Financial, Stock & Marejesho KPIs
        $todayCollections = (float) ClientPayment::whereIn('centre_id', $scopedCentreIds)
            ->whereDate('paid_at', $today)
            ->sum('amount');

        $arrearsBalance = (float) ClientInvoice::whereIn('centre_id', $scopedCentreIds)
            ->whereNotIn('status', ['voided', 'waived'])
            ->get()
            ->sum(fn (ClientInvoice $inv) => $inv->balanceDue());

        $overdueAdvances = $acc->overdueUnretiredDisbursements()
            ->filter(fn ($d) => $d->requisition === null || in_array($d->requisition->centre_id, $scopedCentreIds, true))
            ->values();
        $lowStockCount = InventoryItem::whereIn('centre_id', $scopedCentreIds)->get()->filter(fn ($i) => $i->isLowStock())->count();
        $openTicketsCount = MaintenanceTicket::whereIn('centre_id', $scopedCentreIds)->whereNotIn('status', ['verified_closed'])->count();

        // Today Daily Compliance Matrix per accessible centre
        $complianceRows = $centres->map(function (Centre $centre) use ($today) {
            $activeCount = $centre->active_admissions_count;
            $amCount = DailyRollCall::where('centre_id', $centre->id)->whereDate('roll_date', $today)->where('shift', 'morning')->count();
            $pmCount = DailyRollCall::where('centre_id', $centre->id)->whereDate('roll_date', $today)->where('shift', 'evening')->count();
            $sessionsCount = ProgramSession::where('centre_id', $centre->id)->whereDate('session_date', $today)->count();
            $mealsCount = DailyMealLog::where('centre_id', $centre->id)->whereDate('meal_date', $today)->count();
            $activeRxCount = Prescription::where('centre_id', $centre->id)->where('status', 'active')->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->count();
            $marTodayCount = MedicationAdministration::where('centre_id', $centre->id)->whereDate('scheduled_date', $today)->count();
            $handoverDone = DailyCentreHandover::where('centre_id', $centre->id)->whereDate('log_date', $today)->exists();

            return [
                'centre' => $centre,
                'active_count' => $activeCount,
                'am_done' => $activeCount > 0 ? $amCount >= $activeCount : $amCount > 0,
                'am_count' => $amCount,
                'pm_done' => $activeCount > 0 ? $pmCount >= $activeCount : $pmCount > 0,
                'pm_count' => $pmCount,
                'sessions_count' => $sessionsCount,
                'meals_count' => $mealsCount,
                'mar_done' => $activeRxCount === 0 || $marTodayCount > 0,
                'mar_count' => $marTodayCount,
                'handover_done' => $handoverDone,
            ];
        });

        $criticalIncidents = BehaviorIncident::query()
            ->with(['client', 'centre', 'reporter'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->orderByDesc('occurred_at')
            ->limit(6)
            ->get();

        $notifications = $user->systemNotifications()
            ->whereNull('read_at')
            ->latest()
            ->limit(8)
            ->get();

        $activeResidents = Admission::query()
            ->with(['client.latestAssessment', 'client.latestTreatmentPlan', 'centre', 'bed'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->latest('admitted_at')
            ->limit(8)
            ->get();

        $missingItpAdmissions = Admission::query()
            ->with(['client', 'centre', 'bed'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->whereDoesntHave('client.treatmentPlans')
            ->orderBy('admitted_at')
            ->limit(6)
            ->get();

        $highRiskAssessments = ClientAssessment::query()
            ->with(['client', 'admission.centre'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where(function ($q) {
                $q->where('suicide_risk_level', 'high_urgent')
                    ->orWhereIn('withdrawal_risk_level', ['high', 'severe']);
            })
            ->latest('updated_at')
            ->limit(5)
            ->get();

        // Quick-action strip is meaningful for single-centre staff (or when a global user has
        // explicitly picked a centre). For "All Centres" HQ views the compliance matrix covers all.
        $selectedCentre = session('active_centre_id');
        $focusRow = null;
        if (! $user->isGlobalRole() || is_numeric($selectedCentre)) {
            $primaryFocusCentreId = $scope->activeFormCentreId($user);
            $focusRow = $complianceRows->firstWhere('centre.id', $primaryFocusCentreId) ?? $complianceRows->first();
        }

        return view('dashboard.index', compact(
            'user',
            'centres',
            'activeResidentsCount',
            'totalBedsCount',
            'availableBedsCount',
            'occupancyPercent',
            'opdTodayCount',
            'doctorPushedCount',
            'pendingApprovalsCount',
            'pendingShiftVerificationsCount',
            'todayCollections',
            'arrearsBalance',
            'overdueAdvances',
            'lowStockCount',
            'openTicketsCount',
            'complianceRows',
            'criticalIncidents',
            'notifications',
            'activeResidents',
            'missingItpAdmissions',
            'highRiskAssessments',
            'focusRow',
        ));
    }

    public function markNotificationRead(SystemNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === Auth::id(), 403);
        $notification->update(['read_at' => now()]);

        return back();
    }
}
