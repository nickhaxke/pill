@extends('layouts.app')

@section('title', __('shms.nav_tariffs') . ' — SHMS')

@section('content')
@php
    $canApprove = auth()->user()->hasPermission('finance.approve');
    $shiftStatusMap = [
        'open' => ['tar_shift_open', 'border-sky-200 bg-sky-50 text-sky-800'],
        'closed_pending_verify' => ['tar_shift_pending', 'border-amber-200 bg-amber-50 text-amber-800'],
        'verified' => ['tar_shift_verified', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
    ];
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_tariffs') }}</h1>
            @if($myOpenShift)
                <span class="px-2 py-0.5 rounded border border-emerald-200 bg-emerald-50 text-emerald-800 font-mono text-xs font-bold">
                    {{ __('shms.tar_open_shift_badge', ['no' => $myOpenShift->shift_no]) }}
                </span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" onclick="openShmsDrawer('cashierShiftDrawer')" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                {{ $myOpenShift ? __('shms.tar_close_shift') : '+ ' . __('shms.tar_open_shift') }}
            </button>
            @if($canApprove)
                <button type="button" onclick="openShmsDrawer('addTariffDrawer')" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                    + {{ __('shms.tar_add_tariff') }}
                </button>
            @endif
            <a href="{{ route('billing.index') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">
                &larr; {{ __('shms.nav_billing') }}
            </a>
        </div>
    </div>

    @if($errors->any())
        <div role="alert" class="bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 text-xs text-rose-800 space-y-0.5">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif

    {{-- Pending adjustments --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ __('shms.adjustments_to_decide') }}</span>
            <span class="font-mono text-[11px] font-bold {{ $pendingAdjustments->isNotEmpty() ? 'text-amber-700' : 'text-slate-400' }}">{{ $pendingAdjustments->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.adjustments_to_decide') }}</caption>
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th scope="col" class="py-2 px-3">{{ __('shms.client') }} / {{ __('shms.col_invoice_no') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('shms.col_type') }}</th>
                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_amount') }}</th>
                        <th scope="col" class="py-2 px-3">{{ __('shms.bill_reason') }} / {{ __('shms.bill_requester') }}</th>
                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingAdjustments as $adj)
                        @php
                            $stKey = 'shms.status_' . $adj->status;
                            $stLabel = \Illuminate\Support\Facades\Lang::has($stKey) ? __($stKey) : ucfirst(str_replace('_', ' ', $adj->status));
                            $stTone = $adj->status === 'pending' ? 'border-amber-200 bg-amber-50 text-amber-800' : ($adj->status === 'approved' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-rose-200 bg-rose-50 text-rose-700');
                            $typeLabel = __('shms.status_' . ($adj->adjustment_type === 'credit_note' ? 'credit' : $adj->adjustment_type));
                            if (! \Illuminate\Support\Facades\Lang::has('shms.status_' . ($adj->adjustment_type === 'credit_note' ? 'credit' : $adj->adjustment_type))) {
                                $typeLabel = ucfirst(str_replace('_', ' ', $adj->adjustment_type));
                            }
                        @endphp
                        <tr class="{{ $adj->status === 'pending' ? 'bg-amber-50/30' : '' }}">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $adj->client?->full_name }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $adj->invoice?->invoice_no }} &bull; {{ $adj->invoice?->centre?->name }}</div>
                            </td>
                            <td class="py-2.5 px-3 font-semibold text-slate-700">{{ $typeLabel }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">TZS {{ number_format((float) $adj->amount) }}</td>
                            <td class="py-2.5 px-3 text-slate-600">
                                <div>{{ $adj->reason }}</div>
                                <div class="text-[11px] text-slate-400">{{ $adj->requester?->name }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                @if($adj->status === 'pending' && $canApprove)
                                    <form method="POST" action="{{ route('billing.adjustments.decide', $adj) }}" class="inline-flex gap-1.5">
                                        @csrf
                                        <button type="submit" name="decision" value="approved"
                                                data-confirm-title="{{ __('shms.tar_approve_adjustment') }}"
                                                data-confirm="{{ __('shms.tar_approve_adjustment_msg', ['amount' => number_format((float) $adj->amount)]) }}"
                                                data-confirm-label="{{ __('shms.tar_approve') }}" data-confirm-variant="primary"
                                                class="px-2.5 py-1 min-h-[32px] rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                            {{ __('shms.tar_approve') }}
                                        </button>
                                        <button type="submit" name="decision" value="rejected"
                                                data-confirm-title="{{ __('shms.tar_reject_adjustment') }}"
                                                data-confirm="{{ __('shms.tar_reject_adjustment_msg') }}"
                                                data-confirm-label="{{ __('shms.tar_reject') }}" data-confirm-variant="danger"
                                                class="px-2.5 py-1 min-h-[32px] rounded bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">
                                            {{ __('shms.tar_reject') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase {{ $stTone }}">{{ $adj->status === 'pending' ? __('shms.tar_pending_hq') : $stLabel }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 px-3 text-center text-slate-400">{{ __('shms.tar_no_adjustments') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Cashier shifts --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ __('shms.tar_cashier_shifts') }}</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $shifts->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.tar_cashier_shifts') }}</caption>
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th scope="col" class="py-2 px-3">{{ __('shms.col_shift_no') }}</th>
                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_cash') }}</th>
                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_mobile_bank') }}</th>
                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.tar_counted') }}</th>
                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_variance') }}</th>
                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shifts as $sh)
                        @php
                            [$stKey, $stTone] = $shiftStatusMap[$sh->status] ?? ['tar_shift_open', 'border-slate-200 bg-slate-50 text-slate-600'];
                            $variance = (float) $sh->variance_amount;
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-2.5 px-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-mono font-bold text-slate-900">{{ $sh->shift_no }}</span>
                                    <span class="px-1.5 py-0.5 rounded border text-[10px] font-bold uppercase {{ $stTone }}">{{ __('shms.' . $stKey) }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500">{{ $sh->centre?->name }} &bull; {{ $sh->cashier?->name }} &bull; {{ $sh->opened_at?->format('d M Y H:i') ?? '—' }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format((float) $sh->cash_collected) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format((float) $sh->mobile_collected + (float) $sh->bank_collected) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono">{{ number_format((float) $sh->counted_cash) }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold {{ $variance < 0 ? 'text-rose-700' : ($variance > 0 ? 'text-amber-700' : 'text-emerald-700') }}">
                                {{ $variance > 0 ? '+' : '' }}{{ number_format($variance) }}
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                @if($sh->status === 'closed_pending_verify' && $canApprove)
                                    <form method="POST" action="{{ route('billing.shift.verify', $sh) }}">
                                        @csrf
                                        <button type="submit"
                                                data-confirm-title="{{ __('shms.tar_verify_shift') }}"
                                                data-confirm="{{ __('shms.tar_verify_shift_msg', ['no' => $sh->shift_no]) }}"
                                                data-confirm-label="{{ __('shms.tar_verify') }}" data-confirm-variant="primary"
                                                class="px-2 py-1 min-h-[32px] rounded bg-[#0D9488] hover:bg-[#0F766E] text-white text-[10px] font-bold cursor-pointer">
                                            {{ __('shms.tar_verify') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-slate-400">{{ __('shms.tar_variance_hint') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 px-3 text-center text-slate-400">{{ __('shms.tar_no_shifts') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Master tariffs (Prices, Consultation & Per-Centre Overrides) --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <div>
                <span class="font-bold text-[#0F172A]">{{ __('shms.tar_master_tariffs') }} &amp; Consultation Fees</span>
                <span class="ml-2 text-[11px] text-slate-500">Official service prices used automatically across Cashier invoices</span>
            </div>
            <span class="font-mono text-[11px] font-bold text-slate-600">{{ $tariffs->count() }} services</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.tar_master_tariffs') }}</caption>
                <thead class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50/70 border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-2.5 px-4">{{ __('shms.tar_code') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.tar_service_name') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.tar_category') }}</th>
                        <th scope="col" class="py-2.5 px-3">Centre Overrides</th>
                        <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.tar_default_price') }}</th>
                        @if($canApprove)
                            <th scope="col" class="py-2.5 px-4 text-right">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($tariffs as $t)
                        @php
                            $overridesMap = $t->centreOverrides->pluck('price', 'centre_id')->all();
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono font-bold text-[#0F172A]">{{ $t->code }}</td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-900">{{ $t->name }}</div>
                                <div class="text-[10.5px] text-slate-400 uppercase">Scope: {{ $t->tier_scope }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10.5px]">{{ ucwords(str_replace('_', ' ', $t->category)) }}</span>
                            </td>
                            <td class="py-3 px-3">
                                @if($t->centreOverrides->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($t->centreOverrides as $ov)
                                            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-[10px] font-bold">
                                                {{ $ov->centre?->code }}: {{ number_format((float) $ov->price, 0) }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-400">Standard default</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-extrabold text-[#0F766E]">{{ $t->currency }} {{ number_format((float) $t->default_price, 0) }}</td>
                            @if($canApprove)
                                <td class="py-3 px-4 text-right">
                                    <button type="button"
                                            onclick='openEditTariffDrawer(@json(route("billing.tariffs.update", $t)), @json($t->code), @json($t->name), @json($t->category), @json($t->tier_scope), @json((float) $t->default_price), @json($overridesMap))'
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-700 font-semibold cursor-pointer">
                                        Edit Price
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Cashier shift drawer --}}
<div id="cashierShiftDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="cashierShiftDrawer-title">
    <div onclick="closeShmsDrawer('cashierShiftDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
            <h2 id="cashierShiftDrawer-title" class="text-sm font-bold text-slate-900">
                {{ $myOpenShift ? __('shms.tar_close_shift') : __('shms.tar_open_shift') }}
            </h2>
            <button type="button" onclick="closeShmsDrawer('cashierShiftDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
        @if(!$myOpenShift)
            <form method="POST" action="{{ route('billing.shift.open') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label for="shiftCentre" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }}</label>
                    <select id="shiftCentre" name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="shiftOpeningCash" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_opening_float') }}</label>
                    <input id="shiftOpeningCash" type="number" name="opening_cash" value="0" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                </div>
                <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('cashierShiftDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.tar_start_shift') }}</button>
                </div>
            </form>
        @else
            <form method="POST" action="{{ route('billing.shift.close') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 font-mono space-y-1">
                    <div class="flex justify-between"><span>{{ __('shms.tar_opening') }}</span><strong>{{ number_format((float) $myOpenShift->opening_cash) }}</strong></div>
                    <div class="flex justify-between"><span>{{ __('shms.col_cash') }}</span><strong>{{ number_format((float) $myOpenShift->cash_collected) }}</strong></div>
                    <div class="flex justify-between"><span>{{ __('shms.col_mobile_bank') }}</span><strong>{{ number_format((float) $myOpenShift->mobile_collected + (float) $myOpenShift->bank_collected) }}</strong></div>
                    <div class="flex justify-between text-[#0F766E] font-bold pt-1 border-t border-slate-200">
                        <span>{{ __('shms.tar_expected_cash') }}</span>
                        <span>TZS {{ number_format((float) $myOpenShift->opening_cash + (float) $myOpenShift->cash_collected) }}</span>
                    </div>
                </div>
                <div>
                    <label for="shiftCountedCash" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_counted_cash') }} *</label>
                    <input id="shiftCountedCash" type="number" name="counted_cash" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                </div>
                <p class="text-[11px] text-slate-500">{{ __('shms.tar_close_warning') }}</p>
                <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('cashierShiftDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                    <button type="submit"
                            data-confirm-title="{{ __('shms.tar_close_shift') }}"
                            data-confirm="{{ __('shms.tar_close_shift_confirm') }}"
                            data-confirm-label="{{ __('shms.tar_close_reconcile') }}" data-confirm-variant="warning"
                            class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.tar_close_reconcile') }}</button>
                </div>
            </form>
        @endif
    </div>
</div>

{{-- Add tariff drawer --}}
@if($canApprove)
    <div id="addTariffDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addTariffDrawer-title">
        <div onclick="closeShmsDrawer('addTariffDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                <h2 id="addTariffDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.tar_add_tariff') }}</h2>
                <button type="button" onclick="closeShmsDrawer('addTariffDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <form method="POST" action="{{ route('billing.tariffs.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="tariffCode" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_code') }} *</label>
                        <input id="tariffCode" type="text" name="code" required placeholder="{{ __('shms.tar_code_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                    </div>
                    <div>
                        <label for="tariffTier" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_scope') }} *</label>
                        <select id="tariffTier" name="tier_scope" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                            <option value="all">{{ __('shms.tar_all_tiers') }}</option>
                            <option value="standard">{{ __('shms.tar_tier_standard') }}</option>
                            <option value="vip">{{ __('shms.tar_tier_vip') }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="tariffCategory" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_category') }} *</label>
                    <select id="tariffCategory" name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                        <option value="consultation">{{ __('shms.tar_cat_consultation') }}</option>
                        <option value="intake_kit">{{ __('shms.tar_cat_intake_kit') }}</option>
                        <option value="monthly_stay">{{ __('shms.tar_cat_monthly_stay') }}</option>
                        <option value="lab_screening">{{ __('shms.tar_cat_lab_screening') }}</option>
                        <option value="medication">{{ __('shms.tar_cat_medication') }}</option>
                        <option value="damage_fee">{{ __('shms.tar_cat_damage_fee') }}</option>
                    </select>
                </div>
                <div>
                    <label for="tariffName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_service_name') }} *</label>
                    <input id="tariffName" type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                </div>
                <div>
                    <label for="tariffPrice" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_default_price') }} *</label>
                    <input id="tariffPrice" type="number" name="default_price" required min="0" step="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                </div>
                <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('addTariffDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Tariff & Per-Centre Override Drawer (Finance Approve Only) --}}
    <div id="editTariffDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="editTariffDrawer-title">
        <div onclick="closeShmsDrawer('editTariffDrawer')" class="fixed inset-0 bg-slate-900/50"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between shrink-0">
                <div>
                    <h2 id="editTariffDrawer-title" class="text-sm font-bold text-[#0F172A]">Edit Service Price &amp; Overrides</h2>
                    <p id="editTariffCodeSub" class="text-[11px] font-mono text-slate-500"></p>
                </div>
                <button type="button" onclick="closeShmsDrawer('editTariffDrawer')" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">&times;</button>
            </div>
            <form id="editTariffForm" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Service Name *</label>
                    <input id="editTariffName" type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Category *</label>
                        <select id="editTariffCat" name="category" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="consultation">Consultation</option>
                            <option value="intake_kit">Intake Kit</option>
                            <option value="monthly_stay">Monthly Stay</option>
                            <option value="lab_screening">Lab Screening</option>
                            <option value="medication">Medication</option>
                            <option value="therapy">Therapy</option>
                            <option value="damage_fee">Damage Fee</option>
                            <option value="deposit">Deposit</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tier Scope *</label>
                        <select id="editTariffTier" name="tier_scope" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            <option value="all">All Tiers</option>
                            <option value="standard">Standard</option>
                            <option value="vip">VIP</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Default Price (TZS) *</label>
                    <input id="editTariffPrice" type="number" name="default_price" required min="0" step="100" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold">
                </div>
                @if(isset($allCentres) && $allCentres->isNotEmpty())
                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <div class="font-bold text-slate-700 uppercase text-[10.5px]">Per-Centre Price Overrides (Optional)</div>
                        @foreach($allCentres as $ac)
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-slate-600 font-medium">{{ $ac->name }} ({{ $ac->code }})</label>
                                <input type="number" min="0" step="100" name="centre_overrides[{{ $ac->id }}]" data-ov-centre="{{ $ac->id }}" placeholder="Default" class="w-32 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono text-right">
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('editTariffDrawer')" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] text-white font-bold cursor-pointer">Save Price Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openEditTariffDrawer(actionUrl, code, name, cat, tier, price, overrides) {
        document.getElementById('editTariffForm').action = actionUrl;
        document.getElementById('editTariffCodeSub').textContent = code;
        document.getElementById('editTariffName').value = name;
        document.getElementById('editTariffCat').value = cat;
        document.getElementById('editTariffTier').value = tier;
        document.getElementById('editTariffPrice').value = price;
        document.querySelectorAll('[data-ov-centre]').forEach(inp => {
            const cid = inp.getAttribute('data-ov-centre');
            inp.value = (overrides && overrides[cid] !== undefined) ? overrides[cid] : '';
        });
        openShmsDrawer('editTariffDrawer');
    }
    </script>
@endif
@endsection
