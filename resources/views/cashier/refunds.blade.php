@extends('layouts.app')

@section('title', __('shms.cash_refunds') . ' — SHMS')

@section('content')
@php
    $user = auth()->user();
    $canApprove = $user->hasPermission('finance.approve');
    $canExecute = $user->hasPermission('finance.billing');
@endphp

<div class="max-w-6xl mx-auto space-y-5">
    <div>
        <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_dashboard_title') }}</a>
        <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.cash_refunds') }}</h1>
    </div>

    {{-- Step 1: Request Refund --}}
    @if($canExecute)
        <form method="POST" action="{{ route('cashier.refunds.store') }}" class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 text-xs">
            @csrf
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.cash_request_refund') }}</h2>
            <div class="grid sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.cash_original_receipt') }} *</label>
                    <select name="original_payment_id" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($recentPayments as $rp)
                            <option value="{{ $rp->id }}">{{ $rp->receipt_no }} — {{ $rp->client?->full_name }} ({{ $currency }} {{ number_format((float) $rp->amount, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.amount') }} *</label>
                    <input type="number" name="amount" step="0.01" min="0.01" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.payment_method') }} *</label>
                    <select name="payment_method" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="cash">{{ __('shms.pay_cash') }}</option>
                        <option value="mpesa">{{ __('shms.pay_mpesa') }}</option>
                        <option value="bank">{{ __('shms.pay_bank') }}</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-2">
                <input type="text" name="reason" required placeholder="{{ __('shms.cash_refund_reason_ph') }}" class="flex-1 rounded-lg border border-slate-300 px-3 py-2">
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#0F172A] text-white font-bold cursor-pointer">{{ __('shms.submit') }}</button>
            </div>
        </form>
    @endif

    {{-- Refund Lifecycle Table --}}
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Ref</th>
                        <th class="px-3 py-3">{{ __('shms.client') }}</th>
                        <th class="px-3 py-3">{{ __('shms.receipt') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('shms.amount') }}</th>
                        <th class="px-3 py-3">{{ __('shms.reason') }}</th>
                        <th class="px-3 py-3">{{ __('shms.status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('shms.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($refunds as $rf)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-[#0F172A]">{{ $rf->refund_ref }}</td>
                            <td class="px-3 py-3 font-semibold">{{ $rf->client?->full_name }}</td>
                            <td class="px-3 py-3 font-mono">{{ $rf->originalPayment?->receipt_no }}</td>
                            <td class="px-3 py-3 text-right font-mono font-bold">{{ $currency }} {{ number_format((float) $rf->amount, 2) }}</td>
                            <td class="px-3 py-3 max-w-xs truncate">{{ $rf->reason }}</td>
                            <td class="px-3 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 font-semibold text-[10.5px]">{{ strtoupper($rf->status) }}</span></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($rf->status === 'pending' && $canApprove && (int) $rf->requested_by !== (int) $user->id)
                                    <form method="POST" action="{{ route('cashier.refunds.decide', $rf) }}" class="inline-flex gap-1">
                                        @csrf
                                        <input type="text" name="decision_reason" required placeholder="Decision note" class="rounded border border-slate-300 px-2 py-1 text-[11px]">
                                        <button type="submit" name="decision" value="approve" class="px-2 py-1 rounded bg-emerald-600 text-white font-semibold cursor-pointer">{{ __('shms.approve') }}</button>
                                        <button type="submit" name="decision" value="reject" class="px-2 py-1 rounded bg-red-600 text-white font-semibold cursor-pointer">{{ __('shms.reject') }}</button>
                                    </form>
                                @elseif($rf->status === 'approved' && $canExecute && $activeShift)
                                    <form method="POST" action="{{ route('cashier.refunds.execute', $rf) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.cash_execute_payout') }}</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $refunds->links() }}</div>
    </div>
</div>
@endsection
