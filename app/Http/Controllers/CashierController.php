<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\Client;
use App\Models\ClientCautionDeposit;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\PaymentRefund;
use App\Models\ServiceTariff;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\CashierService;
use App\Services\CentreScopeService;
use App\Services\CompanyProfileService;
use App\Services\ResidentialIntakeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashierController extends Controller
{
    private function currency(): string
    {
        return AppSetting::getVal('default_currency', 'TZS') ?: 'TZS';
    }

    /**
     * Cashier Screen A — Cashier Dashboard (/cashier)
     * Strictly separates Institutional Revenue vs. Refundable Caution Deposit Liabilities.
     */
    public function dashboard(Request $request, CentreScopeService $scope, CashierService $cashierSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $activeShift = $cashierSvc->activeShiftFor($user);
        $today = today()->toDateString();
        $currency = $this->currency();

        // Today's verified revenue collections (ClientPayment — excludes Caution Deposits!)
        $todayPayments = ClientPayment::query()
            ->with(['invoice.items'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereDate('paid_at', $today)
            ->get();

        $totalRevenueToday = (float) $todayPayments->sum('amount');
        $cashRevenueToday = (float) $todayPayments->where('payment_method', 'cash')->sum('amount');
        $nonCashRevenueToday = (float) $todayPayments->where('payment_method', '!=', 'cash')->sum('amount');

        // Categorize today's billed items (residential admission vs monthly vs other)
        $admissionChargesToday = 0.0;
        $monthlyChargesToday = 0.0;
        $otherChargesToday = 0.0;
        foreach ($todayPayments as $pmt) {
            $srcTypes = $pmt->invoice?->items?->pluck('source_type')->all() ?? [];
            if (in_array('admission_kit', $srcTypes, true)) {
                $admissionChargesToday += (float) $pmt->amount;
            } elseif (in_array('admission_cycle', $srcTypes, true) || in_array('residential_stay', $srcTypes, true)) {
                $monthlyChargesToday += (float) $pmt->amount;
            } else {
                $otherChargesToday += (float) $pmt->amount;
            }
        }

        // Separate Refundable Caution Deposit Liabilities (NEVER mixed with revenue!)
        $depositsReceivedToday = (float) ClientCautionDeposit::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereDate('received_at', $today)
            ->sum('held_amount');
        $depositsRefundedToday = (float) ClientCautionDeposit::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('status', 'refunded')
            ->whereDate('action_executed_at', $today)
            ->sum('refunded_amount');
        $totalLiabilitiesHeld = (float) ClientCautionDeposit::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereIn('status', ['held', 'refund_requested', 'refund_approved', 'forfeiture_requested'])
            ->get()
            ->sum(fn (ClientCautionDeposit $d) => (float) $d->currentHeldBalance());

        $refundsExecutedToday = (float) PaymentRefund::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('status', 'executed')
            ->whereDate('executed_at', $today)
            ->sum('amount');

        $search = trim((string) $request->input('q', ''));
        $debtFilter = in_array((string) $request->input('filter'), ['all', 'not_invoiced', 'current', 'overdue_30', 'overdue_60', 'payment_plan'], true)
            ? (string) $request->input('filter')
            : 'all';

        // Show ALL registered/active intakes that are unpaid or not yet invoiced (from Reception onward, even if already admitted!)
        $approvedIntakesAwaitingFinance = AdmissionIntake::query()
            ->with(['client:id,client_code,full_name,phone', 'centre:id,code,name', 'admission.bed', 'billingAgreement.invoices.items', 'cautionDeposit'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotIn('intake_stage', [
                AdmissionIntake::STAGE_EXTERNAL_REFERRAL,
                AdmissionIntake::STAGE_NOT_APPROVED,
                AdmissionIntake::STAGE_WITHDRAWN,
            ])
            ->where(function ($q) {
                $q->where('financial_clearance_status', '!=', 'fully_paid')
                    ->orWhereNull('financial_clearance_status');
            })
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('intake_ref', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like)->orWhere('phone', 'like', $like));
                });
            })
            ->orderByDesc('emergency_flag')
            ->latest('arrival_at')
            ->limit(25)
            ->get();

        // Also fetch open debtor invoices for active/admitted residents so Cashier sees every unpaid client in one place
        $allOpenDebtorInvoices = ClientInvoice::query()
            ->with(['client.activeAdmission.bed', 'centre:id,code,name', 'items', 'agreement.intake'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotIn('status', ['voided', 'waived', 'paid'])
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('invoice_no', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like)->orWhere('phone', 'like', $like));
                });
            })
            ->latest('id')
            ->limit(120)
            ->get()
            ->filter(fn (ClientInvoice $inv) => $inv->balanceDue() > 0)
            ->values();

        $todayDate = today();
        $agingStats = [
            'not_invoiced' => $approvedIntakesAwaitingFinance->filter(fn ($ai) => ! $ai->billingAgreement)->count(),
            'current' => 0,
            'overdue_30' => 0,
            'overdue_60' => 0,
            'payment_plan' => $approvedIntakesAwaitingFinance->filter(fn ($ai) => $ai->financial_clearance_status === 'approved_payment_plan')->count(),
            'overdue_amount' => 0.0,
        ];
        foreach ($allOpenDebtorInvoices as $inv) {
            $daysPast = ($inv->due_date && $inv->due_date->isPast()) ? (int) $inv->due_date->diffInDays($todayDate) : 0;
            if ($daysPast > 60) {
                $agingStats['overdue_60']++;
                $agingStats['overdue_amount'] += $inv->balanceDue();
            } elseif ($daysPast > 30) {
                $agingStats['overdue_30']++;
                $agingStats['overdue_amount'] += $inv->balanceDue();
            } else {
                $agingStats['current']++;
                if ($daysPast > 0) {
                    $agingStats['overdue_amount'] += $inv->balanceDue();
                }
            }
        }

        // Apply selected aging/status filter cleanly
        $openDebtorInvoices = $allOpenDebtorInvoices->filter(function (ClientInvoice $inv) use ($debtFilter, $todayDate) {
            if ($debtFilter === 'all') {
                return true;
            }
            if ($debtFilter === 'not_invoiced') {
                return false;
            }
            if ($debtFilter === 'payment_plan') {
                return $inv->agreement?->intake?->financial_clearance_status === 'approved_payment_plan';
            }
            $daysPast = ($inv->due_date && $inv->due_date->isPast()) ? (int) $inv->due_date->diffInDays($todayDate) : 0;

            return match ($debtFilter) {
                'current' => $daysPast <= 30,
                'overdue_30' => $daysPast > 30 && $daysPast <= 60,
                'overdue_60' => $daysPast > 60,
                default => true,
            };
        })->values();

        if ($debtFilter === 'not_invoiced') {
            $approvedIntakesAwaitingFinance = $approvedIntakesAwaitingFinance->filter(fn ($ai) => ! $ai->billingAgreement)->values();
        } elseif ($debtFilter === 'payment_plan') {
            $approvedIntakesAwaitingFinance = $approvedIntakesAwaitingFinance->filter(fn ($ai) => $ai->financial_clearance_status === 'approved_payment_plan')->values();
        } elseif (in_array($debtFilter, ['overdue_30', 'overdue_60'], true)) {
            $approvedIntakesAwaitingFinance = collect();
        }

        $outstandingReceivables = (float) ClientInvoice::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotIn('status', ['voided', 'waived', 'paid'])
            ->selectRaw('SUM(CASE WHEN net_total > amount_paid THEN net_total - amount_paid ELSE 0 END) as due')
            ->value('due');

        $pendingApprovedRefunds = PaymentRefund::query()
            ->with(['client:id,client_code,full_name', 'originalPayment:id,receipt_no'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('status', 'approved')
            ->latest('approved_at')
            ->limit(10)
            ->get();

        $summary = [
            'admission_charges_today' => $admissionChargesToday,
            'monthly_charges_today' => $monthlyChargesToday,
            'other_charges_today' => $otherChargesToday,
            'total_revenue_today' => $totalRevenueToday,
            'cash_collected_today' => $cashRevenueToday + (float) ClientCautionDeposit::whereIn('centre_id', $scopedCentreIds)->whereDate('received_at', $today)->where('payment_method', 'cash')->sum('held_amount'),
            'non_cash_collected_today' => $nonCashRevenueToday + (float) ClientCautionDeposit::whereIn('centre_id', $scopedCentreIds)->whereDate('received_at', $today)->where('payment_method', '!=', 'cash')->sum('held_amount'),
            'deposits_received_today' => $depositsReceivedToday,
            'deposits_refunded_today' => $depositsRefundedToday,
            'total_liabilities_held' => $totalLiabilitiesHeld,
            'refunds_executed_today' => $refundsExecutedToday,
            'outstanding_receivables' => $outstandingReceivables,
            'pending_finance_intakes' => $approvedIntakesAwaitingFinance->count(),
            'pending_shift_verifications' => CashierShift::whereIn('centre_id', $scopedCentreIds)->where('status', 'closed_pending_verify')->count(),
        ];

        $monthlyPreviewCount = Admission::whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->count();

        // Paginate open debtor invoices (20/page) to keep HTML payload crisp (<120 KB)
        $perPage = 20;
        $page = max(1, (int) $request->input('page', 1));
        $totalDebtorsFiltered = $openDebtorInvoices->count();
        $openDebtorInvoices = new LengthAwarePaginator(
            $openDebtorInvoices->forPage($page, $perPage)->values(),
            $totalDebtorsFiltered,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Chart #3: Payment Method Mix (MTD) + 7-Day Collections Bar (Pure SVG)
        $monthStart = today()->startOfMonth()->toDateString();
        $sevenStart = today()->subDays(6)->toDateString();
        $chartWindowStart = $sevenStart < $monthStart ? $sevenStart : $monthStart;
        $recentPayments = ClientPayment::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereDate('paid_at', '>=', $chartWindowStart)
            ->get(['paid_at', 'payment_method', 'amount']);

        $methodMix = ['cash' => 0.0, 'mobile' => 0.0, 'bank' => 0.0];
        $dailyTotals = [];
        foreach ($recentPayments as $rp) {
            $dStr = $rp->paid_at?->toDateString();
            $amt = (float) $rp->amount;
            if ($dStr !== null && $dStr >= $monthStart) {
                $m = strtolower((string) $rp->payment_method);
                if ($m === 'cash') {
                    $methodMix['cash'] += $amt;
                } elseif (str_contains($m, 'bank')) {
                    $methodMix['bank'] += $amt;
                } else {
                    $methodMix['mobile'] += $amt;
                }
            }
            if ($dStr !== null && $dStr >= $sevenStart) {
                $dailyTotals[$dStr] = ($dailyTotals[$dStr] ?? 0.0) + $amt;
            }
        }
        $paymentMixSegments = [
            ['label' => 'Cash', 'value' => $methodMix['cash'], 'display' => $currency.' '.number_format($methodMix['cash'], 0), 'color' => '#0D9488'],
            ['label' => 'Mobile Money', 'value' => $methodMix['mobile'], 'display' => $currency.' '.number_format($methodMix['mobile'], 0), 'color' => '#0F172A'],
            ['label' => 'Bank Transfer', 'value' => $methodMix['bank'], 'display' => $currency.' '.number_format($methodMix['bank'], 0), 'color' => '#D97706'],
        ];
        $collections7dBars = [];
        for ($i = 6; $i >= 0; $i--) {
            $dt = today()->subDays($i);
            $collections7dBars[] = [
                'label' => $dt->format('D'),
                'value' => round((float) ($dailyTotals[$dt->toDateString()] ?? 0.0), 0),
                'tone' => 'teal',
            ];
        }

        $confirmedPayment = session('confirmed_payment_id')
            ? ClientPayment::with(['client', 'centre', 'invoice.items', 'receiver', 'shift'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->find((int) session('confirmed_payment_id'))
            : null;

        return view('cashier.dashboard', compact(
            'currency',
            'accessibleCentres',
            'activeShift',
            'summary',
            'agingStats',
            'search',
            'debtFilter',
            'monthlyPreviewCount',
            'approvedIntakesAwaitingFinance',
            'openDebtorInvoices',
            'pendingApprovedRefunds',
            'confirmedPayment',
            'paymentMixSegments',
            'collections7dBars',
        ));
    }

    /**
     * Cashier Screen B — Shifts & Open Shift (/cashier/shifts)
     */
    public function shiftsIndex(Request $request, CentreScopeService $scope, CashierService $cashierSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['finance.billing', 'finance.approve']), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $activeShift = $cashierSvc->activeShiftFor($user);
        $currency = $this->currency();

        $shifts = CashierShift::query()
            ->with(['centre:id,code,name', 'cashier:id,name', 'verifier:id,name'])
            ->where(function ($q) use ($scopedCentreIds) {
                $q->whereIn('centre_id', $scopedCentreIds)->orWhereNull('centre_id');
            })
            ->latest('opened_at')
            ->paginate(20);

        return view('cashier.shifts', compact('currency', 'accessibleCentres', 'activeShift', 'shifts'));
    }

    public function openShift(Request $request, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'opening_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shift = $cashierSvc->openShift(
            $request->user(),
            (int) $data['centre_id'],
            (float) $data['opening_cash'],
            $data['opening_notes'] ?? null
        );

        return redirect()
            ->route('cashier.shifts.show', $shift)
            ->with('success', "Cashier shift {$shift->shift_no} opened cleanly.");
    }

    /**
     * Cashier Screen G — Shift Detail, Closing & Independent Reconciliation (/cashier/shifts/{shift})
     */
    public function showShift(Request $request, CashierShift $shift, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['finance.billing', 'finance.approve']), 403);
        if ($shift->centre_id) {
            $scope->assertCanAccessCentre($user, (int) $shift->centre_id);
        }

        $shift->load(['centre', 'cashier', 'verifier']);
        $payments = ClientPayment::query()
            ->with(['client:id,client_code,full_name', 'invoice:id,invoice_no'])
            ->where('cashier_shift_id', $shift->id)
            ->latest('paid_at')
            ->get();
        $deposits = ClientCautionDeposit::query()
            ->with(['client:id,client_code,full_name'])
            ->where('cashier_shift_id', $shift->id)
            ->latest('received_at')
            ->get();
        $refunds = PaymentRefund::query()
            ->with(['client:id,client_code,full_name', 'originalPayment:id,receipt_no'])
            ->where('cashier_shift_id', $shift->id)
            ->latest('executed_at')
            ->get();

        $currency = $this->currency();

        return view('cashier.shift-show', compact('currency', 'shift', 'payments', 'deposits', 'refunds'));
    }

    public function closeShift(Request $request, CashierShift $shift, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:500'],
            'handover_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $cashierSvc->closeShift(
            $request->user(),
            $shift,
            (float) $data['counted_cash'],
            $data['closing_notes'] ?? null,
            $data['handover_notes'] ?? null
        );

        return redirect()
            ->route('cashier.shifts.show', $shift)
            ->with('success', "Shift {$shift->shift_no} closed and submitted for independent Finance verification.");
    }

    public function verifyShift(Request $request, CashierShift $shift, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:verify,reject'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $cashierSvc->verifyOrRejectShift($request->user(), $shift, $data['decision'], $data['reason'] ?? null);

        return back()->with('success', $data['decision'] === 'verify'
            ? "Shift {$shift->shift_no} verified cleanly."
            : "Shift {$shift->shift_no} returned to cashier for controlled correction.");
    }

    /**
     * Cashier Screen C — Payment Collection (/cashier/payments/create)
     */
    public function createPayment(Request $request, CentreScopeService $scope, CashierService $cashierSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $activeShift = $cashierSvc->activeShiftFor($user);
        $currency = $this->currency();
        $search = trim((string) $request->input('q', ''));

        $selectedIntake = null;
        if ($request->filled('intake_id')) {
            $selectedIntake = AdmissionIntake::with(['client.primaryGuardian', 'client.activeAdmission.bed', 'centre', 'billingAgreement.invoices.items', 'billingAgreement.invoices.payments', 'cautionDeposit'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->find((int) $request->input('intake_id'));
        }

        $selectedClient = $selectedIntake?->client;
        if (! $selectedClient && $request->filled('client_id')) {
            $selectedClient = Client::with(['primaryGuardian', 'activeAdmission.bed', 'latestIntake.centre'])
                ->find((int) $request->input('client_id'));
            if ($selectedClient && ! $selectedIntake && $selectedClient->latestIntake && in_array((int) $selectedClient->latestIntake->centre_id, $scopedCentreIds, true)) {
                $selectedIntake = $selectedClient->latestIntake->load(['client.primaryGuardian', 'client.activeAdmission.bed', 'centre', 'billingAgreement.invoices.items', 'billingAgreement.invoices.payments', 'cautionDeposit']);
            }
        }

        $openInvoices = ClientInvoice::query()
            ->with(['client:id,client_code,full_name,phone', 'centre:id,code,name', 'agreement.intake', 'items', 'payments'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotIn('status', ['voided', 'waived', 'paid'])
            ->when($selectedClient, fn ($q) => $q->where('client_id', $selectedClient->id))
            ->when(! $selectedClient && $search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($cq) => $cq
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('client_code', 'like', "%{$search}%"))
                        ->orWhereHas('agreement.intake', fn ($iq) => $iq->where('intake_ref', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->limit(40)
            ->get()
            ->filter(fn (ClientInvoice $inv) => $inv->balanceDue() > 0)
            ->values();

        $clientPaidInvoices = $selectedClient
            ? ClientInvoice::query()
                ->with(['items', 'payments'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('client_id', $selectedClient->id)
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();

        $pendingIntakes = AdmissionIntake::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'billingAgreement', 'cautionDeposit'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotIn('intake_stage', [
                AdmissionIntake::STAGE_EXTERNAL_REFERRAL,
                AdmissionIntake::STAGE_NOT_APPROVED,
                AdmissionIntake::STAGE_WITHDRAWN,
            ])
            ->where(function ($q) {
                $q->where('financial_clearance_status', '!=', 'fully_paid')
                    ->orWhereNull('financial_clearance_status');
            })
            ->orderByDesc('emergency_flag')
            ->latest('arrival_at')
            ->limit(25)
            ->get();

        $selectedIntakeEstimates = null;
        if ($selectedIntake && $selectedIntake->centre) {
            $kitEst = ServiceTariff::resolveForCentre('TRF-KIT01', (int) $selectedIntake->centre_id, 100000);
            $stayEst = ServiceTariff::resolveForCentre($selectedIntake->centre->monthlyTariffCode(), (int) $selectedIntake->centre_id, $selectedIntake->centre->monthlyFallbackFee());
            $selectedIntakeEstimates = [
                'kit' => $kitEst['price'],
                'monthly' => $stayEst['price'],
                'tier' => strtoupper((string) $selectedIntake->centre->tier),
            ];
        }

        $activeTariffs = ServiceTariff::with('centreOverrides')
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('code')
            ->get();

        $focusCentreId = (int) ($selectedIntake?->centre_id ?? $selectedClient?->activeAdmission?->centre_id ?? $selectedClient?->currentCentreId() ?? ($scopedCentreIds[0] ?? 0));
        $tariffPrices = $activeTariffs->mapWithKeys(fn (ServiceTariff $t) => [$t->id => $t->priceForCentre($focusCentreId ?: null)])->all();

        $clientPayments = $selectedClient
            ? ClientPayment::query()
                ->with(['invoice:id,invoice_no', 'receiver:id,name'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->where('client_id', $selectedClient->id)
                ->latest('paid_at')
                ->limit(10)
                ->get()
            : collect();

        $clientAgreement = $selectedIntake?->billingAgreement
            ?? $selectedClient?->activeAdmission?->billingAgreement
            ?? $selectedClient?->latestAdmission?->billingAgreement;

        $pocketBalance = $selectedClient ? $selectedClient->pocketMoneyBalance() : 0.0;
        $recentPocketTxs = $selectedClient
            ? $selectedClient->pocketTransactions()->latest('id')->limit(6)->get()
            : collect();

        $confirmedPayment = session('confirmed_payment_id')
            ? ClientPayment::with(['client', 'centre', 'invoice.items', 'receiver', 'shift'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->find((int) session('confirmed_payment_id'))
            : null;

        return view('cashier.collect', compact(
            'currency',
            'activeShift',
            'search',
            'selectedClient',
            'selectedIntake',
            'selectedIntakeEstimates',
            'openInvoices',
            'clientPaidInvoices',
            'clientPayments',
            'clientAgreement',
            'pocketBalance',
            'recentPocketTxs',
            'pendingIntakes',
            'activeTariffs',
            'tariffPrices',
            'confirmedPayment',
        ));
    }

    /**
     * Official Printable A4 Institutional Invoice (/cashier/invoices/{invoice})
     */
    public function showInvoice(Request $request, ClientInvoice $invoice, CentreScopeService $scope, CompanyProfileService $profileSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $invoice->centre_id);

        $invoice->load([
            'client.primaryGuardian',
            'client.activeAdmission.bed',
            'centre',
            'items',
            'payments.receiver',
            'adjustments.requester',
            'adjustments.approver',
            'agreement.intake',
            'issuer',
        ]);

        $companyProfile = $profileSvc->get();
        $institutionName = $companyProfile['name'];
        $institutionPhone = $companyProfile['phone'];
        $institutionAddress = $companyProfile['address'];
        $paymentInstructions = $companyProfile['payment_instructions'];
        $currency = $companyProfile['currency'];

        return view('cashier.invoice-show', compact(
            'invoice',
            'companyProfile',
            'institutionName',
            'institutionPhone',
            'institutionAddress',
            'paymentInstructions',
            'currency',
        ));
    }

    /**
     * Download Official A4 Institutional Invoice PDF (/cashier/invoices/{invoice}/pdf)
     */
    public function downloadInvoicePdf(Request $request, ClientInvoice $invoice, CentreScopeService $scope, CompanyProfileService $profileSvc): Response
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $invoice->centre_id);

        $invoice->load([
            'client.primaryGuardian',
            'client.activeAdmission.bed',
            'centre',
            'items',
            'payments.receiver',
            'adjustments.requester',
            'adjustments.approver',
            'agreement.intake',
            'issuer',
        ]);

        $companyProfile = $profileSvc->get();
        $currency = $companyProfile['currency'];

        $pdf = Pdf::loadView('cashier.pdf.invoice-a4', compact('invoice', 'companyProfile', 'currency'))
            ->setPaper('a4', 'portrait');

        $safeNo = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $invoice->invoice_no) ?: 'INVOICE';

        return $pdf->download("Invoice-{$safeNo}.pdf");
    }

    /**
     * Quick Service Charge (Consultation, Lab, Medication, Kit, Stay, Damage Fee) directly inside Cashier
     */
    public function storeCharge(Request $request, Client $client, CentreScopeService $scope, BillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $centreId = $client->currentCentreId() ?? $scope->activeFormCentreId($user);
        $scope->assertCanAccessCentre($user, (int) $centreId);

        $data = $request->validate([
            'tariff_id' => ['nullable', 'integer', 'exists:service_tariffs,id'],
            'invoice_id' => ['nullable', 'integer', 'exists:client_invoices,id'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.5', 'max:365'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $tariff = ! empty($data['tariff_id']) ? ServiceTariff::find((int) $data['tariff_id']) : null;
        $targetInvoice = null;
        if (! empty($data['invoice_id'])) {
            $candidate = ClientInvoice::findOrFail((int) $data['invoice_id']);
            abort_unless((int) $candidate->client_id === (int) $client->id && (int) $candidate->centre_id === (int) $centreId, 403);
            if (! in_array($candidate->status, ['voided', 'waived', 'paid'], true)) {
                $targetInvoice = $candidate;
            }
        }

        $sourceType = match ($tariff?->category) {
            'consultation' => 'consultation',
            'lab_screening' => 'lab',
            'medication' => 'medication',
            'intake_kit' => 'admission_kit',
            'monthly_stay' => 'residential_stay',
            default => 'manual',
        };

        $item = $billing->postBillItem(
            $client,
            (int) $centreId,
            $data['description'],
            (float) $data['quantity'],
            (float) $data['unit_price'],
            $sourceType,
            null,
            $tariff,
            $targetInvoice
        );

        AuditLogger::record('cashier.charge_posted', $item, (int) $centreId, null, [
            'client_id' => $client->id,
            'invoice_id' => $item->invoice_id,
            'tariff_code' => $tariff?->code,
            'description' => $item->description,
            'line_total' => $item->line_total,
        ]);

        return back()->with('success', "Added '{$item->description}' ({$this->currency()} ".number_format((float) $item->line_total, 0).') to client invoice.');
    }

    public function storePayment(Request $request, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:client_invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,mpesa,mixx,airtel,bank'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'payer_name' => ['required', 'string', 'max:191'],
            'payer_relationship' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = ClientInvoice::findOrFail((int) $data['invoice_id']);
        $payment = $cashierSvc->recordInvoicePayment(
            $request->user(),
            $invoice,
            (float) $data['amount'],
            $data['payment_method'],
            $data['payer_name'],
            $data['reference_no'] ?? null,
            $data['payer_relationship'] ?? null,
            $data['notes'] ?? null
        );

        return back()
            ->with('success', "Payment confirmed — Receipt {$payment->receipt_no} received by {$request->user()->name}.")
            ->with('confirmed_payment_id', $payment->id);
    }

    public function setupIntakeBilling(Request $request, AdmissionIntake $intake, ResidentialIntakeService $intakeSvc): RedirectResponse
    {
        $data = $request->validate([
            'payer_mode' => ['required', 'in:family,partial_sponsor,full_sponsor'],
            'sponsor_name' => ['nullable', 'string', 'max:191'],
            'monthly_agreed_fee' => ['nullable', 'numeric', 'min:0'],
            'sponsor_monthly_share' => ['nullable', 'numeric', 'min:0'],
            'caution_money_amount' => ['nullable', 'numeric', 'min:0'],
            'agreement_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $intakeSvc->setupResidentialBilling($request->user(), $intake, $data);

        return redirect()
            ->route('cashier.payments.create', ['intake_id' => $intake->id])
            ->with('success', "Residential billing agreement & approved charges generated for {$intake->intake_ref}.");
    }

    public function applyClearanceException(Request $request, AdmissionIntake $intake, ResidentialIntakeService $intakeSvc): RedirectResponse
    {
        $data = $request->validate([
            'exception_type' => ['required', 'in:approved_payment_plan,fully_sponsored,formally_waived'],
            'reason' => ['required', 'string', 'max:500'],
            'credit_due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $intakeSvc->applyFinancialException(
            $request->user(),
            $intake,
            $data['exception_type'],
            $data['reason'],
            $data['credit_due_date'] ?? null
        );

        return back()->with('success', "Financial clearance updated for {$intake->intake_ref}.");
    }

    /**
     * Cashier requests a financial adjustment (discount/waiver/credit note).
     * Strictly pending until an independent finance.approve authority decides (zero self-approval).
     */
    public function requestAdjustment(Request $request, ClientInvoice $invoice, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $invoice->centre_id);

        $data = $request->validate([
            'adjustment_type' => ['required', 'in:discount,waiver,credit_note,void_reversal'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $adj = BillAdjustment::create([
            'invoice_id' => $invoice->id,
            'client_id' => $invoice->client_id,
            'adjustment_type' => $data['adjustment_type'],
            'amount' => (float) $data['amount'],
            'reason' => $data['reason'],
            'status' => 'pending',
            'requested_by' => $user->id,
        ]);

        AuditLogger::record('cashier.adjustment_requested', $adj, (int) $invoice->centre_id, null, [
            'invoice_no' => $invoice->invoice_no,
            'adjustment_type' => $adj->adjustment_type,
            'amount' => $adj->amount,
        ], $data['reason']);

        AlertService::notifyCentreByPermissions(
            (int) $invoice->centre_id,
            ['finance.approve'],
            'warning',
            'adjustment_requested',
            "Financial Adjustment Approval Needed: {$invoice->invoice_no}",
            "{$user->name} requested a {$adj->adjustment_type} of {$adj->amount} on {$invoice->invoice_no}.",
            route('approvals.index'),
            $user->id
        );

        return back()->with('success', 'Financial adjustment submitted for independent approval.');
    }

    /**
     * Cashier Screen D — Receipt Management (/cashier/receipts & /cashier/receipts/{payment})
     */
    public function receiptsIndex(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $search = trim((string) $request->input('q', ''));
        $currency = $this->currency();

        $receipts = ClientPayment::query()
            ->with(['client:id,client_code,full_name', 'invoice:id,invoice_no', 'centre:id,code,name', 'receiver:id,name'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('receipt_no', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', "%{$search}%")->orWhere('client_code', 'like', "%{$search}%"))
                        ->orWhereHas('invoice', fn ($iq) => $iq->where('invoice_no', 'like', "%{$search}%"));
                });
            })
            ->latest('paid_at')
            ->paginate(25)
            ->withQueryString();

        return view('cashier.receipts', compact('currency', 'receipts', 'search'));
    }

    public function showReceipt(Request $request, ClientPayment $payment, CentreScopeService $scope, CompanyProfileService $profileSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $payment->centre_id);

        $payment->load(['client.activeAdmission.bed', 'centre', 'invoice.items', 'receiver', 'shift']);
        $companyProfile = $profileSvc->get();
        $institutionName = $companyProfile['name'];
        $institutionPhone = $companyProfile['phone'];
        $institutionAddress = $companyProfile['address'];
        $currency = $companyProfile['currency'];

        return view('cashier.receipt-show', compact('payment', 'companyProfile', 'institutionName', 'institutionPhone', 'institutionAddress', 'currency'));
    }

    /**
     * Download Official Payment Receipt PDF in Thermal 80mm, Thermal 58mm, or Official A4 (/cashier/receipts/{payment}/pdf)
     */
    public function downloadReceiptPdf(Request $request, ClientPayment $payment, CentreScopeService $scope, CompanyProfileService $profileSvc): Response
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $payment->centre_id);

        $payment->load(['client.activeAdmission.bed', 'centre', 'invoice.items', 'receiver', 'shift']);
        $companyProfile = $profileSvc->get();
        $currency = $companyProfile['currency'];

        $format = in_array((string) $request->input('format'), ['thermal80', 'thermal58', 'a4'], true)
            ? (string) $request->input('format')
            : 'thermal80';

        $safeNo = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $payment->receipt_no) ?: 'RECEIPT';

        if ($format === 'a4') {
            $pdf = Pdf::loadView('cashier.pdf.receipt-a4', compact('payment', 'companyProfile', 'currency'))
                ->setPaper('a4', 'portrait');

            return $pdf->download("Receipt-{$safeNo}-A4.pdf");
        }

        $itemCount = $payment->invoice?->items?->count() ?? 0;
        $heightPt = max(460, 420 + ($itemCount * 22));
        $widthPt = $format === 'thermal58' ? 164.41 : 226.77;
        $tag = $format === 'thermal58' ? '58mm' : '80mm';

        $pdf = Pdf::loadView('cashier.pdf.receipt-thermal', compact('payment', 'companyProfile', 'currency', 'format'))
            ->setPaper([0, 0, $widthPt, $heightPt], 'portrait');

        return $pdf->download("Receipt-{$safeNo}-{$tag}.pdf");
    }

    public function reprintReceipt(Request $request, ClientPayment $payment, CashierService $cashierSvc): RedirectResponse
    {
        $cashierSvc->recordReceiptReprint($request->user(), $payment);

        return redirect()
            ->route('cashier.receipts.show', ['payment' => $payment->id, 'reprint' => 1])
            ->with('success', "Receipt {$payment->receipt_no} marked as DUPLICATE/REPRINT (#{$payment->fresh()->reprint_count}).");
    }

    /**
     * Cashier Screen E — Immutable Payment History (/cashier/payments)
     */
    public function paymentsIndex(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['finance.billing', 'finance.approve']), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $currency = $this->currency();

        $payments = ClientPayment::query()
            ->with(['client:id,client_code,full_name', 'invoice:id,invoice_no', 'centre:id,code,name', 'receiver:id,name', 'shift:id,shift_no'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->when($request->filled('centre_id') && in_array((int) $request->input('centre_id'), $scopedCentreIds, true), fn ($q) => $q->where('centre_id', (int) $request->input('centre_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('paid_at', '>=', $request->input('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('paid_at', '<=', $request->input('date_to')))
            ->when($request->filled('method') && $request->input('method') !== 'all', fn ($q) => $q->where('payment_method', $request->input('method')))
            ->when($request->filled('status') && $request->input('status') !== 'all', fn ($q) => $q->where('verification_status', $request->input('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = trim((string) $request->input('q'));
                $q->where(function ($sub) use ($s) {
                    $sub->where('receipt_no', 'like', "%{$s}%")
                        ->orWhere('reference_no', 'like', "%{$s}%")
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', "%{$s}%")->orWhere('client_code', 'like', "%{$s}%"))
                        ->orWhereHas('invoice', fn ($iq) => $iq->where('invoice_no', 'like', "%{$s}%"));
                });
            })
            ->latest('paid_at')
            ->paginate(25)
            ->withQueryString();

        return view('cashier.payments', compact('currency', 'accessibleCentres', 'payments'));
    }

    /**
     * Cashier Screen F — Refund Management (/cashier/refunds)
     */
    public function refundsIndex(Request $request, CentreScopeService $scope, CashierService $cashierSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['finance.billing', 'finance.approve']), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $activeShift = $cashierSvc->activeShiftFor($user);
        $currency = $this->currency();

        $refunds = PaymentRefund::query()
            ->with(['client:id,client_code,full_name', 'originalPayment:id,receipt_no,amount', 'centre:id,code,name', 'requester:id,name', 'approver:id,name', 'executor:id,name'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->latest('id')
            ->paginate(20);

        $recentPayments = ClientPayment::query()
            ->with(['client:id,client_code,full_name'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->latest('paid_at')
            ->limit(40)
            ->get();

        return view('cashier.refunds', compact('currency', 'activeShift', 'refunds', 'recentPayments'));
    }

    public function storeRefund(Request $request, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'original_payment_id' => ['required', 'integer', 'exists:client_payments,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,mpesa,mixx,airtel,bank'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $payment = ClientPayment::findOrFail((int) $data['original_payment_id']);
        $refund = $cashierSvc->requestRefund($request->user(), $payment, (float) $data['amount'], $data['payment_method'], $data['reason']);

        return back()->with('success', "Refund request {$refund->refund_ref} submitted for independent approval.");
    }

    public function decideRefund(Request $request, PaymentRefund $refund, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'decision_reason' => ['required', 'string', 'max:500'],
        ]);

        $cashierSvc->decideRefund($request->user(), $refund, $data['decision'], $data['decision_reason']);

        return back()->with('success', "Refund {$refund->refund_ref} {$data['decision']}d.");
    }

    public function executeRefund(Request $request, PaymentRefund $refund, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $cashierSvc->executeRefund($request->user(), $refund, $data['reference_no'] ?? null);

        return back()->with('success', "Refund {$refund->refund_ref} executed cleanly.");
    }

    /**
     * Dedicated Refundable Caution Deposit Liability Ledger (/cashier/deposits)
     */
    public function depositsIndex(Request $request, CentreScopeService $scope, CashierService $cashierSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['finance.billing', 'finance.approve']), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $activeShift = $cashierSvc->activeShiftFor($user);
        $currency = $this->currency();

        $deposits = ClientCautionDeposit::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'intake:id,intake_ref', 'admission:id,admission_code', 'receiver:id,name', 'requester:id,name', 'approver:id,name'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->latest('id')
            ->paginate(25);

        $liabilitySummary = [
            'pending' => (float) ClientCautionDeposit::whereIn('centre_id', $scopedCentreIds)->where('status', 'pending')->sum('required_amount'),
            'held' => (float) ClientCautionDeposit::whereIn('centre_id', $scopedCentreIds)->whereIn('status', ['held', 'refund_requested', 'refund_approved', 'forfeiture_requested'])->get()->sum(fn ($d) => (float) $d->currentHeldBalance()),
            'refunded' => (float) ClientCautionDeposit::whereIn('centre_id', $scopedCentreIds)->sum('refunded_amount'),
            'forfeited' => (float) ClientCautionDeposit::whereIn('centre_id', $scopedCentreIds)->sum('forfeited_amount'),
        ];

        return view('cashier.deposits', compact('currency', 'activeShift', 'deposits', 'liabilitySummary'));
    }

    public function receiveDeposit(Request $request, ClientCautionDeposit $deposit, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,mpesa,mixx,airtel,bank'],
            'payer_name' => ['required', 'string', 'max:191'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $updated = $cashierSvc->receiveCautionDeposit($request->user(), $deposit, (float) $data['amount'], $data['payment_method'], $data['payer_name'], $data['reference_no'] ?? null);

        return back()->with('success', "Caution deposit {$updated->deposit_ref} received (Liability Receipt: {$updated->receipt_no}).");
    }

    public function requestDepositAction(Request $request, ClientCautionDeposit $deposit, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'action_type' => ['required', 'in:refund,forfeit'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $cashierSvc->requestDepositAction($request->user(), $deposit, $data['action_type'], (float) $data['amount'], $data['reason']);

        return back()->with('success', "Caution deposit {$data['action_type']} request submitted for independent approval.");
    }

    public function decideDepositAction(Request $request, ClientCautionDeposit $deposit, CashierService $cashierSvc): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'decision_reason' => ['required', 'string', 'max:500'],
        ]);

        $cashierSvc->decideDepositAction($request->user(), $deposit, $data['decision'], $data['decision_reason']);

        return back()->with('success', "Caution deposit decision recorded ({$deposit->fresh()->status}).");
    }

    public function executeDepositRefund(Request $request, ClientCautionDeposit $deposit, CashierService $cashierSvc): RedirectResponse
    {
        $cashierSvc->executeDepositRefund($request->user(), $deposit);

        return back()->with('success', "Caution deposit refund paid out for {$deposit->deposit_ref}.");
    }

    /**
     * Cashier Reports (/cashier/reports) — Strictly separates Revenue, Liabilities, Cash Movement & Receivables.
     */
    public function reports(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['finance.billing', 'finance.approve', 'reports.executive']), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $currency = $this->currency();
        $dateFrom = trim((string) $request->input('date_from', today()->startOfMonth()->toDateString()));
        $dateTo = trim((string) $request->input('date_to', today()->toDateString()));
        $centreFilter = $request->filled('centre_id') && in_array((int) $request->input('centre_id'), $scopedCentreIds, true)
            ? [(int) $request->input('centre_id')]
            : $scopedCentreIds;

        $payments = ClientPayment::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'invoice:id,invoice_no', 'receiver:id,name'])
            ->whereIn('centre_id', $centreFilter)
            ->whereDate('paid_at', '>=', $dateFrom)
            ->whereDate('paid_at', '<=', $dateTo)
            ->latest('paid_at')
            ->get();

        $deposits = ClientCautionDeposit::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code,name'])
            ->whereIn('centre_id', $centreFilter)
            ->get();

        $refunds = PaymentRefund::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'originalPayment:id,receipt_no'])
            ->whereIn('centre_id', $centreFilter)
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->latest('id')
            ->get();

        $shifts = CashierShift::query()
            ->with(['centre:id,code,name', 'cashier:id,name', 'verifier:id,name'])
            ->whereIn('centre_id', $centreFilter)
            ->whereDate('opened_at', '>=', $dateFrom)
            ->whereDate('opened_at', '<=', $dateTo)
            ->latest('opened_at')
            ->get();

        $outstandingReceivables = (float) ClientInvoice::query()
            ->whereIn('centre_id', $centreFilter)
            ->whereNotIn('status', ['voided', 'waived', 'paid'])
            ->selectRaw('SUM(CASE WHEN net_total > amount_paid THEN net_total - amount_paid ELSE 0 END) as due')
            ->value('due');

        $methodBreakdown = $payments->groupBy('payment_method')->map(fn ($grp) => (float) $grp->sum('amount'));

        $reportSummary = [
            'institutional_revenue' => (float) $payments->sum('amount'),
            'cash_revenue' => (float) $payments->where('payment_method', 'cash')->sum('amount'),
            'non_cash_revenue' => (float) $payments->where('payment_method', '!=', 'cash')->sum('amount'),
            'refundable_liabilities_held' => (float) $deposits->whereIn('status', ['held', 'refund_requested', 'refund_approved', 'forfeiture_requested'])->sum(fn ($d) => (float) $d->currentHeldBalance()),
            'deposits_received_period' => (float) $deposits->filter(fn ($d) => $d->received_at && $d->received_at->toDateString() >= $dateFrom && $d->received_at->toDateString() <= $dateTo)->sum('held_amount'),
            'deposits_refunded_period' => (float) $deposits->filter(fn ($d) => $d->status === 'refunded' && $d->action_executed_at && $d->action_executed_at->toDateString() >= $dateFrom && $d->action_executed_at->toDateString() <= $dateTo)->sum('refunded_amount'),
            'refunds_executed' => (float) $refunds->where('status', 'executed')->sum('amount'),
            'shift_variance_total' => (float) $shifts->sum('variance_amount'),
            'outstanding_receivables' => $outstandingReceivables,
        ];

        return view('cashier.reports', compact(
            'currency',
            'accessibleCentres',
            'dateFrom',
            'dateTo',
            'reportSummary',
            'methodBreakdown',
            'payments',
            'deposits',
            'refunds',
            'shifts',
        ));
    }

    public function exportReportsCsv(Request $request, CentreScopeService $scope): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['finance.billing', 'finance.approve', 'reports.executive']), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $dateFrom = trim((string) $request->input('date_from', today()->startOfMonth()->toDateString()));
        $dateTo = trim((string) $request->input('date_to', today()->toDateString()));

        $payments = ClientPayment::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code', 'invoice:id,invoice_no', 'receiver:id,name'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereDate('paid_at', '>=', $dateFrom)
            ->whereDate('paid_at', '<=', $dateTo)
            ->latest('paid_at')
            ->get();

        $filename = "shms-cashier-collections-{$dateFrom}-to-{$dateTo}.csv";

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt No', 'Date', 'Centre', 'Client Code', 'Client Name', 'Invoice', 'Method', 'Reference', 'Amount (Revenue)', 'Cashier', 'Status']);
            foreach ($payments as $p) {
                fputcsv($out, [
                    $p->receipt_no,
                    $p->paid_at?->format('Y-m-d H:i'),
                    $p->centre?->code,
                    $p->client?->client_code,
                    $p->client?->full_name,
                    $p->invoice?->invoice_no,
                    strtoupper((string) $p->payment_method),
                    $p->reference_no,
                    $p->amount,
                    $p->receiver?->name,
                    $p->verification_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
