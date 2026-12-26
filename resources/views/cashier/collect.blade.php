@extends('layouts.app')

@section('title', __('shms.cash_collect_payment') . ' — SHMS')

@section('content')
@php
    $focusClient = $selectedClient ?? $selectedIntake?->client;
@endphp
<div class="max-w-4xl mx-auto space-y-5">
    {{-- Simple Header --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; Back to Cashier</a>
            <h1 class="text-xl font-bold text-[#0F172A] mt-0.5">
                {{ $focusClient ? $focusClient->full_name . ' — Billing & Payment' : __('shms.cash_collect_payment') }}
            </h1>
        </div>
        @if($activeShift)
            <span class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-mono font-semibold">
                Shift: {{ $activeShift->shift_no }}
            </span>
        @endif
    </div>

    {{-- Inline 1-Click Open Shift if Cashier hasn't opened shift yet --}}
    @if(!$activeShift)
        <form method="POST" action="{{ route('cashier.shifts.open') }}" class="bg-amber-50 border border-amber-300 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
            @csrf
            <div class="text-amber-950">
                <strong>Open your Cashier Shift first</strong> to record payments and print receipts.
            </div>
            <div class="flex items-center gap-2">
                <input type="number" name="opening_cash" value="0" min="0" step="1000" class="w-28 rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 font-mono" placeholder="Float">
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#D97706] hover:bg-amber-700 text-white font-bold cursor-pointer">
                    Open Shift Now
                </button>
            </div>
        </form>
    @endif

    {{-- Single-Client Focused Billing Card --}}
    @if($selectedIntake || $focusClient)
        @php
            $docDone = $selectedIntake?->hasValidDoctorClearance() ?? false;
            $bedAssigned = (bool) ($focusClient?->activeAdmission?->bed || $selectedIntake?->admission_id);
            $allClientInvs = ($clientPaidInvoices ?? collect());
            $totalBilled = (float) $allClientInvs->whereNotIn('status', ['voided', 'waived'])->sum('net_total');
            $totalPaid = (float) $allClientInvs->whereNotIn('status', ['voided', 'waived'])->sum('amount_paid');
            $totalBalance = max(0, round($totalBilled - $totalPaid, 2));
        @endphp

        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4 text-xs">
            {{-- Client Journey Summary --}}
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3.5">
                <div>
                    <div class="text-base font-bold text-[#0F172A]">{{ $focusClient?->full_name }}</div>
                    <div class="font-mono text-[11px] text-slate-500 mt-0.5">
                        {{ $focusClient?->client_code }}
                        @if($selectedIntake) &middot; {{ $selectedIntake->centre?->name }} &middot; {{ $selectedIntake->intake_ref }} @endif
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-1 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">Reception ✓</span>
                    <span class="px-2 py-1 rounded {{ $docDone ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-[#D97706] border-amber-200' }} border font-semibold">
                        Doctor {{ $docDone ? '✓' : 'Pending' }}
                    </span>
                    <span class="px-2 py-1 rounded {{ $bedAssigned ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }} border font-semibold">
                        Room/Bed {{ $bedAssigned ? '✓' : 'Waiting' }}
                    </span>
                </div>
            </div>

            {{-- Itemized Services & Bill Summary --}}
            @if($allClientInvs->isNotEmpty())
                <div class="space-y-2">
                    <div class="font-semibold text-slate-700">Services &amp; Charges (Huduma Alizopata)</div>
                    <div class="rounded-lg border border-slate-200 divide-y divide-slate-100">
                        @foreach($allClientInvs as $ci)
                            @foreach($ci->items as $item)
                                <div class="px-3.5 py-2 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-medium text-slate-800">{{ $item->description }}</span>
                                        <span class="ml-1.5 font-mono text-[10.5px] text-slate-400">{{ $ci->invoice_no }}</span>
                                    </div>
                                    <span class="font-mono font-semibold text-slate-800">{{ $currency }} {{ number_format((float) $item->line_total, 0) }}</span>
                                </div>
                            @endforeach
                        @endforeach
                        <div class="px-3.5 py-2.5 bg-slate-50 flex flex-wrap items-center justify-between gap-2 font-mono">
                            <span class="text-slate-600">Total: <strong>{{ $currency }} {{ number_format($totalBilled, 0) }}</strong> &middot; Paid: <strong class="text-emerald-700">{{ $currency }} {{ number_format($totalPaid, 0) }}</strong></span>
                            <span class="text-sm font-extrabold {{ $totalBalance > 0 ? 'text-[#D97706]' : 'text-emerald-700' }}">
                                {{ $totalBalance > 0 ? 'Balance Due: ' . $currency . ' ' . number_format($totalBalance, 0) : 'Fully Paid ✓' }}
                            </span>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Step A: Generate Standard Admission Bill in 1 Click (if not yet invoiced) --}}
            @if($selectedIntake && !$selectedIntake->billingAgreement)
                <form method="POST" action="{{ route('cashier.intakes.setup-billing', $selectedIntake) }}" class="space-y-3 pt-2 border-t border-slate-100">
                    @csrf
                    <input type="hidden" name="payer_mode" value="family">
                    <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 border border-slate-200 rounded-xl p-4">
                        <div>
                            <div class="font-bold text-[#0F172A]">Standard Admission Bill ({{ $selectedIntakeEstimates['tier'] ?? 'STD' }})</div>
                            @if(isset($selectedIntakeEstimates) && $selectedIntakeEstimates)
                                <div class="text-[11px] text-slate-600 mt-0.5 font-mono">
                                    Admission Kit {{ $currency }} {{ number_format($selectedIntakeEstimates['kit'], 0) }} + Month 1 {{ $currency }} {{ number_format($selectedIntakeEstimates['monthly'], 0) }}
                                    = <strong>{{ $currency }} {{ number_format($selectedIntakeEstimates['kit'] + $selectedIntakeEstimates['monthly'], 0) }}</strong>
                                </div>
                            @endif
                        </div>
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                            Create Bill &rarr;
                        </button>
                    </div>

                    <details class="rounded-lg border border-slate-200 px-3.5 py-2.5 text-xs">
                        <summary class="cursor-pointer font-semibold text-slate-600">Optional: Adjust Fee, Sponsor, or Caution Deposit</summary>
                        <div class="grid sm:grid-cols-3 gap-3 mt-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Payer</label>
                                <select name="payer_mode" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                    <option value="family">Family (100%)</option>
                                    <option value="partial_sponsor">Partial Sponsor</option>
                                    <option value="full_sponsor">Full Sponsor</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Sponsor Name</label>
                                <input type="text" name="sponsor_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Monthly Fee ({{ $currency }})</label>
                                <input type="number" name="monthly_agreed_fee" min="0" step="1000" value="{{ isset($selectedIntakeEstimates) ? (int) $selectedIntakeEstimates['monthly'] : '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Sponsor Share ({{ $currency }})</label>
                                <input type="number" name="sponsor_monthly_share" min="0" step="1000" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Caution Deposit ({{ $currency }})</label>
                                <input type="number" name="caution_money_amount" min="0" step="1000" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                        </div>
                    </details>
                </form>
            @endif

            {{-- Step B: Simple Pay Now OR Pay Later (Debt Tracked) --}}
            @foreach($openInvoices as $inv)
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-[#0F172A]">Pay Now — <span class="font-mono">{{ $inv->invoice_no }}</span></span>
                        <span class="font-mono font-bold text-[#D97706]">Due: {{ $currency }} {{ number_format($inv->balanceDue(), 0) }}</span>
                    </div>

                    @if($activeShift)
                        <form method="POST" action="{{ route('cashier.payments.store') }}" class="grid sm:grid-cols-4 gap-2.5">
                            @csrf
                            <input type="hidden" name="invoice_id" value="{{ $inv->id }}">
                            <input type="hidden" name="payer_name" value="{{ $inv->client?->full_name }}">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Amount ({{ $currency }}) *</label>
                                <input type="number" name="amount" step="0.01" min="0.01" max="{{ $inv->balanceDue() }}" value="{{ number_format($inv->balanceDue(), 2, '.', '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Method *</label>
                                <select name="payment_method" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                    <option value="cash">Cash</option>
                                    <option value="mpesa">M-Pesa</option>
                                    <option value="mixx">Mixx by Yas</option>
                                    <option value="airtel">Airtel Money</option>
                                    <option value="bank">Bank Transfer</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Reference (Optional)</label>
                                <input type="text" name="reference_no" placeholder="M-Pesa / Bank Ref" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="w-full py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                    Receive Payment
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach

            @if($totalBalance > 0 || ($selectedIntake && !$selectedIntake->billingAgreement))
                <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-slate-600">
                    <span><strong>Paying later?</strong> No problem — this client can proceed to Room/Bed Allocation now, and the remaining balance stays visible on the Cashier Unpaid list.</span>
                    <a href="{{ route('cashier.dashboard') }}" class="font-bold text-[#0F172A] hover:underline whitespace-nowrap">Back to Unpaid List &rarr;</a>
                </div>
            @elseif($allClientInvs->isNotEmpty() && $totalBalance <= 0)
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3.5 flex flex-wrap items-center justify-between gap-2 text-emerald-900">
                    <span class="font-bold">Payment Complete ✓ — All charges settled.</span>
                    <div class="flex items-center gap-2">
                        @php $lastPmt = $allClientInvs->flatMap->payments->sortByDesc('id')->first(); @endphp
                        @if($lastPmt)
                            <a href="{{ route('cashier.receipts.show', $lastPmt) }}" class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 font-semibold">Print Receipt</a>
                        @endif
                        <a href="{{ route('cashier.dashboard') }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Done</a>
                    </div>
                </div>
            @endif
        </div>
    @else
        {{-- Search & Pick a Client to Bill/Collect --}}
        <form method="GET" action="{{ route('cashier.payments.create') }}" class="flex gap-2 text-xs">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search client name, code, or invoice..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5">
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">Search</button>
        </form>

        <div class="bg-white border border-slate-200 rounded-xl divide-y divide-slate-100 text-xs">
            @forelse($openInvoices as $inv)
                <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-slate-50">
                    <div>
                        <div class="font-bold text-[#0F172A]">{{ $inv->client?->full_name }} <span class="font-mono text-slate-400">({{ $inv->client?->client_code }})</span></div>
                        <div class="font-mono text-[11px] text-slate-500">{{ $inv->invoice_no }} &middot; {{ $inv->centre?->code }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-mono font-bold text-[#D97706]">{{ $currency }} {{ number_format($inv->balanceDue(), 0) }}</span>
                        <a href="{{ route('cashier.payments.create', ['client_id' => $inv->client_id]) }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-semibold">Collect &rarr;</a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400">No open unpaid invoices matching your search.</div>
            @endforelse
        </div>
    @endif
</div>
@endsection
