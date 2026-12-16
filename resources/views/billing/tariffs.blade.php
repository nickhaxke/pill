@extends('layouts.app')

@section('title', __('shms.nav_tariffs') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canApprove = auth()->user()->roleEnum()->canApproveBillingAdjustments();
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_tariffs') }}</h1>
            @if($myOpenShift)
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono text-xs font-bold">
                    {{ $myOpenShift->shift_no }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" onclick="openShmsDrawer('cashierShiftDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                {{ $myOpenShift ? ($sw ? 'Funga Zamu ya Keshia' : 'Close Cashier Shift') : '+ ' . ($sw ? 'Fungua Zamu' : 'Open Shift') }}
            </button>
            @if($canApprove)
                <button type="button" onclick="openShmsDrawer('addTariffDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                    + {{ $sw ? 'Ongeza Bei' : 'Add Tariff' }}
                </button>
            @endif
            <a href="{{ route('billing.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">
                &larr; {{ __('shms.nav_billing') }}
            </a>
        </div>
    </div>

    {{-- Table 1: Pending Adjustments --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Maombi ya Punguzo Yanayosubiri Idhini' : 'Pending Bill Adjustment Requests' }}</span>
            <span class="font-mono text-[11px] font-bold {{ $pendingAdjustments->isNotEmpty() ? 'text-amber-700' : 'text-slate-400' }}">
                {{ $pendingAdjustments->count() }}
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2 px-3">{{ $sw ? 'Mteja & Ankara' : 'Client & Invoice' }}</th>
                        <th class="py-2 px-3">{{ $sw ? 'Aina' : 'Type' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Kiasi' : 'Amount' }}</th>
                        <th class="py-2 px-3">{{ $sw ? 'Sababu & Muombaji' : 'Reason & Requester' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Hatua' : 'Action' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingAdjustments as $adj)
                        <tr class="bg-amber-50/30">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $adj->client?->full_name }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $adj->invoice?->invoice_no }} &bull; {{ $adj->invoice?->centre?->name }}</div>
                            </td>
                            <td class="py-2.5 px-3 uppercase font-semibold text-amber-800">{{ str_replace('_', ' ', $adj->adjustment_type) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">TZS {{ number_format($adj->amount) }}</td>
                            <td class="py-2.5 px-3 text-slate-600">
                                <div>{{ $adj->reason }}</div>
                                <div class="text-[11px] text-slate-400">{{ $adj->requester?->name }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                @if($canApprove)
                                    <form method="POST" action="{{ route('billing.adjustments.decide', $adj) }}" class="inline-flex gap-1.5">
                                        @csrf
                                        <button type="submit" name="decision" value="approved" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                            {{ $sw ? 'Idhinisha' : 'Approve' }}
                                        </button>
                                        <button type="submit" name="decision" value="rejected" class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">
                                            {{ $sw ? 'Kataa' : 'Reject' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold">{{ $sw ? 'Inasubiri HQ' : 'Pending HQ' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna maombi ya punguzo yanayosubiri.' : 'No pending adjustment requests.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Table 2: Recent Cashier Shifts --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Zamu za Keshia' : 'Cashier Shifts' }}</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $shifts->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2 px-3">{{ $sw ? 'Zamu & Kituo' : 'Shift & Centre' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Taslimu' : 'Cash' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Simu/Benki' : 'Mobile/Bank' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Iliyohesabiwa' : 'Counted' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Tofauti' : 'Variance' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Hali' : 'Status' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shifts as $sh)
                        <tr>
                            <td class="py-2.5 px-3">
                                <div class="font-mono font-bold text-slate-900">{{ $sh->shift_no }}</div>
                                <div class="text-[11px] text-slate-500">{{ $sh->centre?->name }} &bull; {{ $sh->cashier?->name }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format($sh->cash_collected) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format($sh->mobile_collected + $sh->bank_collected) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format($sh->counted_cash) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold {{ abs($sh->variance_amount) > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                {{ number_format($sh->variance_amount) }}
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                @if($sh->status === 'closed_pending_verify')
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">{{ $sw ? 'Inasubiri' : 'Pending Verify' }}</span>
                                        @if($canApprove)
                                            <form method="POST" action="{{ route('billing.shift.verify', $sh) }}">
                                                @csrf
                                                <button type="submit" class="px-2 py-0.5 rounded bg-[#0D9488] hover:bg-[#0F766E] text-white text-[10px] font-bold cursor-pointer">
                                                    {{ $sw ? 'Thibitisha' : 'Verify' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @elseif($sh->status === 'verified')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">{{ $sw ? 'Imethibitishwa' : 'Verified' }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-bold uppercase">{{ $sw ? 'Wazi' : 'Open' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna zamu za keshia zilizorekodiwa.' : 'No cashier shifts recorded yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Table 3: Master Service Tariffs --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Orodha ya Bei za Huduma' : 'Master Service Tariffs' }}</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $tariffs->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2 px-3">{{ $sw ? 'Msimbo' : 'Code' }}</th>
                        <th class="py-2 px-3">{{ $sw ? 'Huduma' : 'Service Name' }}</th>
                        <th class="py-2 px-3">{{ $sw ? 'Kategoria' : 'Category' }}</th>
                        <th class="py-2 px-3">{{ $sw ? 'Kiwango' : 'Scope' }}</th>
                        <th class="py-2 px-3 text-right">{{ $sw ? 'Bei' : 'Default Price' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($tariffs as $t)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $t->code }}</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $t->name }}</td>
                            <td class="py-2.5 px-3 uppercase text-slate-500">{{ str_replace('_', ' ', $t->category) }}</td>
                            <td class="py-2.5 px-3 uppercase text-slate-600">{{ $t->tier_scope }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-[#0F766E]">{{ $t->currency }} {{ number_format($t->default_price) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Drawer 1: Open / Close Cashier Shift --}}
<div id="cashierShiftDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('cashierShiftDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">
                {{ $myOpenShift ? ($sw ? 'Funga Zamu ya Keshia' : 'Close Active Cashier Shift') : ($sw ? 'Fungua Zamu ya Keshia' : 'Open Cashier Shift') }}
            </h2>
            <button type="button" onclick="closeShmsDrawer('cashierShiftDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        @if(!$myOpenShift)
            <form method="POST" action="{{ route('billing.shift.open') }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }}</label>
                    <select name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Fedha ya Kuanzia (TZS)' : 'Opening Cash Float (TZS)' }}</label>
                    <input type="number" name="opening_cash" value="0" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('cashierShiftDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ $sw ? 'Fungua Zamu' : 'Start Shift' }}</button>
                </div>
            </form>
        @else
            <form method="POST" action="{{ route('billing.shift.close') }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 font-mono space-y-1">
                    <div class="flex justify-between"><span>{{ $sw ? 'Kuanzia' : 'Opening' }}:</span><strong>{{ number_format($myOpenShift->opening_cash) }}</strong></div>
                    <div class="flex justify-between"><span>{{ $sw ? 'Taslimu' : 'Cash Coll.' }}:</span><strong>{{ number_format($myOpenShift->cash_collected) }}</strong></div>
                    <div class="flex justify-between"><span>{{ $sw ? 'Simu/Benki' : 'Mobile/Bank' }}:</span><strong>{{ number_format($myOpenShift->mobile_collected + $myOpenShift->bank_collected) }}</strong></div>
                    <div class="flex justify-between text-[#0F766E] font-bold pt-1 border-t border-slate-200">
                        <span>{{ $sw ? 'Jumla Inayotarajiwa' : 'Expected Cash' }}:</span>
                        <span>TZS {{ number_format((float)$myOpenShift->opening_cash + (float)$myOpenShift->cash_collected) }}</span>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Fedha Iliyohesabiwa (TZS) *' : 'Counted Physical Cash (TZS) *' }}</label>
                    <input type="number" name="counted_cash" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('cashierShiftDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ $sw ? 'Funga Zamu' : 'Close & Reconcile' }}</button>
                </div>
            </form>
        @endif
    </div>
</div>

{{-- Drawer 2: Add Tariff --}}
@if($canApprove)
    <div id="addTariffDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('addTariffDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Ongeza Bei ya Huduma' : 'Add Service Tariff' }}</h2>
                <button type="button" onclick="closeShmsDrawer('addTariffDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('billing.tariffs.store') }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Msimbo *' : 'Code *' }}</label>
                        <input type="text" name="code" required placeholder="TRF-NEW" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiwango *' : 'Tier Scope *' }}</label>
                        <select name="tier_scope" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            <option value="all">{{ $sw ? 'Vituo Vyote' : 'All Tiers' }}</option>
                            <option value="standard">Standard</option>
                            <option value="vip">VIP Only</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kategoria *' : 'Category *' }}</label>
                    <select name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="consultation">Consultation</option>
                        <option value="intake_kit">Intake Kit</option>
                        <option value="monthly_stay">Monthly Stay</option>
                        <option value="lab_screening">Lab Screening</option>
                        <option value="medication">Medication</option>
                        <option value="damage_fee">Damage Fee</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Huduma *' : 'Service Name *' }}</label>
                    <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Bei (TZS) *' : 'Default Price (TZS) *' }}</label>
                    <input type="number" name="default_price" required min="0" step="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('addTariffDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
