<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\Centre;
use App\Models\CentreTariff;
use App\Models\Client;
use App\Models\ClientBillingAgreement;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\ClientPocketTransaction;
use App\Models\ServiceTariff;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\ResidentialIntakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $today = today();

        $clients = Client::query()
            ->with([
                'activeAdmission.centre',
                'latestAdmission.centre',
                'invoices',
                'pocketTransactions' => fn ($q) => $q->orderByDesc('id'),
            ])
            ->where(function ($q) use ($scopedCentreIds) {
                $q->whereHas('admissions', fn ($a) => $a->whereIn('centre_id', $scopedCentreIds))
                    ->orWhereHas('admissionIntakes', fn ($i) => $i->whereIn('centre_id', $scopedCentreIds))
                    ->orWhereHas('opdConsultations', fn ($o) => $o->whereIn('centre_id', $scopedCentreIds));
            })
            ->orderBy('full_name')
            ->paginate(25)
            ->withQueryString();

        $clientSummaries = $clients->getCollection()->map(function (Client $c) use ($today) {
            $adm = $c->activeAdmission ?? $c->latestAdmission;
            $invoices = $c->invoices->whereNotIn('status', ['voided', 'waived']);
            $unpaidInvoices = $invoices->filter(fn ($inv) => $inv->balanceDue() > 0);
            $unpaid = (float) $unpaidInvoices->sum(fn (ClientInvoice $inv) => $inv->balanceDue());
            $overdue = (float) $unpaidInvoices->filter(fn ($inv) => $inv->due_date && $inv->due_date->isPast())->sum(fn (ClientInvoice $inv) => $inv->balanceDue());
            $aging = ['current' => 0.0, '31_60' => 0.0, '60_plus' => 0.0];
            foreach ($unpaidInvoices as $inv) {
                if (! $inv->due_date) {
                    $aging['current'] += $inv->balanceDue();

                    continue;
                }
                $days = max(0, (int) $inv->due_date->diffInDays($today, false));
                if ($days <= 30) {
                    $aging['current'] += $inv->balanceDue();
                } elseif ($days <= 60) {
                    $aging['31_60'] += $inv->balanceDue();
                } else {
                    $aging['60_plus'] += $inv->balanceDue();
                }
            }
            $pocket = (float) ($c->pocketTransactions->first()?->balance_after ?? 0);

            return [
                'client' => $c,
                'centre_name' => $adm?->centre?->name ?? 'OPD',
                'centre_code' => $adm?->centre?->code ?? 'OPD',
                'unpaid_balance' => $unpaid,
                'overdue_balance' => $overdue,
                'aging' => $aging,
                'pocket_balance' => $pocket,
            ];
        })->sortByDesc('unpaid_balance')->values();

        $selectedClient = null;
        if ($request->filled('client_id')) {
            $selectedClient = Client::with(['guardians', 'activeAdmission.centre', 'activeAdmission.billingAgreement', 'latestAdmission.centre', 'latestAdmission.billingAgreement', 'invoices.items', 'invoices.adjustments', 'payments', 'pocketTransactions.recorder'])
                ->findOrFail((int) $request->input('client_id'));
            $cCentre = $selectedClient->currentCentreId();
            if ($cCentre) {
                $scope->assertCanAccessCentre($user, $cCentre);
            } elseif (! $user->isGlobalRole()) {
                abort(403, 'Client is outside your centre scope.');
            }
        } elseif ($clientSummaries->isNotEmpty()) {
            $selectedClient = Client::with(['guardians', 'activeAdmission.centre', 'activeAdmission.billingAgreement', 'latestAdmission.centre', 'latestAdmission.billingAgreement', 'invoices.items', 'invoices.adjustments', 'payments', 'pocketTransactions.recorder'])
                ->find($clientSummaries->first()['client']->id);
        }

        $tariffs = ServiceTariff::with('centreOverrides')->where('is_active', true)->orderBy('category')->get();
        $activeAdm = $selectedClient?->activeAdmission ?? $selectedClient?->latestAdmission;
        $activeCentreId = $activeAdm?->centre_id ?? $selectedClient?->currentCentreId();
        $tariffPrices = $tariffs->mapWithKeys(fn ($t) => [$t->id => $t->priceForCentre($activeCentreId)])->all();
        $tierCode = $activeAdm?->centre?->monthlyTariffCode() ?? 'TRF-STD01';
        $fallbackFee = $activeAdm?->centre?->monthlyFallbackFee() ?? 500000;
        $defaultMonthlyFee = ServiceTariff::resolveForCentre($tierCode, $activeCentreId, $fallbackFee)['price'];

        $recentPayments = ClientPayment::query()
            ->with(['client', 'centre'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->orderByDesc('paid_at')
            ->limit(12)
            ->get();

        $monthlyPreviewCount = Admission::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->count();

        return view('billing.index', compact('clients', 'clientSummaries', 'selectedClient', 'tariffs', 'tariffPrices', 'defaultMonthlyFee', 'recentPayments', 'monthlyPreviewCount'));
    }

    public function postCharge(Request $request, Client $client, CentreScopeService $scope, BillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $centreId = $client->currentCentreId() ?? $scope->activeFormCentreId($user);
        $scope->assertCanAccessCentre($user, $centreId);

        $data = $request->validate([
            'tariff_id' => ['nullable', 'integer', 'exists:service_tariffs,id'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.5'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $tariff = ! empty($data['tariff_id']) ? ServiceTariff::find((int) $data['tariff_id']) : null;
        $item = $billing->postBillItem(
            $client,
            $centreId,
            $data['description'],
            (float) $data['quantity'],
            (float) $data['unit_price'],
            'manual',
            null,
            $tariff
        );

        AuditLogger::record('billing.charge_posted', $item, $centreId, null, [
            'client_id' => $client->id,
            'description' => $item->description,
            'line_total' => $item->line_total,
        ]);

        return back()->with('success', "Added charge '{$item->description}' (TZS ".number_format((float) $item->line_total).') to client folio.');
    }

    public function saveAgreement(Request $request, Admission $admission, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $data = $request->validate([
            'payer_mode' => ['required', 'in:family,partial_sponsor,full_sponsor'],
            'sponsor_name' => ['nullable', 'string', 'max:191'],
            'monthly_agreed_fee' => ['required', 'numeric', 'min:0'],
            'sponsor_monthly_share' => ['required', 'numeric', 'min:0'],
        ]);

        $monthly = (float) $data['monthly_agreed_fee'];
        $sponsorShare = $data['payer_mode'] === 'family' ? 0.0 : ($data['payer_mode'] === 'full_sponsor' ? $monthly : min($monthly, (float) $data['sponsor_monthly_share']));
        $familyShare = max(0.0, $monthly - $sponsorShare);

        $agreement = ClientBillingAgreement::updateOrCreate(
            ['admission_id' => $admission->id],
            [
                'client_id' => $admission->client_id,
                'payer_mode' => $data['payer_mode'],
                'sponsor_name' => $data['sponsor_name'] ?? null,
                'monthly_agreed_fee' => $monthly,
                'sponsor_monthly_share' => $sponsorShare,
                'family_monthly_share' => $familyShare,
                'created_by' => $user->id,
            ]
        );

        AuditLogger::record('billing.agreement_updated', $agreement, (int) $admission->centre_id, null, $agreement->only(['payer_mode', 'family_monthly_share', 'sponsor_monthly_share']));

        return back()->with('success', 'Client billing & sponsorship split updated.');
    }

    public function recordPayment(Request $request, Client $client, CentreScopeService $scope, BillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $centreId = $client->currentCentreId() ?? $scope->activeFormCentreId($user);
        $scope->assertCanAccessCentre($user, $centreId);

        $data = $request->validate([
            'invoice_id' => ['nullable', 'integer', 'exists:client_invoices,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,mpesa,mixx,airtel,bank'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'payer_name' => ['required', 'string', 'max:191'],
        ]);

        $invoice = ! empty($data['invoice_id']) ? ClientInvoice::findOrFail((int) $data['invoice_id']) : null;
        if ($invoice) {
            abort_unless((int) $invoice->client_id === (int) $client->id, 403);
            if (in_array($invoice->status, ['voided', 'waived', 'paid'], true)) {
                return back()->withErrors(['invoice_id' => "Invoice {$invoice->invoice_no} is already {$invoice->status} and cannot accept payment."]);
            }
        }

        $refClean = isset($data['reference_no']) ? trim((string) $data['reference_no']) : null;
        if ($refClean !== null && $refClean !== '') {
            $dupRef = ClientPayment::query()
                ->where('payment_method', $data['payment_method'])
                ->where('reference_no', $refClean)
                ->exists();
            if ($dupRef) {
                return back()->withErrors(['reference_no' => "Duplicate transaction reference '{$refClean}' already exists."]);
            }
        }

        $payment = $billing->recordPayment(
            $client,
            $centreId,
            (float) $data['amount'],
            $data['payment_method'],
            $data['payer_name'],
            $invoice,
            $data['reference_no'] ?? null
        );

        return back()
            ->with('success', "Receipt {$payment->receipt_no} issued for TZS ".number_format((float) $payment->amount).'.')
            ->with('receipt_payment_id', $payment->id);
    }

    public function receipt(Request $request, ClientPayment $payment, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $payment->centre_id);

        $payment->load(['client', 'centre', 'invoice.items', 'receiver']);

        return view('billing.receipt', compact('payment'));
    }

    public function requestAdjustment(Request $request, ClientInvoice $invoice, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scope->assertCanAccessCentre($user, (int) $invoice->centre_id);

        $data = $request->validate([
            'adjustment_type' => ['required', 'in:discount,waiver,credit_note,void_reversal'],
            'amount' => ['required', 'numeric', 'min:1'],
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

        AuditLogger::record('billing.adjustment_requested', $adj, (int) $invoice->centre_id, null, $adj->only(['adjustment_type', 'amount']), $data['reason']);

        return back()->with('success', 'Adjustment / Credit Note submitted for Manager or Top Director approval.');
    }

    public function decideAdjustment(Request $request, BillAdjustment $adjustment, CentreScopeService $scope, BillingService $billing, ResidentialIntakeService $intakeSvc): RedirectResponse
    {
        $user = $request->user();
        // Rule 5.2 & 5.3: Independent finance.approve authority required (SoD enforced)
        abort_unless($user->hasPermission('finance.approve'), 403, 'Independent financial approval (finance.approve) is required for discounts, waivers, or voids.');
        $scope->assertCanAccessCentre($user, (int) $adjustment->invoice->centre_id);

        if ((int) $adjustment->requested_by === (int) $user->id) {
            abort(403, 'Separation of Duties: You cannot approve or reject your own financial adjustment request.');
        }

        if ($adjustment->status !== 'pending') {
            return back()->withErrors(['adjustment' => 'Only pending financial adjustments can be decided.']);
        }

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        $adjustment->update([
            'status' => $data['decision'],
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        if ($data['decision'] === 'approved') {
            $recalc = $billing->recalculateInvoice($adjustment->invoice);
            if ($recalc->agreement_id) {
                $linkedIntake = AdmissionIntake::where('billing_agreement_id', $recalc->agreement_id)->first();
                if ($linkedIntake) {
                    $intakeSvc->recomputeFinancialClearance($linkedIntake);
                }
            }
        }

        AuditLogger::record("billing.adjustment_{$data['decision']}", $adjustment, (int) $adjustment->invoice->centre_id, null, [
            'amount' => $adjustment->amount,
            'type' => $adjustment->adjustment_type,
        ], $adjustment->reason);

        return back()->with('success', "Adjustment {$data['decision']} and client invoice recalculated.");
    }

    public function approveCreditClearance(Request $request, Admission $admission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.approve'), 403, 'Only Manager or Top Director can approve credit discharge clearance.');

        $data = $request->validate([
            'credit_due_date' => ['required', 'date'],
        ]);

        $agreement = ClientBillingAgreement::updateOrCreate(
            ['admission_id' => $admission->id],
            [
                'client_id' => $admission->client_id,
                'financial_clearance_status' => 'credit_approved',
                'credit_approved_by' => $user->id,
                'credit_due_date' => $data['credit_due_date'],
                'created_by' => $user->id,
            ]
        );

        AuditLogger::record('billing.credit_clearance_approved', $agreement, (int) $admission->centre_id, null, ['credit_due_date' => $data['credit_due_date']]);

        return back()->with('success', 'Discharge Credit Clearance approved cleanly.');
    }

    public function tariffs(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);
        $scopedIds = $scope->activeScopeCentreIds($user);

        $tariffs = ServiceTariff::with('centreOverrides.centre')->orderBy('category')->orderBy('code')->get();
        $allCentres = Centre::where('is_active', true)->orderBy('id')->get();
        $pendingAdjustments = BillAdjustment::query()
            ->with(['invoice.centre', 'client', 'requester'])
            ->whereHas('invoice', fn ($q) => $q->whereIn('centre_id', $scopedIds))
            ->whereIn('status', ['pending', 'approved', 'rejected'])
            ->latest('id')
            ->limit(20)
            ->get();

        $shifts = CashierShift::query()
            ->with(['centre', 'cashier', 'verifier'])
            ->where(function ($q) use ($scopedIds, $user) {
                $q->whereIn('centre_id', $scopedIds);
                if ($user->isGlobalRole()) {
                    $q->orWhereNull('centre_id');
                }
            })
            ->latest('id')
            ->limit(10)
            ->get();

        $myOpenShift = CashierShift::where('cashier_user_id', $user->id)
            ->where('status', 'open')
            ->latest('id')
            ->first();

        $accessibleCentres = $scope->accessibleCentres($user);

        return view('billing.tariffs', compact('tariffs', 'allCentres', 'pendingAdjustments', 'shifts', 'myOpenShift', 'accessibleCentres'));
    }

    public function generateMonthlyBills(Request $request, CentreScopeService $scope, BillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $data = $request->validate([
            'billing_period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $period = $data['billing_period'];
        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $admissions = Admission::with(['client', 'centre', 'billingAgreement'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->get();

        $count = 0;
        foreach ($admissions as $adm) {
            $pkgCode = $adm->centre?->monthlyTariffCode() ?? 'TRF-STD01';
            $resolved = ServiceTariff::resolveForCentre($pkgCode, (int) $adm->centre_id, $adm->centre?->monthlyFallbackFee() ?? 500000);

            $agreement = $adm->billingAgreement;
            if (! $agreement) {
                $agreement = ClientBillingAgreement::create([
                    'admission_id' => $adm->id,
                    'client_id' => $adm->client_id,
                    'payer_mode' => 'family',
                    'monthly_agreed_fee' => $resolved['price'],
                    'sponsor_monthly_share' => 0,
                    'family_monthly_share' => $resolved['price'],
                    'billing_cycle_day' => $adm->admitted_at?->day ?? 1,
                    'financial_clearance_status' => 'open',
                    'created_by' => $user->id,
                ]);
            }

            $count += $billing->postSplitMonthlyCharge($adm, $agreement, $period, $resolved['tariff']);
        }

        AuditLogger::record('billing.monthly_cycle_generated', ClientInvoice::class, null, null, ['period' => $period, 'invoices_posted' => $count]);

        return back()->with('success', "Generated {$count} monthly invoice(s) for {$period}.");
    }

    public function openShift(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        if (CashierShift::where('cashier_user_id', $user->id)->where('status', 'open')->exists()) {
            return back()->withErrors(['shift' => 'You already have an open cashier shift.']);
        }

        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $centreId = $request->filled('centre_id') ? $scope->activeFormCentreId($user, (int) $data['centre_id']) : null;
        $shift = CashierShift::create([
            'shift_no' => 'SHF-'.now()->format('Ymd').'-'.strtoupper(Str::random(3)),
            'centre_id' => $centreId,
            'cashier_user_id' => $user->id,
            'opening_cash' => (float) $data['opening_cash'],
            'opened_at' => now(),
            'status' => 'open',
        ]);

        AuditLogger::record('billing.shift_opened', $shift, $centreId, null, ['opening_cash' => $data['opening_cash']]);

        return back()->with('success', "Cashier shift {$shift->shift_no} opened.");
    }

    public function storeTariff(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.approve'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:service_tariffs,code'],
            'category' => ['required', 'in:consultation,intake_kit,monthly_stay,lab_screening,medication,therapy,damage_fee,deposit'],
            'tier_scope' => ['required', 'in:all,standard,vip'],
            'name' => ['required', 'string', 'max:191'],
            'default_price' => ['required', 'numeric', 'min:0'],
        ]);

        $tariff = ServiceTariff::create(array_merge($data, ['currency' => 'TZS', 'is_active' => true]));
        AuditLogger::record('billing.tariff_created', $tariff);

        return back()->with('success', "Tariff '{$tariff->code}' added to Master Price List.");
    }

    public function updateTariff(Request $request, ServiceTariff $tariff): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.approve'), 403, 'Only authorized Finance approvers can modify service prices.');

        $data = $request->validate([
            'category' => ['required', 'in:consultation,intake_kit,monthly_stay,lab_screening,medication,therapy,damage_fee,deposit'],
            'tier_scope' => ['required', 'in:all,standard,vip'],
            'name' => ['required', 'string', 'max:191'],
            'default_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'centre_overrides' => ['nullable', 'array'],
            'centre_overrides.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($tariff, $data, $request) {
            $oldValues = $tariff->only(['name', 'category', 'tier_scope', 'default_price', 'is_active']);
            $tariff->update([
                'name' => $data['name'],
                'category' => $data['category'],
                'tier_scope' => $data['tier_scope'],
                'default_price' => (float) $data['default_price'],
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $tariff->is_active,
            ]);

            if (is_array($data['centre_overrides'] ?? null)) {
                foreach ($data['centre_overrides'] as $centreId => $overridePrice) {
                    $cId = (int) $centreId;
                    if ($cId <= 0) {
                        continue;
                    }
                    if ($overridePrice === null || $overridePrice === '') {
                        CentreTariff::where('service_tariff_id', $tariff->id)->where('centre_id', $cId)->delete();
                    } else {
                        CentreTariff::updateOrCreate(
                            ['service_tariff_id' => $tariff->id, 'centre_id' => $cId],
                            ['price' => (float) $overridePrice]
                        );
                    }
                }
            }

            AuditLogger::record('billing.tariff_updated', $tariff, null, $oldValues, [
                'code' => $tariff->code,
                'name' => $tariff->name,
                'default_price' => $tariff->default_price,
            ]);
        });

        return back()->with('success', "Tariff '{$tariff->code}' updated cleanly.");
    }

    public function closeShift(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'opening_cash' => ['nullable', 'numeric', 'min:0'],
            'counted_cash' => ['required', 'numeric', 'min:0'],
        ]);

        $openShift = CashierShift::where('cashier_user_id', $user->id)->where('status', 'open')->latest('id')->first();

        if (! $openShift) {
            $centreId = $request->filled('centre_id') ? $scope->activeFormCentreId($user, (int) $data['centre_id']) : null;
            $openShift = CashierShift::create([
                'shift_no' => 'SHF-'.now()->format('Ymd').'-'.strtoupper(Str::random(3)),
                'centre_id' => $centreId,
                'cashier_user_id' => $user->id,
                'opening_cash' => (float) ($data['opening_cash'] ?? 0),
                'opened_at' => now(),
                'status' => 'open',
            ]);
        }

        $expectedCash = (float) $openShift->opening_cash + (float) $openShift->cash_collected;
        $variance = round((float) $data['counted_cash'] - $expectedCash, 2);

        $openShift->update([
            'counted_cash' => (float) $data['counted_cash'],
            'variance_amount' => $variance,
            'closed_at' => now(),
            'status' => 'closed_pending_verify',
            'verified_by' => null,
            'verified_at' => null,
        ]);

        AuditLogger::record('billing.shift_closed', $openShift, $openShift->centre_id, null, [
            'expected_cash' => $expectedCash,
            'counted_cash' => $data['counted_cash'],
            'variance' => $variance,
        ]);

        return back()->with('success', "Cashier shift {$openShift->shift_no} closed (Variance: TZS ".number_format($variance).').');
    }

    public function verifyShift(Request $request, CashierShift $shift, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.approve'), 403, 'Only Finance/Manager or Top Director can verify closed cashier shifts.');

        if ($shift->centre_id !== null) {
            $scope->assertCanAccessCentre($user, (int) $shift->centre_id);
        }

        if ($shift->status !== 'closed_pending_verify') {
            return back()->with('error', "Shift {$shift->shift_no} is already verified or still open.");
        }

        abort_if(
            (int) $shift->cashier_user_id === (int) $user->id && ! $user->roleEnum()->canEditStaffAndRoles(),
            403,
            'Separation of duties: You cannot verify your own cashier shift.'
        );

        $shift->update([
            'status' => 'verified',
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        AuditLogger::record('billing.shift_verified', $shift, $shift->centre_id, null, [
            'shift_no' => $shift->shift_no,
            'variance' => $shift->variance_amount,
        ]);

        return back()->with('success', "Cashier shift {$shift->shift_no} verified cleanly.");
    }

    public function storePocketTransaction(Request $request, Client $client, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.billing'), 403);

        $centreId = $client->currentCentreId();
        if ($centreId !== null) {
            $scope->assertCanAccessCentre($user, $centreId);
        } else {
            $centreId = $scope->activeFormCentreId($user);
        }

        $data = $request->validate([
            'txn_type' => ['required', 'in:deposit,spend'],
            'amount' => ['required', 'numeric', 'min:100'],
            'description' => ['required', 'string', 'max:191'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $amount = round((float) $data['amount'], 2);

        $txn = DB::transaction(function () use ($client, $centreId, $data, $amount, $user) {
            $latest = ClientPocketTransaction::where('client_id', $client->id)->lockForUpdate()->orderByDesc('id')->first();
            $currentBalance = $latest ? (float) $latest->balance_after : 0.0;

            if ($data['txn_type'] === 'spend' && $amount > $currentBalance) {
                return null;
            }

            $newBalance = $data['txn_type'] === 'deposit'
                ? round($currentBalance + $amount, 2)
                : round($currentBalance - $amount, 2);

            $activeAdm = $client->activeAdmission ?? $client->latestAdmission;

            return ClientPocketTransaction::create([
                'centre_id' => $centreId,
                'client_id' => $client->id,
                'admission_id' => $activeAdm?->id,
                'txn_type' => $data['txn_type'],
                'amount' => $amount,
                'balance_after' => $newBalance,
                'description' => $data['description'],
                'reference_no' => $data['reference_no'] ?? null,
                'recorded_by' => $user->id,
            ]);
        });

        if (! $txn) {
            return back()->withInput()->withErrors(['amount' => 'Insufficient client pocket money balance for this withdrawal.']);
        }

        AuditLogger::record('billing.pocket_money_'.$txn->txn_type, $txn, $centreId, null, [
            'amount' => $txn->amount,
            'balance_after' => $txn->balance_after,
            'description' => $txn->description,
        ]);

        return back()->with('success', 'Pocket money ledger updated (Balance: TZS '.number_format((float) $txn->balance_after).').');
    }
}
