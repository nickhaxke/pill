@extends('layouts.app')

@section('title', $shift->shift_no . ' — ' . __('shms.cash_shifts'))

@section('content')
@php
    $user = auth()->user();
    $isOwner = (int) $shift->cashier_user_id === (int) $user->id;
    $canVerify = $user->hasPermission('finance.approve') && $shift->status === 'closed_pending_verify' && !$isOwner;
@endphp

<div class="max-w-5xl mx-auto space-y-5">
    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('cashier.shifts.index') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_shifts') }}</a>
            <h1 class="text-xl font-extrabold text-[#0F172A] font-mono">{{ $shift->shift_no }}</h1>
            <p class="text-xs text-slate-500">{{ $shift->cashier?->name }} &middot; {{ $shift->centre?->name ?? 'All Centres' }} &middot; {{ $shift->opened_at?->format('d M Y H:i') }}</p>
        </div>
        <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-xs font-bold text-[#0F172A]">{{ strtoupper(str_replace('_', ' ', (string) $shift->status)) }}</span>
    </div>

    {{-- System-Calculated Figures (Read-Only — Cashier Cannot Alter) --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_opening_float') }}</div>
            <div class="mt-1 font-mono font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format((float) $shift->opening_cash, 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_cash_received') }}</div>
            <div class="mt-1 font-mono font-extrabold text-emerald-700">{{ $currency }} {{ number_format((float) $shift->cash_collected, 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_cash_refunds') }}</div>
            <div class="mt-1 font-mono font-extrabold text-red-600">{{ $currency }} {{ number_format((float) $shift->cash_refunds, 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_expected_cash') }}</div>
            <div class="mt-1 font-mono font-extrabold text-[#0D9488]">{{ $currency }} {{ number_format((float) $shift->expectedCashBalance(), 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_non_cash') }}</div>
            <div class="mt-1 font-mono font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format((float) $shift->mobile_collected + (float) $shift->bank_collected, 2) }}</div>
        </div>
    </div>

    {{-- Close Shift Form (Owner Only while Open) --}}
    @if($shift->status === 'open' && $isOwner)
        <form method="POST" action="{{ route('cashier.shifts.close', $shift) }}" class="bg-white border border-amber-200 rounded-2xl p-5 space-y-4 text-xs">
            @csrf
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.cash_close_shift_title') }}</h2>
            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.cash_actual_counted') }} ({{ $currency }}) *</label>
                    <input type="number" name="counted_cash" step="0.01" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.cash_closing_notes') }}</label>
                    <input type="text" name="closing_notes" placeholder="{{ __('shms.cash_variance_note_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.cash_handover_info') }}</label>
                    <input type="text" name="handover_notes" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">
                    {{ __('shms.cash_submit_close_shift') }}
                </button>
            </div>
        </form>
    @endif

    {{-- Independent Verification Form (SoD Enforced: Verifier != Cashier) --}}
    @if($canVerify)
        <form method="POST" action="{{ route('cashier.shifts.verify', $shift) }}" class="bg-white border border-teal-200 rounded-2xl p-5 space-y-3 text-xs">
            @csrf
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.cash_independent_verify') }}</h2>
            <div class="text-slate-600">
                {{ __('shms.cash_actual_counted') }}: <strong class="font-mono">{{ $currency }} {{ number_format((float) $shift->counted_cash, 2) }}</strong>
                &middot; {{ __('shms.cash_variance') }}: <strong class="font-mono {{ (float) $shift->variance_amount != 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $currency }} {{ number_format((float) $shift->variance_amount, 2) }}</strong>
            </div>
            <input type="text" name="reason" placeholder="{{ __('shms.cash_verify_reason_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <div class="flex gap-2">
                <button type="submit" name="decision" value="verify" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">{{ __('shms.cash_verify_approve') }}</button>
                <button type="submit" name="decision" value="reject" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold cursor-pointer">{{ __('shms.cash_reject_return') }}</button>
            </div>
        </form>
    @endif

    {{-- Transactions Recorded Under This Shift --}}
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
        <div class="px-5 py-3 border-b border-slate-100 font-bold text-sm text-[#0F172A]">{{ __('shms.cash_shift_transactions') }} ({{ $payments->count() }})</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">{{ __('shms.receipt') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.client') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.invoice') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.payment_method') }}</th>
                        <th class="px-3 py-2.5 text-right">{{ __('shms.amount') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $p)
                        <tr>
                            <td class="px-4 py-2.5 font-mono font-bold"><a href="{{ route('cashier.receipts.show', $p) }}" class="text-[#0D9488] hover:underline">{{ $p->receipt_no }}</a></td>
                            <td class="px-3 py-2.5">{{ $p->client?->full_name }}</td>
                            <td class="px-3 py-2.5 font-mono">{{ $p->invoice?->invoice_no }}</td>
                            <td class="px-3 py-2.5 uppercase">{{ $p->payment_method }}</td>
                            <td class="px-3 py-2.5 text-right font-mono font-bold">{{ $currency }} {{ number_format((float) $p->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
