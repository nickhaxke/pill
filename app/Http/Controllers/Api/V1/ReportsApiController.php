<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Centre;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\InventoryItem;
use App\Services\AuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportsApiController extends Controller
{
    public function hub(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $centreIds = $user->accessibleCentreIds();

        $activeResidents = empty($centreIds)
            ? 0
            : Admission::whereIn('centre_id', $centreIds)->where('admission_status', 'active')->count();
        $totalAdmissions = empty($centreIds)
            ? 0
            : Admission::whereIn('centre_id', $centreIds)->count();
        $totalInvoiced = empty($centreIds)
            ? 0.0
            : (float) ClientInvoice::whereIn('centre_id', $centreIds)->whereNotIn('status', ['voided', 'waived'])->sum('net_total');
        $totalCollected = empty($centreIds)
            ? 0.0
            : (float) ClientPayment::whereIn('centre_id', $centreIds)->whereNull('reversed_payment_id')->sum('amount');
        $stockItems = empty($centreIds)
            ? collect()
            : InventoryItem::whereIn('centre_id', $centreIds)->where('is_active', true)->get();

        $canFinance = $authz->hasAnyPermission($user, ['finance.billing', 'finance.approve', 'reports.executive']);
        $canClinical = $authz->canViewClinicalChart($user);
        $canInventory = $authz->hasAnyPermission($user, ['inventory.manage', 'operations.write', 'reports.executive']);
        $canExec = $authz->hasAnyPermission($user, ['reports.executive', 'finance.approve']);

        $allReports = [
            ['code' => 'RPT-01', 'category' => 'Operations', 'title' => 'Daily Centre Occupancy & Bed Census', 'allowed' => true, 'url' => url('/reports/hub')],
            ['code' => 'RPT-02', 'category' => 'Operations', 'title' => 'Daily Roll Call & Attendance Summary', 'allowed' => true, 'url' => url('/reports/hub')],
            ['code' => 'RPT-03', 'category' => 'Operations', 'title' => 'Shift Handover & Compliance Log', 'allowed' => true, 'url' => url('/reports/hub')],
            ['code' => 'RPT-04', 'category' => 'Operations', 'title' => 'Kitchen Meal Service & Headcount Report', 'allowed' => true, 'url' => url('/reports/hub')],
            ['code' => 'RPT-05', 'category' => 'Operations', 'title' => 'Behavior Incidents & Safety Escalations', 'allowed' => true, 'url' => url('/reports/hub')],
            ['code' => 'RPT-06', 'category' => 'Operations', 'title' => 'Reception Inquiries & Conversion Funnel', 'allowed' => true, 'url' => url('/reception/reports')],
            ['code' => 'RPT-07', 'category' => 'Clinical', 'title' => 'Doctor Consultations & Section R Clearances', 'allowed' => $canClinical, 'url' => url('/reports/hub')],
            ['code' => 'RPT-08', 'category' => 'Clinical', 'title' => 'Nursing Vitals & Abnormal Alerts Log', 'allowed' => $canClinical, 'url' => url('/reports/hub')],
            ['code' => 'RPT-09', 'category' => 'Clinical', 'title' => 'Medication Administration (MAR) Audit', 'allowed' => $canClinical, 'url' => url('/reports/hub')],
            ['code' => 'RPT-10', 'category' => 'Clinical', 'title' => 'Therapy & Counselling Session Progress', 'allowed' => $canClinical, 'url' => url('/reports/hub')],
            ['code' => 'RPT-11', 'category' => 'Finance', 'title' => 'Daily Cashier Collections & Shift Reconciliation', 'allowed' => $canFinance, 'url' => url('/reports/hub')],
            ['code' => 'RPT-12', 'category' => 'Finance', 'title' => 'Client Debtors & Aging Receivables (CSV)', 'allowed' => $canFinance, 'url' => url('/reports/hub/export/RPT-12')],
            ['code' => 'RPT-13', 'category' => 'Finance', 'title' => 'Monthly Revenue by Centre & Payer Mode', 'allowed' => $canFinance, 'url' => url('/reports/hub')],
            ['code' => 'RPT-14', 'category' => 'Finance', 'title' => 'Bill Adjustments, Discounts & Waivers Audit', 'allowed' => $canFinance, 'url' => url('/reports/hub')],
            ['code' => 'RPT-15', 'category' => 'Inventory', 'title' => '4-Store Stock Valuation & Balances', 'allowed' => $canInventory, 'url' => url('/reports/hub')],
            ['code' => 'RPT-16', 'category' => 'Inventory', 'title' => 'Low Stock & Reorder Alert Register (CSV)', 'allowed' => $canInventory, 'url' => url('/reports/hub/export/RPT-16')],
            ['code' => 'RPT-17', 'category' => 'Inventory', 'title' => 'Stock Movements & Expiry Audit', 'allowed' => $canInventory, 'url' => url('/reports/hub')],
            ['code' => 'RPT-18', 'category' => 'Executive', 'title' => 'Maintenance Tickets & Asset Health', 'allowed' => $canExec, 'url' => url('/reports/hub')],
            ['code' => 'RPT-19', 'category' => 'Executive', 'title' => 'Expense Requisitions & Disbursements (CSV)', 'allowed' => $canExec, 'url' => url('/reports/hub/export/RPT-19')],
            ['code' => 'RPT-20', 'category' => 'Executive', 'title' => 'DCEA National Substance & Admissions Report (CSV)', 'allowed' => $canExec, 'url' => url('/reports/hub/export/RPT-20')],
        ];

        $visibleReports = array_values(array_filter($allReports, fn ($r) => $r['allowed']));

        return response()->json([
            'ok' => true,
            'kpis' => [
                'centres_count' => Centre::whereIn('id', $centreIds)->count(),
                'active_residents' => $activeResidents,
                'total_admissions' => $totalAdmissions,
                'total_invoiced' => round($totalInvoiced, 2),
                'total_collected' => round($totalCollected, 2),
                'arrears_balance' => round(max(0.0, $totalInvoiced - $totalCollected), 2),
                'low_stock_count' => $stockItems->filter(fn (InventoryItem $i) => $i->isLowStock())->count(),
            ],
            'reports' => $visibleReports,
        ]);
    }
}
