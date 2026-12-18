@extends('layouts.app')

@section('title', __('shms.nav_nurse') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $slots = [
        'morning' => __('shms.slot_morning'),
        'noon' => __('shms.slot_noon'),
        'evening' => __('shms.slot_evening'),
        'night' => __('shms.slot_night'),
    ];
    $slotClock = ['morning' => '08:00', 'noon' => '13:00', 'evening' => '18:00', 'night' => '21:00'];
    $slotDueAt = \Carbon\Carbon::parse($date . ' ' . ($slotClock[$slot] ?? '08:00'));
    $minutesDiff = (int) now()->diffInMinutes($slotDueAt, false);
    $fmtDuration = function (int $mins): string {
        $mins = abs($mins);
        $h = intdiv($mins, 60);
        $m = $mins % 60;
        return $h > 0 ? $h . 'h ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'm' : $m . 'm';
    };
    $latestVitalByClient = $recentVitals->groupBy('client_id')->map->first();
    $marLabels = [
        'given' => __('shms.given'),
        'refused' => __('shms.refused'),
        'held' => __('shms.held'),
    ];
    $marTones = [
        'given' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'refused' => 'bg-rose-100 text-rose-800 border-rose-200',
        'held' => 'bg-amber-100 text-amber-800 border-amber-200',
    ];
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $dueCount = $duePrescriptions->count();
    $doneCount = $administered->count();
    $pharmacyAlertCount = ($lowStockPharmacy?->count() ?? 0) + ($expiringPharmacy?->count() ?? 0);
@endphp

<div class="space-y-4">
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_nurse') }}</h1>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                MAR {{ $doneCount }}/{{ $dueCount }}
            </span>
            @if($lowStockPharmacy->isNotEmpty())
                <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}"
                   class="px-2 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 text-[11px] font-bold inline-flex items-center gap-1 hover:bg-red-100"
                   title="{{ __('shms.low_stock_alert') }}: {{ $lowStockPharmacy->pluck('item_name')->join(', ') }}">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    {{ __('shms.low_stock_count', ['count' => $lowStockPharmacy->count()]) }}
                </a>
            @endif
            @if($expiringPharmacy->isNotEmpty())
                <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}"
                   class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold inline-flex items-center gap-1 hover:bg-amber-100"
                   title="{{ __('shms.expiring_soon') }}: {{ $expiringPharmacy->map(fn ($b) => $b->item?->item_name . ' (' . $b->expiry_date?->format('d M Y') . ')')->join(', ') }}">
                    {{ __('shms.expiring_soon_count', ['count' => $expiringPharmacy->count()]) }}
                </a>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="openShmsDrawer('recordVitalsDrawer')"
                    class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                + {{ __('shms.record_vitals') }}
            </button>
            <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}"
               class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white text-slate-800 text-xs font-semibold hover:bg-slate-50">
                {{ __('shms.pharmacy_stock') }}
            </a>
        </div>
    </div>

    {{-- Shift / slot bar --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-1" role="navigation" aria-label="{{ __('shms.administration') }}">
            @foreach($slots as $slotKey => $slotLabel)
                <a href="{{ route('clinical.nurse', ['centre_id' => $centreId, 'date' => $date, 'slot' => $slotKey]) }}"
                   aria-current="{{ $slot === $slotKey ? 'page' : 'false' }}"
                   class="px-3 py-1.5 min-h-[34px] inline-flex items-center rounded-lg font-semibold transition {{ $slot === $slotKey ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $slotLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('clinical.nurse') }}" class="flex items-center gap-2">
            <input type="hidden" name="slot" value="{{ $slot }}">
            <label for="nurseCentre" class="sr-only">{{ __('shms.centre') }}</label>
            <select id="nurseCentre" name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[34px] bg-white font-semibold text-slate-700">
                @foreach($accessibleCentres as $c)
                    <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                @endforeach
            </select>
            <label for="nurseDate" class="sr-only">{{ __('shms.date') }}</label>
            <input id="nurseDate" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[34px] bg-white font-mono">
        </form>
    </div>

    <div class="grid lg:grid-cols-3 gap-4 items-start">
        {{-- MAR Queue --}}
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-bold text-slate-900">{{ $slots[$slot] ?? ucfirst($slot) }} &mdash; <span class="font-mono">{{ \Carbon\Carbon::parse($date)->format('d M Y') }}</span></span>
                <div class="flex items-center gap-2">
                    <label for="nurse-mar-filter" class="sr-only">{{ __('shms.filter_resident_drug') }}</label>
                    <input type="search" id="nurse-mar-filter" placeholder="{{ __('shms.filter_resident_drug') }}"
                           class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 min-h-[32px] text-xs w-48">
                    <span class="font-mono text-[11px] text-slate-500">{{ $dueCount }} {{ __('shms.mar_due') }}</span>
                </div>
            </div>

            {{-- Desktop table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.nurse_mar_caption') }}</caption>
                    <thead class="sticky top-0 z-10 text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.resident') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.medication') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.administration') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.vitals') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($duePrescriptions as $rx)
                            @php
                                $mar = $administered->get($rx->id);
                                $isDetox = $rx->admission?->admitted_at && $rx->admission->admitted_at->diffInDays(now()) <= 14;
                                $lv = $latestVitalByClient->get($rx->client_id);
                                $highCiwa = $lv && $lv->withdrawal_score !== null && $lv->withdrawal_score >= 10;
                                $isPastDue = ! $mar && $minutesDiff < 0;
                                $statusLabel = $mar ? ($marLabels[$mar->status] ?? ucfirst((string) $mar->status)) : null;
                                $statusTone = $mar ? ($marTones[$mar->status] ?? 'bg-slate-100 text-slate-600 border-slate-200') : '';
                            @endphp
                            <tr data-search="{{ strtolower($rx->client->full_name . ' ' . $rx->client->client_code . ' ' . $rx->drug_name . ' ' . ($rx->admission?->bed?->displayLabel() ?? '')) }}"
                                class="nurse-mar-row {{ $mar ? ($mar->status === 'given' ? 'bg-emerald-50/30' : 'bg-amber-50/30') : '' }}">
                                <td class="py-2.5 px-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('clients.show', ['client' => $rx->client_id, 'tab' => 'vitals']) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">
                                            {{ $rx->client->full_name }}
                                        </a>
                                        @if($isDetox)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">{{ __('shms.detox') }}</span>
                                        @endif
                                        @if($highCiwa)
                                            <span class="px-1.5 py-0.5 rounded {{ $lv->withdrawal_score >= 15 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }} text-[10px] font-bold font-mono">
                                                CIWA {{ $lv->withdrawal_score }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-500">
                                        {{ $rx->client->client_code }}{{ $rx->admission?->bed ? ' • ' . $rx->admission->bed->displayLabel() : '' }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-[#0F766E]">{{ $rx->drug_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $rx->dosage }} ({{ $rx->route }})</div>
                                    @if($rx->instructions)
                                        <div class="text-[10px] text-slate-500 mt-0.5">{{ $rx->instructions }}</div>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($mar)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded border text-[11px] font-bold {{ $statusTone }}">
                                                {{ $statusLabel }}
                                            </span>
                                            <span class="font-mono text-[11px] text-slate-500">{{ $mar->administered_at?->format('H:i') }}</span>
                                        </div>
                                        @if($mar->note)
                                            <div class="text-[10px] text-slate-500 mt-0.5">{{ $mar->note }}</div>
                                        @endif
                                    @else
                                        <div class="mb-1.5">
                                            @if($isPastDue)
                                                <span class="px-2 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 text-[10.5px] font-bold">
                                                    {{ __('shms.overdue_by', ['time' => $fmtDuration($minutesDiff)]) }}
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[10.5px] font-semibold">
                                                    {{ __('shms.due_in', ['time' => $fmtDuration($minutesDiff)]) }}
                                                </span>
                                            @endif
                                        </div>
                                        <form method="POST" action="{{ route('clinical.nurse.mar.store') }}" data-mar-form class="flex flex-wrap items-center gap-1">
                                            @csrf
                                            <input type="hidden" name="prescription_id" value="{{ $rx->id }}">
                                            <input type="hidden" name="scheduled_date" value="{{ $date }}">
                                            <input type="hidden" name="slot" value="{{ $slot }}">
                                            <label class="sr-only" for="mar-note-{{ $rx->id }}">{{ __('shms.notes') }}</label>
                                            <input id="mar-note-{{ $rx->id }}" type="text" name="note" placeholder="{{ __('shms.notes') }}" class="rounded border border-slate-200 px-2 py-1 min-h-[32px] text-[11px] w-24">
                                            <button type="submit" name="status" value="given"
                                                    data-confirm="{{ __('shms.confirm_mar_given_message', ['resident' => $rx->client->full_name]) }}"
                                                    data-confirm-title="{{ __('shms.confirm_mar_given_title') }}"
                                                    data-confirm-label="{{ __('shms.given') }}"
                                                    data-confirm-variant="primary"
                                                    class="px-2 py-1 min-h-[32px] rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">{{ __('shms.given') }}</button>
                                            <button type="submit" name="status" value="refused"
                                                    data-confirm="{{ __('shms.confirm_mar_refused_message') }}"
                                                    data-confirm-title="{{ __('shms.confirm_mar_refused_title') }}"
                                                    data-confirm-label="{{ __('shms.refused') }}"
                                                    data-confirm-variant="danger"
                                                    class="px-2 py-1 min-h-[32px] rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold cursor-pointer">{{ __('shms.refused') }}</button>
                                            <button type="submit" name="status" value="held"
                                                    data-confirm="{{ __('shms.confirm_mar_held_message') }}"
                                                    data-confirm-title="{{ __('shms.confirm_mar_held_title') }}"
                                                    data-confirm-label="{{ __('shms.held') }}"
                                                    data-confirm-variant="primary"
                                                    class="px-2 py-1 min-h-[32px] rounded bg-amber-500 hover:bg-amber-600 text-white font-semibold cursor-pointer">{{ __('shms.held') }}</button>
                                        </form>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    @if($rx->admission_id)
                                        <button type="button" onclick="openNurseVitalsFor('{{ $rx->admission_id }}')"
                                                class="px-2 py-1 min-h-[32px] rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            + {{ __('shms.vitals') }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 px-3 text-center text-slate-500">
                                    <svg class="w-8 h-8 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    <p class="text-xs font-medium">{{ __('shms.no_doses_shift') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile MAR cards --}}
            <div class="md:hidden divide-y divide-slate-100">
                @forelse($duePrescriptions as $rx)
                    @php
                        $mar = $administered->get($rx->id);
                        $isDetox = $rx->admission?->admitted_at && $rx->admission->admitted_at->diffInDays(now()) <= 14;
                        $lv = $latestVitalByClient->get($rx->client_id);
                        $highCiwa = $lv && $lv->withdrawal_score !== null && $lv->withdrawal_score >= 10;
                        $isPastDue = ! $mar && $minutesDiff < 0;
                        $statusLabel = $mar ? ($marLabels[$mar->status] ?? ucfirst((string) $mar->status)) : null;
                        $statusTone = $mar ? ($marTones[$mar->status] ?? 'bg-slate-100 text-slate-600 border-slate-200') : '';
                    @endphp
                    <div data-search="{{ strtolower($rx->client->full_name . ' ' . $rx->client->client_code . ' ' . $rx->drug_name . ' ' . ($rx->admission?->bed?->displayLabel() ?? '')) }}"
                         class="nurse-mar-row p-3.5 space-y-2 {{ $mar ? ($mar->status === 'given' ? 'bg-emerald-50/30' : 'bg-amber-50/30') : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('clients.show', ['client' => $rx->client_id, 'tab' => 'vitals']) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">{{ $rx->client->full_name }}</a>
                                <div class="font-mono text-[10px] text-slate-500">{{ $rx->client->client_code }}{{ $rx->admission?->bed ? ' • ' . $rx->admission->bed->displayLabel() : '' }}</div>
                            </div>
                            <div class="flex flex-wrap gap-1 justify-end shrink-0">
                                @if($isDetox)<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">{{ __('shms.detox') }}</span>@endif
                                @if($highCiwa)<span class="px-1.5 py-0.5 rounded {{ $lv->withdrawal_score >= 15 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }} text-[10px] font-bold font-mono">{{ __('shms.ciwa_short') }} {{ $lv->withdrawal_score }}</span>@endif
                            </div>
                        </div>
                        <div>
                            <span class="font-semibold text-[#0F766E]">{{ $rx->drug_name }}</span>
                            <span class="text-[11px] text-slate-500 ml-1">{{ $rx->dosage }} ({{ $rx->route }})</span>
                        </div>
                        @if($mar)
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded border text-[11px] font-bold {{ $statusTone }}">{{ $statusLabel }}</span>
                                <span class="font-mono text-[11px] text-slate-500">{{ $mar->administered_at?->format('H:i') }}</span>
                            </div>
                            @if($mar->note)<div class="text-[10px] text-slate-500">{{ $mar->note }}</div>@endif
                        @else
                            <div>
                                @if($isPastDue)
                                    <span class="px-2 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 text-[10.5px] font-bold">{{ __('shms.overdue_by', ['time' => $fmtDuration($minutesDiff)]) }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[10.5px] font-semibold">{{ __('shms.due_in', ['time' => $fmtDuration($minutesDiff)]) }}</span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('clinical.nurse.mar.store') }}" data-mar-form class="mt-2 space-y-2">
                                @csrf
                                <input type="hidden" name="prescription_id" value="{{ $rx->id }}">
                                <input type="hidden" name="scheduled_date" value="{{ $date }}">
                                <input type="hidden" name="slot" value="{{ $slot }}">
                                <label class="sr-only" for="mar-m-note-{{ $rx->id }}">{{ __('shms.notes') }}</label>
                                <input id="mar-m-note-{{ $rx->id }}" type="text" name="note" placeholder="{{ __('shms.notes') }}" class="w-full rounded border border-slate-200 px-2 py-1.5 min-h-[34px] text-[11px]">
                                <div class="grid grid-cols-3 gap-1.5">
                                    <button type="submit" name="status" value="given"
                                            data-confirm="{{ __('shms.confirm_mar_given_message', ['resident' => $rx->client->full_name]) }}"
                                            data-confirm-title="{{ __('shms.confirm_mar_given_title') }}"
                                            data-confirm-label="{{ __('shms.given') }}"
                                            data-confirm-variant="primary"
                                            class="px-2 py-1.5 min-h-[36px] rounded bg-emerald-600 text-white font-bold text-[11px] cursor-pointer">{{ __('shms.given') }}</button>
                                    <button type="submit" name="status" value="refused"
                                            data-confirm="{{ __('shms.confirm_mar_refused_message') }}"
                                            data-confirm-title="{{ __('shms.confirm_mar_refused_title') }}"
                                            data-confirm-label="{{ __('shms.refused') }}"
                                            data-confirm-variant="danger"
                                            class="px-2 py-1.5 min-h-[36px] rounded bg-rose-600 text-white font-semibold text-[11px] cursor-pointer">{{ __('shms.refused') }}</button>
                                    <button type="submit" name="status" value="held"
                                            data-confirm="{{ __('shms.confirm_mar_held_message') }}"
                                            data-confirm-title="{{ __('shms.confirm_mar_held_title') }}"
                                            data-confirm-label="{{ __('shms.held') }}"
                                            data-confirm-variant="primary"
                                            class="px-2 py-1.5 min-h-[36px] rounded bg-amber-500 text-white font-semibold text-[11px] cursor-pointer">{{ __('shms.held') }}</button>
                                </div>
                            </form>
                        @endif
                        @if($rx->admission_id)
                            <button type="button" onclick="openNurseVitalsFor('{{ $rx->admission_id }}')" class="w-full px-2 py-1.5 min-h-[36px] rounded border border-slate-300 bg-white text-slate-700 text-[11px] font-semibold cursor-pointer">+ {{ __('shms.vitals') }}</button>
                        @endif
                    </div>
                @empty
                    <div class="px-4 py-10 text-center text-slate-500">
                        <p class="text-xs font-medium">{{ __('shms.no_doses_shift') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Recent Vitals --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-900">
                {{ __('shms.recent_vitals_detox') }}
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentVitals as $v)
                    <div class="py-2.5 px-3">
                        <div class="flex justify-between font-semibold text-slate-900 gap-2 text-xs">
                            <span class="truncate">{{ $v->client?->full_name }}</span>
                            <span class="font-mono text-[10px] text-slate-500 shrink-0">{{ $v->recorded_at->format('d M Y H:i') }}</span>
                        </div>
                        <div class="font-mono text-[11px] text-slate-600 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span>BP {{ $v->bp_systolic ?? '-' }}/{{ $v->bp_diastolic ?? '-' }}</span>
                            <span>P {{ $v->pulse ?? '-' }}</span>
                            <span>{{ $v->temp_c ?? '-' }}°C</span>
                            @if($v->withdrawal_score !== null)
                                <span class="px-1.5 py-0.5 rounded font-bold {{ $v->withdrawal_score >= 15 ? 'bg-rose-100 text-rose-800' : ($v->withdrawal_score >= 10 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                    CIWA {{ $v->withdrawal_score }}
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-500 text-xs">
                        <p class="font-medium">{{ __('shms.no_vitals_logged') }}</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Record Vitals Drawer --}}
<div id="recordVitalsDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="recordVitalsDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('recordVitalsDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="recordVitalsDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.nurse_record_vitals_detox_score') }}</h2>
            <button type="button" onclick="closeShmsDrawer('recordVitalsDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('clinical.nurse.vitals.store') }}" class="flex-1 min-h-0 flex flex-col text-xs">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                @include('clients.partials.form-errors')
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="vitalsAdmSelect" class="font-semibold text-slate-700">{{ __('shms.client') }} *</label>
                        @if($triageOpdVisits->isNotEmpty())
                            <div class="flex gap-1 text-[11px] font-bold" role="group" aria-label="{{ __('shms.client') }}">
                                <button type="button" id="vModeAdmBtn" onclick="setVitalsMode('adm')" aria-pressed="true" class="px-2 py-0.5 rounded bg-[#0F172A] text-white cursor-pointer">{{ __('shms.nurse_residents') }}</button>
                                <button type="button" id="vModeOpdBtn" onclick="setVitalsMode('opd')" aria-pressed="false" class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer">{{ __('shms.doc_opd') }}</button>
                            </div>
                        @endif
                    </div>
                    <select id="vitalsAdmSelect" name="admission_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($activeAdmissions as $adm)
                            <option value="{{ $adm->id }}" @selected((int) old('admission_id') === $adm->id)>{{ $adm->client->client_code }} — {{ $adm->client->full_name }}</option>
                        @endforeach
                    </select>
                    @if($triageOpdVisits->isNotEmpty())
                        <label for="vitalsOpdSelect" class="sr-only">{{ __('shms.doc_opd') }}</label>
                        <select id="vitalsOpdSelect" name="opd_consultation_id" disabled class="hidden w-full rounded-lg border border-blue-300 px-3 py-2 bg-blue-50/40">
                            @foreach($triageOpdVisits as $ov)
                                <option value="{{ $ov->id }}">{{ $ov->visit_no }} — {{ $ov->client->full_name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="v_bp_sys" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_bp_systolic') }}</label>
                        <input id="v_bp_sys" type="number" name="bp_systolic" value="{{ old('bp_systolic') }}" min="60" max="260" inputmode="numeric" placeholder="120" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label for="v_bp_dia" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_bp_diastolic') }}</label>
                        <input id="v_bp_dia" type="number" name="bp_diastolic" value="{{ old('bp_diastolic') }}" min="30" max="160" inputmode="numeric" placeholder="80" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label for="v_pulse" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_pulse_bpm') }}</label>
                        <input id="v_pulse" type="number" name="pulse" value="{{ old('pulse') }}" min="30" max="220" inputmode="numeric" placeholder="76" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label for="v_temp" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_temp_c') }}</label>
                        <input id="v_temp" type="number" step="0.1" name="temp_c" value="{{ old('temp_c') }}" min="33" max="43" inputmode="decimal" placeholder="36.8" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label for="v_weight" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_weight_kg') }}</label>
                        <input id="v_weight" type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg') }}" min="20" max="250" inputmode="decimal" placeholder="68.5" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label for="v_ciwa" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_ciwa_detox') }}</label>
                        <input id="v_ciwa" type="number" name="withdrawal_score" value="{{ old('withdrawal_score') }}" min="0" max="60" inputmode="numeric" placeholder="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>

                <div>
                    <label for="v_note" class="block font-semibold text-slate-700 mb-1">{{ __('shms.observation_note') }}</label>
                    <textarea id="v_note" name="nursing_note" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('nursing_note') }}</textarea>
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('recordVitalsDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
function setVitalsMode(mode) {
    const admSel = document.getElementById('vitalsAdmSelect');
    const opdSel = document.getElementById('vitalsOpdSelect');
    const admBtn = document.getElementById('vModeAdmBtn');
    const opdBtn = document.getElementById('vModeOpdBtn');
    if (!admSel || !opdSel) return;
    const isOpd = mode === 'opd';
    admSel.classList.toggle('hidden', isOpd);
    admSel.disabled = isOpd;
    admSel.required = !isOpd;
    opdSel.classList.toggle('hidden', !isOpd);
    opdSel.disabled = !isOpd;
    opdSel.required = isOpd;
    if (admBtn && opdBtn) {
        admBtn.className = isOpd ? 'px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer' : 'px-2 py-0.5 rounded bg-[#0F172A] text-white cursor-pointer';
        opdBtn.className = isOpd ? 'px-2 py-0.5 rounded bg-[#0D9488] text-white cursor-pointer' : 'px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer';
        admBtn.setAttribute('aria-pressed', isOpd ? 'false' : 'true');
        opdBtn.setAttribute('aria-pressed', isOpd ? 'true' : 'false');
    }
}

function openNurseVitalsFor(admissionId) {
    setVitalsMode('adm');
    const admSel = document.getElementById('vitalsAdmSelect');
    if (admSel && admissionId) admSel.value = admissionId;
    openShmsDrawer('recordVitalsDrawer');
}

(function () {
    const f = document.getElementById('nurse-mar-filter');
    if (f) {
        f.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.nurse-mar-row').forEach(el => {
                el.classList.toggle('hidden', !!q && !(el.dataset.search || '').includes(q));
            });
        });
    }
})();

(function () {
    document.querySelectorAll('form[data-mar-form] button[name="status"]').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = this.form;
            if (!form) return;
            form.dataset.confirm = this.dataset.confirm || '';
            form.dataset.confirmTitle = this.dataset.confirmTitle || '';
            form.dataset.confirmLabel = this.dataset.confirmLabel || '';
            form.dataset.confirmVariant = this.dataset.confirmVariant || 'primary';
        });
    });
})();

(function () {
    @if($errors->any())
    openShmsDrawer('recordVitalsDrawer');
    @endif
})();
</script>
@endsection
