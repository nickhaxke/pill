<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\BehaviorIncident;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\ClinicalLabRecord;
use App\Models\DailyMealLog;
use App\Models\DailyRollCall;
use App\Models\ExpenseRequisition;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceTicket;
use App\Models\MedicationAdministration;
use App\Models\TherapySession;
use App\Services\CentreScopeService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportHubController extends Controller
{
    public function index(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        $role = $user->roleEnum();
        $scopedIds = $scope->activeScopeCentreIds($user);
        $today = today()->toDateString();

        // Real aggregated snapshots for all 20 official reports
        $centres = Centre::whereIn('id', $scopedIds)->withCount('activeAdmissions')->get();
        $clients = Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))->orderBy('full_name')->get();
        $firstClient = $clients->first();

        $totalInvoiced = (float) ClientInvoice::whereIn('centre_id', $scopedIds)->whereNotIn('status', ['voided', 'waived'])->sum('net_total');
        $totalCollected = (float) ClientPayment::whereIn('centre_id', $scopedIds)->sum('amount');
        $arrearsBalance = max(0.0, $totalInvoiced - $totalCollected);

        $stockItems = InventoryItem::whereIn('centre_id', $scopedIds)->get();
        $totalStockValue = $stockItems->sum(fn ($i) => $i->stockValue());
        $lowStockCount = $stockItems->filter(fn ($i) => $i->isLowStock())->count();

        $totalDisbursed = (float) ExpenseRequisition::whereIn('centre_id', $scopedIds)->whereHas('disbursement')->get()->sum(fn ($r) => (float) $r->disbursement->disbursed_amount);
        $totalRetiredSpent = (float) ExpenseRequisition::whereIn('centre_id', $scopedIds)->whereHas('disbursement.retirement')->get()->sum(fn ($r) => (float) $r->disbursement->retirement->actual_spent);

        $dceaStats = [
            'total_admissions' => Admission::whereIn('centre_id', $scopedIds)->count(),
            'active_residents' => Admission::whereIn('centre_id', $scopedIds)->where('admission_status', 'active')->count(),
            'graduated' => Admission::whereIn('centre_id', $scopedIds)->where('discharge_type', 'graduated')->count(),
            'male_count' => Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))->where('gender', 'Male')->count(),
            'female_count' => Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))->where('gender', 'Female')->count(),
            'substances' => Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))
                ->selectRaw('primary_substance, count(*) as total')
                ->groupBy('primary_substance')
                ->pluck('total', 'primary_substance'),
        ];

        $catalogue = $this->buildCatalogue($role, $firstClient?->id);

        return view('reports.hub', compact(
            'catalogue',
            'centres',
            'clients',
            'firstClient',
            'totalInvoiced',
            'totalCollected',
            'arrearsBalance',
            'totalStockValue',
            'lowStockCount',
            'totalDisbursed',
            'totalRetiredSpent',
            'dceaStats',
            'today',
        ));
    }

    public function show(Request $request, string $code, CentreScopeService $scope): View
    {
        $user = $request->user();
        $role = $user->roleEnum();
        $scopedIds = $scope->activeScopeCentreIds($user);
        $code = strtoupper($code);

        // Enforce strict privacy boundaries by report category
        if (in_array($code, ['RPT-08', 'RPT-09', 'RPT-10'], true)) {
            abort_unless($role->canViewClinicalLabAndDoctorTab(), 403, 'Clinical reports are restricted.');
        }
        if (in_array($code, ['RPT-11', 'RPT-12', 'RPT-13', 'RPT-14'], true)) {
            abort_unless($role->canManageBilling(), 403, 'Billing & revenue reports are restricted.');
        }
        if ($code === 'RPT-20') {
            abort_unless($role->canApproveBillingAdjustments(), 403, 'Executive DCEA summary is restricted to Manager & Top Director.');
        }

        $payload = match ($code) {
            'RPT-02', 'RPT-03' => Admission::with(['client', 'centre', 'bed', 'belongings'])->whereIn('centre_id', $scopedIds)->latest('id')->get(),
            'RPT-04', 'RPT-05' => Centre::whereIn('id', $scopedIds)->withCount('activeAdmissions')->get(),
            'RPT-06' => DailyRollCall::with(['client', 'centre', 'recorder'])->whereIn('centre_id', $scopedIds)->latest('roll_date')->limit(100)->get(),
            'RPT-07' => BehaviorIncident::with(['client', 'centre', 'reporter'])->whereIn('centre_id', $scopedIds)->latest('occurred_at')->limit(100)->get(),
            'RPT-08' => MedicationAdministration::with(['client', 'prescription', 'nurse'])->whereIn('centre_id', $scopedIds)->latest('administered_at')->limit(100)->get(),
            'RPT-09' => ClinicalLabRecord::with(['client', 'uploader'])->whereIn('centre_id', $scopedIds)->latest('tested_at')->limit(100)->get(),
            'RPT-10' => TherapySession::with(['client', 'centre', 'psychologist'])->whereIn('centre_id', $scopedIds)->latest('session_date')->limit(100)->get(),
            'RPT-11' => ClientInvoice::with(['client', 'centre', 'payments'])->whereIn('centre_id', $scopedIds)->latest('id')->get(),
            'RPT-12' => ClientInvoice::with(['client', 'centre', 'payments'])
                ->whereIn('centre_id', $scopedIds)
                ->whereNotIn('status', ['voided', 'waived', 'paid'])
                ->latest('id')
                ->get()
                ->filter(fn (ClientInvoice $inv): bool => $inv->balanceDue() > 0)
                ->values(),
            'RPT-13' => CashierShift::with(['centre', 'cashier', 'verifier'])
                ->where(function ($q) use ($scopedIds, $role) {
                    $q->whereIn('centre_id', $scopedIds);
                    if ($role->isGlobal()) {
                        $q->orWhereNull('centre_id');
                    }
                })
                ->latest('id')
                ->get(),
            'RPT-14' => BillAdjustment::with(['client', 'invoice.centre', 'requester', 'approver'])
                ->whereHas('invoice', fn ($q) => $q->whereIn('centre_id', $scopedIds))
                ->latest('id')
                ->get(),
            'RPT-15' => DailyMealLog::with(['centre', 'logger'])->whereIn('centre_id', $scopedIds)->latest('meal_date')->limit(100)->get(),
            'RPT-16' => InventoryItem::with(['centre', 'batches'])->whereIn('centre_id', $scopedIds)->orderBy('store_category')->get(),
            'RPT-17' => InventoryMovement::with(['item', 'centre', 'recorder'])->whereIn('centre_id', $scopedIds)->latest('moved_at')->limit(100)->get(),
            'RPT-18' => MaintenanceTicket::with(['centre', 'asset', 'reporter'])->whereIn('centre_id', $scopedIds)->latest('id')->get(),
            'RPT-19' => ExpenseRequisition::with(['centre', 'requester', 'disbursement.retirement'])->whereIn('centre_id', $scopedIds)->latest('id')->get(),
            'RPT-20' => [
                'centres' => Centre::whereIn('id', $scopedIds)->withCount('activeAdmissions')->get(),
                'admissions' => Admission::with('client')->whereIn('centre_id', $scopedIds)->get(),
                'male_count' => Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))->where('gender', 'Male')->count(),
                'female_count' => Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))->where('gender', 'Female')->count(),
                'substances' => Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))
                    ->selectRaw('primary_substance, count(*) as total')
                    ->groupBy('primary_substance')
                    ->orderByDesc('total')
                    ->pluck('total', 'primary_substance'),
                'revenue' => (float) ClientPayment::whereIn('centre_id', $scopedIds)->sum('amount'),
                'expenses' => (float) ExpenseRequisition::whereIn('centre_id', $scopedIds)->whereIn('status', ['disbursed', 'retired_pending_verify', 'closed'])->sum('approved_total'),
            ],
            default => abort(404),
        };

        return view('reports.show', compact('code', 'payload'));
    }

    public function exportCsv(Request $request, string $code, CentreScopeService $scope): StreamedResponse
    {
        $user = $request->user();
        $role = $user->roleEnum();
        $scopedIds = $scope->activeScopeCentreIds($user);
        $code = strtoupper($code);

        if (in_array($code, ['RPT-08', 'RPT-09', 'RPT-10'], true)) {
            abort_unless($role->canViewClinicalLabAndDoctorTab(), 403, 'Clinical CSV exports are restricted.');
        }
        if (in_array($code, ['RPT-11', 'RPT-12', 'RPT-13', 'RPT-14'], true)) {
            abort_unless($role->canManageBilling(), 403, 'Billing CSV exports are restricted.');
        }
        if ($code === 'RPT-19') {
            abort_unless($role->canManageBilling() || $role === UserRole::AssistantSupervisor, 403, 'Requisition CSV exports are restricted.');
        }
        if ($code === 'RPT-20') {
            abort_unless($role->canApproveBillingAdjustments(), 403, 'DCEA CSV exports are restricted.');
        }

        return response()->streamDownload(function () use ($code, $scopedIds) {
            $out = fopen('php://output', 'w');
            if ($code === 'RPT-12') {
                fputcsv($out, ['Invoice No', 'Client Code', 'Client Name', 'Centre', 'Due Date', 'Net Total (TZS)', 'Paid (TZS)', 'Balance Due (TZS)', 'Status']);
                $overdueInvoices = ClientInvoice::with(['client', 'centre'])
                    ->whereIn('centre_id', $scopedIds)
                    ->whereNotIn('status', ['voided', 'waived', 'paid'])
                    ->get()
                    ->filter(fn (ClientInvoice $inv): bool => $inv->balanceDue() > 0);
                foreach ($overdueInvoices as $inv) {
                    fputcsv($out, [
                        $inv->invoice_no,
                        $inv->client?->client_code,
                        $inv->client?->full_name,
                        $inv->centre?->name,
                        $inv->due_date?->format('Y-m-d'),
                        $inv->net_total,
                        $inv->amount_paid,
                        $inv->balanceDue(),
                        $inv->status,
                    ]);
                }
            } elseif ($code === 'RPT-16') {
                fputcsv($out, ['SKU', 'Centre', 'Store Category', 'Item Name', 'Unit', 'Current Stock', 'Reorder Level', 'Unit Cost', 'Valuation (TZS)']);
                foreach (InventoryItem::with('centre')->whereIn('centre_id', $scopedIds)->get() as $it) {
                    fputcsv($out, [$it->sku, $it->centre?->name, $it->store_category, $it->item_name, $it->unit, $it->current_stock, $it->reorder_level, $it->unit_avg_cost, $it->stockValue()]);
                }
            } elseif ($code === 'RPT-19') {
                fputcsv($out, ['Req No', 'Centre', 'Category', 'Title', 'Status', 'Disbursed (TZS)', 'Actual Spent (TZS)', 'Change Returned (TZS)']);
                foreach (ExpenseRequisition::with(['centre', 'disbursement.retirement'])->whereIn('centre_id', $scopedIds)->get() as $r) {
                    fputcsv($out, [$r->req_no, $r->centre?->name, $r->category, $r->title, $r->status, $r->disbursement?->disbursed_amount ?? 0, $r->disbursement?->retirement?->actual_spent ?? 0, $r->disbursement?->retirement?->change_returned ?? 0]);
                }
            } elseif ($code === 'RPT-20') {
                fputcsv($out, ['Section', 'Code / Key', 'Label', 'Region / Detail', 'Count / Value', 'Capacity / Extra']);
                foreach (Centre::whereIn('id', $scopedIds)->withCount('activeAdmissions')->get() as $c) {
                    fputcsv($out, ['CENTRE', $c->code, $c->name, $c->region, $c->active_admissions_count, $c->bed_capacity]);
                }
                $male = Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))->where('gender', 'Male')->count();
                $female = Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))->where('gender', 'Female')->count();
                fputcsv($out, ['GENDER', 'M', 'Male Clients', '', $male, '']);
                fputcsv($out, ['GENDER', 'F', 'Female Clients', '', $female, '']);
                $substances = Client::whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $scopedIds))
                    ->selectRaw('primary_substance, count(*) as total')
                    ->groupBy('primary_substance')
                    ->pluck('total', 'primary_substance');
                foreach ($substances as $sub => $cnt) {
                    fputcsv($out, ['SUBSTANCE', strtoupper((string) $sub), (string) $sub, 'Primary Substance', $cnt, '']);
                }
                $rev = (float) ClientPayment::whereIn('centre_id', $scopedIds)->sum('amount');
                $exp = (float) ExpenseRequisition::whereIn('centre_id', $scopedIds)->whereIn('status', ['disbursed', 'retired_pending_verify', 'closed'])->sum('approved_total');
                fputcsv($out, ['FINANCE', 'REV', 'Collected Revenue (TZS)', '', $rev, '']);
                fputcsv($out, ['FINANCE', 'EXP', 'Approved Ops Expenses (TZS)', '', $exp, '']);
            } else {
                fputcsv($out, ['Centre Code', 'Centre Name', 'Region', 'Active Residents', 'Bed Capacity']);
                foreach (Centre::whereIn('id', $scopedIds)->withCount('activeAdmissions')->get() as $c) {
                    fputcsv($out, [$c->code, $c->name, $c->region, $c->active_admissions_count, $c->bed_capacity]);
                }
            }
            fclose($out);
        }, strtolower($code).'-'.now()->format('Ymd').'.csv');
    }

    public function clientStatement(Request $request, Client $client, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageBilling(), 403, 'Client financial statements are restricted.');

        $scopedIds = $scope->activeScopeCentreIds($user);
        $hasAccess = $client->admissions()->whereIn('centre_id', $scopedIds)->exists()
            || $client->opdConsultations()->whereIn('centre_id', $scopedIds)->exists()
            || $client->invoices()->whereIn('centre_id', $scopedIds)->exists();
        abort_unless($hasAccess, 403, 'Client is outside your centre scope.');

        $client->load([
            'guardians',
            'invoices' => fn ($q) => $q->with(['centre', 'payments.receiver', 'items'])->orderBy('id'),
            'admissions.centre',
            'admissions.bed',
            'admissions.billingAgreement',
        ]);

        $admission = $client->activeAdmission ?? $client->latestAdmission;

        return view('reports.client-document', [
            'docType' => 'statement',
            'code' => 'RPT-11',
            'client' => $client,
            'admission' => $admission,
        ]);
    }

    public function clientIntakeSheet(Request $request, Admission $admission, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->roleEnum() !== UserRole::Cook, 403);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $admission->load([
            'client.guardians',
            'centre',
            'bed',
            'belongings',
            'admittedByUser',
            'billingAgreement',
        ]);

        return view('reports.client-document', [
            'docType' => 'intake',
            'code' => 'RPT-02',
            'client' => $admission->client,
            'admission' => $admission,
        ]);
    }

    public function clientClearanceCert(Request $request, Admission $admission, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->roleEnum() !== UserRole::Cook, 403);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $admission->load([
            'client.guardians',
            'centre',
            'bed',
            'belongings',
            'admittedByUser',
            'billingAgreement',
        ]);

        return view('reports.client-document', [
            'docType' => 'clearance',
            'code' => 'RPT-03',
            'client' => $admission->client,
            'admission' => $admission,
        ]);
    }

    private function buildCatalogue(UserRole $role, ?int $sampleClientId): array
    {
        $all = [
            ['code' => 'RPT-01', 'cat' => '1. Client & Guardian', 'title' => 'Unified Client Master Progress Report (Faili la Mzazi)', 'allowed' => $role->canDispatchParentReports(), 'url' => $sampleClientId ? route('reports.parent', $sampleClientId) : route('clients.index')],
            ['code' => 'RPT-02', 'cat' => '1. Client & Guardian', 'title' => 'Client Intake & Belongings Custody Sheet', 'allowed' => $role !== UserRole::Cook],
            ['code' => 'RPT-03', 'cat' => '1. Client & Guardian', 'title' => 'Graduation & Discharge Clearance Certificate', 'allowed' => $role !== UserRole::Cook],
            ['code' => 'RPT-04', 'cat' => '2. Daily Centre Operations', 'title' => 'Daily Centre Operations Digest (WhatsApp Replacement)', 'allowed' => $role !== UserRole::Cook],
            ['code' => 'RPT-05', 'cat' => '2. Daily Centre Operations', 'title' => 'Multi-Centre Daily Compliance Scorecard', 'allowed' => $role->isGlobal() || $role === UserRole::HeadSupervisor],
            ['code' => 'RPT-06', 'cat' => '2. Daily Centre Operations', 'title' => 'Roll Call Attendance & Absence Alert Log', 'allowed' => $role !== UserRole::Cook],
            ['code' => 'RPT-07', 'cat' => '2. Daily Centre Operations', 'title' => 'Behavior, Incidents & Milestones Report', 'allowed' => $role !== UserRole::Cook],
            ['code' => 'RPT-08', 'cat' => '3. Clinical & Psychosocial', 'title' => 'Nurse Medication Administration Report (MAR)', 'allowed' => $role->canViewClinicalLabAndDoctorTab()],
            ['code' => 'RPT-09', 'cat' => '3. Clinical & Psychosocial', 'title' => 'Doctor Clinical & Hospital Screening Register', 'allowed' => $role->canViewClinicalLabAndDoctorTab()],
            ['code' => 'RPT-10', 'cat' => '3. Clinical & Psychosocial', 'title' => 'Psychologist Caseload & Relapse Risk Report', 'allowed' => $role->canViewClinicalLabAndDoctorTab()],
            ['code' => 'RPT-11', 'cat' => '4. Client Billing & Revenue', 'title' => 'Client Financial Statement, Official Invoice & Receipt', 'allowed' => $role->canManageBilling()],
            ['code' => 'RPT-12', 'cat' => '4. Client Billing & Revenue', 'title' => 'Fee Arrears & Overdue Balances Report', 'allowed' => $role->canManageBilling(), 'csv' => true],
            ['code' => 'RPT-13', 'cat' => '4. Client Billing & Revenue', 'title' => 'Daily Cashier Shift & Collections Summary', 'allowed' => $role->canManageBilling()],
            ['code' => 'RPT-14', 'cat' => '4. Client Billing & Revenue', 'title' => 'Sponsorships, Waivers & Bill Adjustments Audit', 'allowed' => $role->canApproveBillingAdjustments()],
            ['code' => 'RPT-15', 'cat' => '5. Kitchen, Stock & Marejesho', 'title' => 'Kitchen Daily Meals & Food Consumption Report', 'allowed' => $role->canManageKitchen()],
            ['code' => 'RPT-16', 'cat' => '5. Kitchen, Stock & Marejesho', 'title' => 'Multi-Store Stock Balance, Valuation & Reorder Report', 'allowed' => true, 'csv' => true],
            ['code' => 'RPT-17', 'cat' => '5. Kitchen, Stock & Marejesho', 'title' => 'Stock Movement (Bin Card), Expiry & Physical Audit Variance', 'allowed' => true],
            ['code' => 'RPT-18', 'cat' => '5. Kitchen, Stock & Marejesho', 'title' => 'Facility Maintenance & Asset Condition Report', 'allowed' => $role !== UserRole::Cook],
            ['code' => 'RPT-19', 'cat' => '5. Kitchen, Stock & Marejesho', 'title' => 'Expense Requisitions & Petty Cash Retirement (Marejesho)', 'allowed' => $role->canManageBilling() || $role === UserRole::AssistantSupervisor, 'csv' => true],
            ['code' => 'RPT-20', 'cat' => '6. Executive & DCEA Statutory', 'title' => 'Executive & DCEA Statutory Impact Summary', 'allowed' => $role->canApproveBillingAdjustments(), 'csv' => true],
        ];

        return array_values(array_filter($all, fn ($r) => $r['allowed']));
    }
}
