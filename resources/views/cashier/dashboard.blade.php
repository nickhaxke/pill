@extends('layouts.app')

@section('title', __('shms.cash_dashboard_title') . ' — SHMS')

@section('content')
@php
    $intakeIdsShown = [];
    $debtorCount = $approvedIntakesAwaitingFinance->count() + $openDebtorInvoices->reject(fn ($inv) => $inv->agreement?->admission_intake_id && $approvedIntakesAwaitingFinance->contains('id', $inv->agreement->admission_intake_id))->count();
@endphp
<div class="max-w-6xl mx-auto space-y-5">
    {{-- Calm Header with 2 Clear Primary Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0F172A]">{{ __('shms.cash_dashboard_title') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ today()->format('D, d M Y') }} &middot; Track client bills, unpaid balances &amp; receipts.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if($activeShift)
                <a href="{{ route('cashier.shifts.show', $activeShift) }}" class="px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold hover:bg-emerald-100">
                    Shift Open: <span class="font-mono">{{ $activeShift->shift_no }}</span>
                </a>
            @else
                <a href="{{ route('cashier.shifts.index') }}" class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-300 text-[#D97706] font-bold hover:bg-amber-100">
                    Open Shift &rarr;
                </a>
            @endif
            <a href="{{ route('cashier.payments.create') }}" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                + {{ __('shms.cash_collect_payment') }}
            </a>
        </div>
    </div>

    {{-- Quiet Secondary Navigation Strip --}}
    <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-2.5 text-xs">
        <a href="{{ route('cashier.dashboard') }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Unpaid &amp; Overview</a>
        <a href="{{ route('cashier.payments.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_history') }}</a>
        <a href="{{ route('cashier.receipts.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_receipts') }}</a>
        <a href="{{ route('cashier.deposits.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_deposits') }}</a>
        <a href="{{ route('cashier.refunds.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_refunds') }}</a>
        <a href="{{ route('cashier.shifts.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_shifts') }}</a>
        <a href="{{ route('cashier.reports') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_reports') }}</a>
    </div>

    {{-- 3 Clean Summary Metrics --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 text-xs">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ __('shms.cash_total_revenue_today') }}</div>
            <div class="mt-1.5 font-mono text-xl font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format($summary['total_revenue_today'], 0) }}</div>
            <div class="mt-1 text-[11px] text-[#0D9488]">{{ __('shms.cash_excludes_deposits') }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Unpaid Balances (Madeni)</div>
            <div class="mt-1.5 font-mono text-xl font-extrabold text-[#D97706]">{{ $currency }} {{ number_format($summary['outstanding_receivables'] ?? 0, 0) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">{{ $debtorCount }} client(s) with open or pending billing</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ __('shms.cash_total_liabilities_held') }}</div>
            <div class="mt-1.5 font-mono text-xl font-extrabold text-slate-700">{{ $currency }} {{ number_format($summary['total_liabilities_held'], 0) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">{{ __('shms.cash_liability_not_income') }}</div>
        </div>
    </div>

    {{-- Unified Clean Table: New Clients & Unpaid Debtors --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden text-xs">
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-[#0F172A]">Clients &amp; Unpaid Balances (Wateja Wanaodaiwa)</h2>
                <p class="text-[11px] text-slate-500">Clients appear here right after registration. Unpaid balances are tracked here even after Room/Bed allocation.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Client</th>
                        <th class="px-3 py-2.5">Current Stage</th>
                        <th class="px-3 py-2.5">Bill / Services</th>
                        <th class="px-3 py-2.5 text-right">Balance Due</th>
                        <th class="px-5 py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($approvedIntakesAwaitingFinance as $ai)
                        @php
                            $intakeIdsShown[] = $ai->id;
                            $validInvs = $ai->billingAgreement ? $ai->billingAgreement->invoices->whereNotIn('status', ['voided', 'waived']) : collect();
                            $caseTotal = (float) $validInvs->sum('net_total');
                            $casePaid = (float) $validInvs->sum('amount_paid');
                            $caseDue = (float) $validInvs->sum(fn ($i) => $i->balanceDue());
                            $itemNames = $validInvs->flatMap(fn ($i) => $i->items->pluck('description'))->take(2)->implode(', ');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="font-bold text-[#0F172A]">
                                    {{ $ai->client?->full_name }}
                                    @if($ai->hasValidEmergencyBypass())
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[9.5px] font-bold">EMERGENCY BYPASS</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $ai->client?->client_code }} &middot; {{ $ai->centre?->code }} &middot; {{ $ai->intake_ref }}</div>
                            </td>
                            <td class="px-3 py-3">
                                @if($ai->admission?->bed)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">Admitted ({{ $ai->admission->bed->displayLabel() }})</span>
                                @elseif($ai->hasValidDoctorClearance())
                                    <span class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] border border-teal-200 font-semibold">Doctor Cleared &middot; Ready for Bed</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">{{ $ai->stageLabel() }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-600">
                                @if($ai->billingAgreement)
                                    <div class="truncate max-w-[260px]" title="{{ $itemNames }}">{{ $itemNames ?: 'Residential Admission Bill' }}</div>
                                    <div class="font-mono text-[10.5px] text-slate-400">Billed: {{ $currency }} {{ number_format($caseTotal, 0) }} &middot; Paid: {{ $currency }} {{ number_format($casePaid, 0) }}</div>
                                @else
                                    <span class="text-slate-400 italic">Not invoiced yet</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right font-mono font-bold {{ $caseDue > 0 || !$ai->billingAgreement ? 'text-[#D97706]' : 'text-emerald-700' }}">
                                {{ $ai->billingAgreement ? $currency . ' ' . number_format($caseDue, 0) : 'Pending Bill' }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('cashier.payments.create', ['intake_id' => $ai->id]) }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold">
                                    Open Bill &rarr;
                                </a>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($openDebtorInvoices as $inv)
                        @if($inv->agreement?->admission_intake_id && in_array($inv->agreement->admission_intake_id, $intakeIdsShown, true))
                            @continue
                        @endif
                        @php
                            $itemNames = $inv->items->pluck('description')->take(2)->implode(', ');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3">
                                <div class="font-bold text-[#0F172A]">{{ $inv->client?->full_name }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $inv->client?->client_code }} &middot; {{ $inv->centre?->code }} &middot; {{ $inv->invoice_no }}</div>
                            </td>
                            <td class="px-3 py-3">
                                @if($inv->client?->activeAdmission?->bed)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">Resident ({{ $inv->client->activeAdmission->bed->displayLabel() }})</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">Open Account</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-600">
                                <div class="truncate max-w-[260px]" title="{{ $itemNames }}">{{ $itemNames ?: 'Invoice ' . $inv->invoice_no }}</div>
                                <div class="font-mono text-[10.5px] text-slate-400">Billed: {{ $currency }} {{ number_format((float) $inv->net_total, 0) }} &middot; Paid: {{ $currency }} {{ number_format((float) $inv->amount_paid, 0) }}</div>
                            </td>
                            <td class="px-3 py-3 text-right font-mono font-bold text-[#D97706]">
                                {{ $currency }} {{ number_format($inv->balanceDue(), 0) }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('cashier.payments.create', ['client_id' => $inv->client_id]) }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold">
                                    Collect &rarr;
                                </a>
                            </td>
                        </tr>
                    @endforeach

                    @if($approvedIntakesAwaitingFinance->isEmpty() && $openDebtorInvoices->isEmpty())
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">No unpaid balances or pending bills right now.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
