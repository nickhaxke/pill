@extends('layouts.app')

@section('title', __('shms.cash_deposits') . ' — SHMS')

@section('content')
@php
    $user = auth()->user();
    $canApprove = $user->hasPermission('finance.approve');
    $canCollect = $user->hasPermission('finance.billing');
@endphp

<div class="max-w-[1440px] mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_dashboard_title') }}</a>
            <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.cash_deposits') }}</h1>
            <p class="text-xs text-amber-800 mt-0.5">{{ __('shms.cash_deposit_liability_warning') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_dep_pending') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format($liabilitySummary['pending'], 2) }}</div>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4">
            <div class="text-amber-900">{{ __('shms.cash_total_liabilities_held') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-amber-800">{{ $currency }} {{ number_format($liabilitySummary['held'], 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_dep_refunded') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-emerald-700">{{ $currency }} {{ number_format($liabilitySummary['refunded'], 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.cash_dep_forfeited') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-red-700">{{ $currency }} {{ number_format($liabilitySummary['forfeited'], 2) }}</div>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Ref</th>
                        <th class="px-3 py-3">{{ __('shms.client') }}</th>
                        <th class="px-3 py-3">{{ __('shms.centre') }}</th>
                        <th class="px-3 py-3 text-right">Required</th>
                        <th class="px-3 py-3 text-right">Held Balance</th>
                        <th class="px-3 py-3">{{ __('shms.status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('shms.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($deposits as $dep)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-[#0F172A]">
                                {{ $dep->deposit_ref }}
                                @if($dep->receipt_no)<div class="text-[10px] text-slate-400">{{ $dep->receipt_no }}</div>@endif
                            </td>
                            <td class="px-3 py-3 font-semibold">{{ $dep->client?->full_name }}</td>
                            <td class="px-3 py-3 font-mono">{{ $dep->centre?->code }}</td>
                            <td class="px-3 py-3 text-right font-mono">{{ $currency }} {{ number_format((float) $dep->required_amount, 2) }}</td>
                            <td class="px-3 py-3 text-right font-mono font-bold text-amber-800">{{ $currency }} {{ number_format((float) $dep->currentHeldBalance(), 2) }}</td>
                            <td class="px-3 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 font-semibold text-[10.5px]">{{ strtoupper(str_replace('_', ' ', $dep->status)) }}</span></td>
                            <td class="px-4 py-3 text-right">
                                @if($dep->status === 'pending' && $canCollect && $activeShift)
                                    <form method="POST" action="{{ route('cashier.deposits.receive', $dep) }}" class="inline-flex flex-wrap gap-1 justify-end">
                                        @csrf
                                        <input type="hidden" name="amount" value="{{ $dep->required_amount }}">
                                        <input type="hidden" name="payer_name" value="{{ $dep->client?->full_name }}">
                                        <select name="payment_method" class="rounded border border-slate-300 px-1.5 py-1 text-[11px] bg-white">
                                            <option value="cash">Cash</option>
                                            <option value="mpesa">M-Pesa</option>
                                            <option value="bank">Bank</option>
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.cash_receive_deposit') }}</button>
                                    </form>
                                @elseif($dep->status === 'held' && $canCollect)
                                    <form method="POST" action="{{ route('cashier.deposits.request', $dep) }}" class="inline-flex flex-wrap gap-1 justify-end">
                                        @csrf
                                        <input type="hidden" name="amount" value="{{ $dep->currentHeldBalance() }}">
                                        <select name="action_type" class="rounded border border-slate-300 px-1.5 py-1 text-[11px] bg-white">
                                            <option value="refund">Refund</option>
                                            <option value="forfeit">Forfeit</option>
                                        </select>
                                        <input type="text" name="reason" required placeholder="Reason" class="rounded border border-slate-300 px-2 py-1 text-[11px]">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.submit') }}</button>
                                    </form>
                                @elseif(in_array($dep->status, ['refund_requested', 'forfeiture_requested'], true) && $canApprove && (int) $dep->action_requested_by !== (int) $user->id)
                                    <form method="POST" action="{{ route('cashier.deposits.decide', $dep) }}" class="inline-flex gap-1 justify-end">
                                        @csrf
                                        <input type="text" name="decision_reason" required placeholder="Note" class="rounded border border-slate-300 px-2 py-1 text-[11px]">
                                        <button type="submit" name="decision" value="approve" class="px-2 py-1 rounded bg-emerald-600 text-white font-semibold cursor-pointer">{{ __('shms.approve') }}</button>
                                        <button type="submit" name="decision" value="reject" class="px-2 py-1 rounded bg-red-600 text-white font-semibold cursor-pointer">{{ __('shms.reject') }}</button>
                                    </form>
                                @elseif($dep->status === 'refund_approved' && $canCollect && $activeShift)
                                    <form method="POST" action="{{ route('cashier.deposits.execute', $dep) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.cash_execute_payout') }}</button>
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
        <div class="px-4 py-3 border-t border-slate-100">{{ $deposits->links() }}</div>
    </div>
</div>
@endsection
