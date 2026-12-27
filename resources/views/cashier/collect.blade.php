@extends('layouts.app')

@section('title', __('shms.cash_collect_payment') . ' — SHMS')

@section('content')
@php
    $focusClient = $selectedClient ?? $selectedIntake?->client;
    $agreement = $clientAgreement ?? $selectedIntake?->billingAgreement;
    $schemeMode = $agreement?->payer_mode ?? 'family';
    $schemeBadge = match ($schemeMode) {
        'partial_sponsor' => ['label' => 'Partial Sponsor' . ($agreement?->sponsor_name ? ' · ' . $agreement->sponsor_name : ''), 'cls' => 'bg-sky-50 text-sky-800 border-sky-200'],
        'full_sponsor' => ['label' => 'Full Sponsor' . ($agreement?->sponsor_name ? ' · ' . $agreement->sponsor_name : ''), 'cls' => 'bg-purple-50 text-purple-800 border-purple-200'],
        default => ['label' => 'Family Self-Pay (100%)', 'cls' => 'bg-teal-50 text-[#0F766E] border-teal-200'],
    };
@endphp

<div class="max-w-5xl mx-auto space-y-5 pb-12">
    {{-- Clean Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; Back to Cashier &amp; Madeni</a>
            <h1 class="text-xl font-bold text-[#0F172A] mt-0.5">
                {{ $focusClient ? $focusClient->full_name . ' — Billing, Scheme & Payment' : __('shms.cash_collect_payment') }}
            </h1>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if($activeShift)
                <span class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-mono font-semibold">
                    Shift: {{ $activeShift->shift_no }}
                </span>
            @endif
            @if($focusClient)
                <button type="button" onclick="openShmsDrawer('cashierAddServiceDrawer')"
                        class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">
                    + Add Service / Consultation
                </button>
            @endif
        </div>
    </div>

    {{-- Inline 1-Click Open Shift if Cashier hasn't opened shift yet --}}
    @if(!$activeShift)
        <form method="POST" action="{{ route('cashier.shifts.open') }}" class="bg-amber-50 border border-amber-300 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $selectedIntake?->centre_id ?? $focusClient?->currentCentreId() ?? auth()->user()->centres()->first()?->id ?? 1 }}">
            <div class="text-amber-950">
                <strong>Open your Cashier Shift first</strong> to record payments and print 80mm Thermal / A5 receipts.
            </div>
            <div class="flex items-center gap-2">
                <input type="number" name="opening_cash" value="0" min="0" step="1000" class="w-28 rounded-xl border border-amber-300 bg-white px-2.5 py-1.5 font-mono" placeholder="Float">
                <button type="submit" class="px-4 py-1.5 rounded-xl bg-[#D97706] hover:bg-amber-700 text-white font-bold cursor-pointer">
                    Open Shift Now
                </button>
            </div>
        </form>
    @endif

    {{-- Focused Single-Client Billing Workspace --}}
    @if($selectedIntake || $focusClient)
        @php
            $docDone = $selectedIntake?->hasValidDoctorClearance() ?? false;
            $bedAssigned = (bool) ($focusClient?->activeAdmission?->bed || $selectedIntake?->admission_id);
            $allClientInvs = ($clientPaidInvoices ?? collect());
            $activeInvs = $allClientInvs->whereNotIn('status', ['voided', 'waived']);
            $totalBilled = (float) $activeInvs->sum('net_total');
            $totalPaid = (float) $activeInvs->sum('amount_paid');
            $totalBalance = max(0, round($totalBilled - $totalPaid, 2));
        @endphp

        {{-- 1. Client Journey & Active Billing Scheme Strip --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 text-xs shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
            <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-base font-bold text-[#0F172A]">{{ $focusClient?->full_name }}</span>
                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $focusClient?->client_code }}</span>
                        @if($selectedIntake)
                            <span class="font-mono text-[11px] text-slate-500">{{ $selectedIntake->centre?->name }} &middot; {{ $selectedIntake->intake_ref }}</span>
                        @endif
                    </div>
                    @if($focusClient?->primaryGuardian)
                        <div class="text-[11px] text-slate-500 mt-1">
                            Guardian: <strong class="text-slate-700">{{ $focusClient->primaryGuardian->full_name }}</strong>
                            @if($focusClient->primaryGuardian->phone) ({{ $focusClient->primaryGuardian->phone }})@endif
                        </div>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">Reception &#10003;</span>
                    <span class="px-2 py-1 rounded-lg {{ $docDone ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-[#D97706] border-amber-200' }} border font-semibold">
                        Doctor {{ $docDone ? '✓' : 'Pending' }}
                    </span>
                    <span class="px-2 py-1 rounded-lg {{ $bedAssigned ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }} border font-semibold">
                        Room/Bed {{ $bedAssigned ? '✓' : 'Waiting' }}
                    </span>
                </div>
            </div>

            {{-- Visible Billing Scheme, Balance, Caution Deposit & Pocket Money Cards --}}
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Active Billing Scheme</div>
                    <div>
                        <span class="inline-block px-2 py-0.5 rounded-md border text-[11px] font-bold {{ $schemeBadge['cls'] }}">{{ $schemeBadge['label'] }}</span>
                    </div>
                    @if($agreement)
                        <div class="font-mono text-[11px] text-slate-600 pt-1">
                            Family: <strong>{{ $currency }} {{ number_format((float) $agreement->family_monthly_share, 0) }}</strong>
                            @if((float) $agreement->sponsor_monthly_share > 0)
                                &middot; Sponsor: <strong class="text-sky-700">{{ $currency }} {{ number_format((float) $agreement->sponsor_monthly_share, 0) }}</strong>
                            @endif
                        </div>
                    @else
                        <div class="text-[11px] text-slate-500">Not configured yet — setup below.</div>
                    @endif
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Account Balance</div>
                    <div class="font-mono text-lg font-extrabold {{ $totalBalance > 0 ? 'text-[#D97706]' : 'text-emerald-700' }}">
                        {{ $currency }} {{ number_format($totalBalance, 0) }}
                    </div>
                    <div class="font-mono text-[10.5px] text-slate-500">
                        Billed {{ number_format($totalBilled, 0) }} &middot; Paid {{ number_format($totalPaid, 0) }}
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Caution Deposit (Liability)</div>
                    @if($selectedIntake?->cautionDeposit)
                        <div class="font-mono text-base font-extrabold text-[#0F172A]">
                            {{ $currency }} {{ number_format((float) $selectedIntake->cautionDeposit->currentHeldBalance(), 0) }}
                        </div>
                        <div class="text-[10.5px] text-slate-500">Status: <strong class="uppercase">{{ str_replace('_', ' ', (string) $selectedIntake->cautionDeposit->status) }}</strong></div>
                    @else
                        <div class="text-sm font-bold text-slate-400">{{ $currency }} 0</div>
                        <div class="text-[10.5px] text-slate-500">Separate refundable liability</div>
                    @endif
                </div>

                <div class="p-3.5 rounded-xl bg-teal-50/40 border border-teal-200/80 space-y-1 flex flex-col justify-between">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-teal-700">{{ __('shms.bill_pocket_money') }}</div>
                        <div class="font-mono text-base font-extrabold text-[#0F766E]">
                            {{ $currency }} {{ number_format((float) ($pocketBalance ?? 0), 0) }}
                        </div>
                    </div>
                    @if($focusClient)
                        <button type="button" onclick="openShmsDrawer('cashierPocketMoneyDrawer')" class="self-start text-[11px] font-bold text-[#0D9488] hover:underline cursor-pointer">
                            + Deposit / Withdraw &rarr;
                        </button>
                    @endif
                </div>
            </div>

            {{-- Step A: Configure Scheme & Create Initial Admission Bill (when not yet billed) --}}
            @if($selectedIntake && !$selectedIntake->billingAgreement)
                <form method="POST" action="{{ route('cashier.intakes.setup-billing', $selectedIntake) }}" class="p-4 rounded-xl bg-teal-50/40 border border-teal-200 space-y-3">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-[#0F172A]">Setup Billing Scheme &amp; Create Invoice ({{ $selectedIntakeEstimates['tier'] ?? 'STD' }})</div>
                            @if(isset($selectedIntakeEstimates) && $selectedIntakeEstimates)
                                <div class="text-[11px] text-slate-600 font-mono mt-0.5">
                                    Admission Kit {{ $currency }} {{ number_format($selectedIntakeEstimates['kit'], 0) }} + Month 1 {{ $currency }} {{ number_format($selectedIntakeEstimates['monthly'], 0) }}
                                    = <strong>{{ $currency }} {{ number_format($selectedIntakeEstimates['kit'] + $selectedIntakeEstimates['monthly'], 0) }}</strong>
                                </div>
                            @endif
                        </div>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                            Create Invoice &rarr;
                        </button>
                    </div>

                    <div class="grid sm:grid-cols-5 gap-2.5 pt-2 border-t border-teal-100">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Scheme *</label>
                            <select name="payer_mode" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                <option value="family">Family Self-Pay (100%)</option>
                                <option value="partial_sponsor">Partial Sponsor / NGO</option>
                                <option value="full_sponsor">Full Sponsor (100%)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Sponsor / Insurer</label>
                            <input type="text" name="sponsor_name" placeholder="Optional NGO / Employer" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Monthly Fee</label>
                            <input type="number" name="monthly_agreed_fee" min="0" step="1000" value="{{ isset($selectedIntakeEstimates) ? (int) $selectedIntakeEstimates['monthly'] : '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Sponsor Share</label>
                            <input type="number" name="sponsor_monthly_share" min="0" step="1000" value="0" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Caution Deposit</label>
                            <input type="number" name="caution_money_amount" min="0" step="1000" value="0" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono">
                        </div>
                    </div>
                </form>
            @endif
        </div>

        {{-- 2. Invoices, Itemized Services & Receive Payment --}}
        @if($allClientInvs->isNotEmpty())
            <div class="space-y-4">
                @foreach($allClientInvs as $inv)
                    @php $invBal = $inv->balanceDue(); @endphp
                    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.04)] text-xs">
                        <div class="px-5 py-3 bg-slate-50/90 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-extrabold text-sm text-[#0F172A]">{{ $inv->invoice_no }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase {{ $invBal <= 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-[#D97706] border border-amber-200' }}">
                                    {{ $invBal <= 0 ? 'PAID' : 'DUE: ' . $currency . ' ' . number_format($invBal, 0) }}
                                </span>
                                <span class="text-[11px] text-slate-500">Payer: <strong class="uppercase">{{ $inv->payer_type ?: 'family' }}</strong> &middot; Due {{ $inv->due_date?->format('d M Y') ?? 'On Receipt' }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($invBal > 0 && !in_array($inv->status, ['voided', 'waived'], true))
                                    <button type="button" onclick="openCashierAdjustmentDrawer('{{ route('billing.adjustments.store', $inv) }}', '{{ $inv->invoice_no }}')"
                                            class="px-2.5 py-1.5 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 font-semibold cursor-pointer">
                                        Request Adjustment
                                    </button>
                                @endif
                                <a href="{{ route('cashier.invoices.show', $inv) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-[#0F172A] font-bold">
                                    Official Invoice (A4) &rarr;
                                </a>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($inv->items as $item)
                                <div class="px-5 py-2.5 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ $item->description }}</span>
                                        @if((float) $item->quantity != 1)
                                            <span class="ml-1 font-mono text-[10.5px] text-slate-400">(&times;{{ rtrim(rtrim(number_format((float)$item->quantity,2),'0'),'.') }} @ {{ number_format((float)$item->unit_price, 0) }})</span>
                                        @endif
                                    </div>
                                    <span class="font-mono font-bold text-slate-800">{{ $currency }} {{ number_format((float) $item->line_total, 0) }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if($invBal > 0 && !in_array($inv->status, ['voided', 'waived'], true) && $activeShift)
                            <div class="px-5 py-4 bg-teal-50/35 border-t border-slate-200">
                                <form method="POST" action="{{ route('cashier.payments.store') }}" class="grid sm:grid-cols-5 gap-2.5 items-end">
                                    @csrf
                                    <input type="hidden" name="invoice_id" value="{{ $inv->id }}">
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-1">Amount ({{ $currency }}) *</label>
                                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ $invBal }}" value="{{ number_format($invBal, 2, '.', '') }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono font-bold">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-1">Method *</label>
                                        <select name="payment_method" required class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2">
                                            <option value="cash">Cash</option>
                                            <option value="mpesa">M-Pesa</option>
                                            <option value="mixx">Mixx by Yas</option>
                                            <option value="airtel">Airtel Money</option>
                                            <option value="bank">Bank Transfer</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-1">Payer Name *</label>
                                        <input type="text" name="payer_name" value="{{ $focusClient?->primaryGuardian?->full_name ?: $focusClient?->full_name }}" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-600 mb-1">Reference</label>
                                        <input type="text" name="reference_no" placeholder="M-Pesa / Bank Ref" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono">
                                    </div>
                                    <button type="submit" class="py-2 px-4 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                        Receive &amp; Print Receipt
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        {{-- 3. Recent Receipts for This Client (1-Click Thermal 80mm / A5 Reprint) --}}
        @if(($clientPayments ?? collect())->isNotEmpty())
            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
                <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 font-bold text-[#0F172A]">
                    Issued Receipts ({{ $clientPayments->count() }})
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($clientPayments as $pmt)
                        <div class="px-5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono font-bold text-[#0D9488]">{{ $pmt->receipt_no }}</span>
                                <span class="ml-2 font-mono text-slate-500">{{ $pmt->paid_at?->format('d M Y H:i') }}</span>
                                <span class="ml-2 uppercase text-slate-600">{{ $pmt->payment_method }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-mono font-bold text-emerald-700">{{ $currency }} {{ number_format((float) $pmt->amount, 0) }}</span>
                                <a href="{{ route('cashier.receipts.show', ['payment' => $pmt->id, 'format' => 'thermal80']) }}" class="px-2.5 py-1 rounded-lg bg-[#0F172A] text-white font-semibold">Thermal 80mm</a>
                                <a href="{{ route('cashier.receipts.show', ['payment' => $pmt->id, 'format' => 'a5']) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 font-semibold">A5</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Pay Later Assurance Banner --}}
        @if($totalBalance > 0 || ($selectedIntake && !$selectedIntake->billingAgreement))
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                <span><strong>Paying later?</strong> No problem — Room/Bed allocation can proceed after Doctor clearance, while the remaining balance stays tracked on <strong>Cashier &amp; Madeni</strong>.</span>
                <a href="{{ route('cashier.dashboard') }}" class="font-bold text-[#0F172A] hover:underline whitespace-nowrap">Back to Madeni List &rarr;</a>
            </div>
        @endif
    @else
        {{-- Client Search Picker when Cashier visits /cashier/payments/create directly --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 text-xs">
            <form method="GET" action="{{ route('cashier.payments.create') }}" class="flex gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search client name, SH code, or invoice number..." class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 focus:border-[#0D9488] outline-none">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F172A] text-white font-bold cursor-pointer">Search</button>
            </form>

            <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                @forelse($openInvoices as $inv)
                    <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-slate-50">
                        <div>
                            <div class="font-bold text-[#0F172A]">{{ $inv->client?->full_name }}</div>
                            <div class="font-mono text-[11px] text-slate-500">{{ $inv->client?->client_code }} &middot; {{ $inv->invoice_no }} &middot; {{ $inv->centre?->code }}</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-mono font-bold text-[#D97706]">Due: {{ $currency }} {{ number_format($inv->balanceDue(), 0) }}</span>
                            <a href="{{ route('cashier.invoices.show', $inv) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 font-semibold">Invoice</a>
                            <a href="{{ route('cashier.payments.create', ['client_id' => $inv->client_id]) }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-semibold">Open Bill &rarr;</a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-500">No open invoices found.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>

{{-- Focused Slide-Over Drawer: Add Service / Consultation Charge --}}
@if($focusClient)
    <div id="cashierAddServiceDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="cashierAddServiceDrawer-title">
        <div onclick="closeShmsDrawer('cashierAddServiceDrawer')" class="fixed inset-0 bg-slate-900/50"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 id="cashierAddServiceDrawer-title" class="text-sm font-bold text-[#0F172A]">Add Service / Consultation Charge</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $focusClient->full_name }} &middot; {{ $focusClient->client_code }}</p>
                </div>
                <button type="button" onclick="closeShmsDrawer('cashierAddServiceDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('cashier.charges.store', $focusClient) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                @if($openInvoices->isNotEmpty())
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Apply to Open Invoice</label>
                        <select name="invoice_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono">
                            @foreach($openInvoices as $oInv)
                                <option value="{{ $oInv->id }}">{{ $oInv->invoice_no }} (Due: {{ $currency }} {{ number_format($oInv->balanceDue(), 0) }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Official Service / Tariff</label>
                    <select id="cashierTariffSelect" name="tariff_id" onchange="fillCashierTariff(this)" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2">
                        <option value="">— Select Official Service (Consultation, Lab, Meds, Stay...) —</option>
                        @foreach(($activeTariffs ?? collect()) as $t)
                            @php $cPrice = $tariffPrices[$t->id] ?? (float) $t->default_price; @endphp
                            <option value="{{ $t->id }}" data-name="{{ $t->name }}" data-price="{{ $cPrice }}">
                                {{ $t->code }} — {{ $t->name }} ({{ $currency }} {{ number_format($cPrice, 0) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Description *</label>
                    <input id="cashierChargeDesc" type="text" name="description" required placeholder="e.g. Doctor Consultation & Medical Assessment" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Quantity *</label>
                        <input type="number" name="quantity" value="1" min="0.5" step="0.5" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Unit Price ({{ $currency }}) *</label>
                        <input id="cashierChargePrice" type="number" name="unit_price" min="0" step="100" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('cashierAddServiceDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Add to Invoice</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Pocket Money Slide-Over Drawer --}}
    <div id="cashierPocketMoneyDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="cashierPocketMoneyDrawer-title">
        <div onclick="closeShmsDrawer('cashierPocketMoneyDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 id="cashierPocketMoneyDrawer-title" class="text-sm font-bold text-[#0F172A]">{{ __('shms.bill_pocket_money') }}</h2>
                    <div class="text-[11px] text-slate-500">Current Balance: <strong class="font-mono text-[#0F766E]">{{ $currency }} {{ number_format((float) ($pocketBalance ?? 0), 0) }}</strong></div>
                </div>
                <button type="button" onclick="closeShmsDrawer('cashierPocketMoneyDrawer')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-5 text-xs">
                <form method="POST" action="{{ route('billing.pocket.store', $focusClient) }}" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Type *</label>
                            <select name="txn_type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                <option value="deposit">Deposit (Family / In)</option>
                                <option value="spend">Spend / Withdraw (Out)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Amount ({{ $currency }}) *</label>
                            <input type="number" name="amount" min="100" step="500" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Description *</label>
                        <input type="text" name="description" required placeholder="e.g. Toiletries / family pocket money deposit" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('cashierPocketMoneyDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Record Transaction</button>
                    </div>
                </form>

                @if(($recentPocketTxs ?? collect())->isNotEmpty())
                    <div class="pt-4 border-t border-slate-200 space-y-2">
                        <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Recent Pocket Money Ledger</div>
                        <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                            @foreach($recentPocketTxs as $ptx)
                                <div class="px-3 py-2 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-bold uppercase text-[10px] {{ $ptx->txn_type === 'deposit' ? 'text-emerald-700' : 'text-[#D97706]' }}">{{ $ptx->txn_type }}</span>
                                        <span class="text-slate-600 ml-1">{{ $ptx->description }}</span>
                                    </div>
                                    <span class="font-mono font-bold {{ $ptx->txn_type === 'deposit' ? 'text-emerald-700' : 'text-[#D97706]' }}">
                                        {{ $ptx->txn_type === 'deposit' ? '+' : '-' }}{{ number_format((float) $ptx->amount, 0) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Request Invoice Adjustment (Discount / Waiver / Void) Slide-Over Drawer --}}
    <div id="cashierAdjustmentDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="cashierAdjustmentDrawer-title">
        <div onclick="closeShmsDrawer('cashierAdjustmentDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 id="cashierAdjustmentDrawer-title" class="text-sm font-bold text-[#0F172A]">Request Invoice Adjustment</h2>
                    <div id="cashierAdjInvoiceNo" class="font-mono text-[11px] text-[#D97706] font-bold"></div>
                </div>
                <button type="button" onclick="closeShmsDrawer('cashierAdjustmentDrawer')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>
            <form id="cashierAdjustmentForm" method="POST" action="#" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px]">
                    Segregation of Duties: Adjustments are queued for independent Finance Approver sign-off in Approvals Inbox.
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Adjustment Type *</label>
                        <select name="adjustment_type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="discount">Discount</option>
                            <option value="waiver">Waiver</option>
                            <option value="credit_note">Credit Note</option>
                            <option value="void_reversal">Void / Reversal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Amount ({{ $currency }}) *</label>
                        <input type="number" name="amount" min="1" step="500" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Reason *</label>
                    <textarea name="reason" rows="3" required placeholder="Document clinical/financial reason for Management review..." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('cashierAdjustmentDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#D97706] hover:bg-amber-700 text-white font-bold cursor-pointer">Submit for Approval</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function fillCashierTariff(sel) {
        const opt = sel.options[sel.selectedIndex];
        if (!opt || !opt.value) return;
        document.getElementById('cashierChargeDesc').value = opt.dataset.name || '';
        document.getElementById('cashierChargePrice').value = opt.dataset.price || 0;
    }
    function openCashierAdjustmentDrawer(actionUrl, invoiceNo) {
        document.getElementById('cashierAdjustmentForm').action = actionUrl;
        document.getElementById('cashierAdjInvoiceNo').textContent = invoiceNo;
        openShmsDrawer('cashierAdjustmentDrawer');
    }
    </script>
    @include('cashier.partials.payment-confirmed-modal')
@endif
@endsection
