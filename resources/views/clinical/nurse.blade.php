@extends('layouts.app')

@section('title', __('shms.nav_nurse') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $slots = [
        'morning' => ['label' => __('shms.slot_morning'), 'time' => '08:00'],
        'noon' => ['label' => __('shms.slot_noon'), 'time' => '13:00'],
        'evening' => ['label' => __('shms.slot_evening'), 'time' => '18:00'],
        'night' => ['label' => __('shms.slot_night'), 'time' => '21:00'],
    ];
    $slotDueAt = \Carbon\Carbon::parse($date . ' ' . ($slots[$slot]['time'] ?? '08:00'));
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
        'missed' => __('shms.mar_missed'),
    ];
    $marTones = [
        'given' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'refused' => 'bg-red-50 text-[#DC2626] border-red-200',
        'held' => 'bg-amber-50 text-[#D97706] border-amber-200',
        'missed' => 'bg-red-50 text-[#DC2626] border-red-200',
    ];
    $dueCount = $duePrescriptions->count();
    $doneCount = $administered->count();
    $currentCentreName = $accessibleCentres->firstWhere('id', $centreId)?->name ?? 'Assigned Centre';
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    {{-- Page Header: Clean, Spacious, Zero Clutter --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-xl font-bold text-[#0F172A]">{{ __('shms.nav_nurse') }}</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-semibold">
                {{ $currentCentreName }}
            </span>
            @if($lowStockPharmacy->isNotEmpty())
                <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}"
                   class="px-2.5 py-0.5 rounded-full bg-red-50 border border-red-200 text-[#DC2626] text-[11px] font-bold hover:bg-red-100 transition">
                    {{ __('shms.low_stock_count', ['count' => $lowStockPharmacy->count()]) }}
                </a>
            @endif
            @if($expiringPharmacy->isNotEmpty())
                <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}"
                   class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-[#D97706] text-[11px] font-bold hover:bg-amber-100 transition">
                    {{ __('shms.expiring_soon_count', ['count' => $expiringPharmacy->count()]) }}
                </a>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="openNurseVitalsDrawer('adm', '')"
                    class="px-3.5 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer transition">
                + {{ __('shms.record_vitals') }}
            </button>
            <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}"
               class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold transition">
                {{ __('shms.pharmacy_stock') }}
            </a>
        </div>
    </div>

    {{-- Clean 3-View Navigation Strip (Same Enterprise Architecture as Doctor Patients!) --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $views = [
                    'mar' => [
                        'label' => $sw ? 'Mzunguko wa Dawa (MAR)' : 'Medication Rounds (MAR)',
                        'badge' => $doneCount . '/' . $dueCount,
                        'highlight' => $dueCount > $doneCount,
                    ],
                    'arrivals' => [
                        'label' => $sw ? 'Wageni Wapya & Vitals' : 'Arrivals & Vitals Log',
                        'badge' => (string) $pendingResidentialIntakes->count(),
                        'highlight' => $pendingResidentialIntakes->isNotEmpty(),
                    ],
                    'residents' => [
                        'label' => $sw ? 'Wakazi Wote' : 'All Residents',
                        'badge' => (string) $activeAdmissions->count(),
                        'highlight' => false,
                    ],
                ];
            @endphp
            @foreach($views as $vKey => $vMeta)
                @php $isActive = $viewMode === $vKey; @endphp
                <a href="{{ route('clinical.nurse', array_filter(['view' => $vKey === 'mar' ? null : $vKey, 'centre_id' => $centreId, 'date' => $date, 'slot' => $slot])) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $isActive ? 'bg-[#0F172A] text-white shadow-2xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    <span>{{ $vMeta['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-md font-mono text-[10.5px] font-bold {{ $isActive ? 'bg-white/15 text-white' : ($vMeta['highlight'] ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600') }}">
                        {{ $vMeta['badge'] }}
                    </span>
                </a>
            @endforeach
        </div>

        @if($accessibleCentres->count() > 1)
            <form method="GET" action="{{ route('clinical.nurse') }}" class="flex items-center gap-2 text-xs">
                @if($viewMode !== 'mar')<input type="hidden" name="view" value="{{ $viewMode }}">@endif
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="slot" value="{{ $slot }}">
                <select name="centre_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    {{-- VIEW 1: MEDICATION ROUNDS (MAR) — FULL-WIDTH CLEAN TABLE --}}
    @if($viewMode === 'mar')
        <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            {{-- Shift & Date Toolbar --}}
            <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($slots as $sKey => $sMeta)
                        @php $sCount = $slotCounts[$sKey] ?? 0; @endphp
                        <a href="{{ route('clinical.nurse', ['centre_id' => $centreId, 'date' => $date, 'slot' => $sKey]) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-semibold transition {{ $slot === $sKey ? 'bg-[#0D9488] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                            <span>{{ $sMeta['label'] }}</span>
                            <span class="font-mono text-[10px] {{ $slot === $sKey ? 'text-teal-100' : 'text-slate-400' }}">({{ $sCount }})</span>
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" id="nurse-mar-filter" placeholder="{{ __('shms.filter_resident_drug') }}"
                           class="w-48 sm:w-56 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0D9488] outline-none">
                    <form method="GET" action="{{ route('clinical.nurse') }}" class="flex items-center">
                        <input type="hidden" name="centre_id" value="{{ $centreId }}">
                        <input type="hidden" name="slot" value="{{ $slot }}">
                        <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                               class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-700">
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/60 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('shms.resident') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('shms.medication') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('shms.administration') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('shms.vitals') }}</th>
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
                            <tr data-search="{{ strtolower(($rx->client?->full_name ?? '') . ' ' . ($rx->client?->client_code ?? '') . ' ' . $rx->drug_name . ' ' . ($rx->admission?->bed?->displayLabel() ?? '')) }}"
                                class="nurse-mar-row transition {{ $mar ? ($mar->status === 'given' ? 'bg-emerald-50/25' : 'bg-amber-50/25') : 'hover:bg-slate-50/70' }}">
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('clients.show', ['client' => $rx->client_id, 'tab' => 'vitals']) }}" class="flex items-center gap-3 group">
                                        <div class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0">
                                            {{ $rx->client?->initials() ?? 'CL' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-bold text-[#0F172A] group-hover:text-[#0D9488] transition">{{ $rx->client?->displayName() }}</span>
                                                @if($isDetox)<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">{{ __('shms.detox') }}</span>@endif
                                                @if($highCiwa)<span class="px-1.5 py-0.5 rounded bg-red-100 text-[#DC2626] text-[10px] font-bold font-mono">CIWA {{ $lv->withdrawal_score }}</span>@endif
                                            </div>
                                            <div class="font-mono text-[11px] text-slate-500">
                                                {{ $rx->client?->client_code }}{{ $rx->admission?->bed ? ' · ' . $rx->admission->bed->displayLabel() : '' }}
                                            </div>
                                        </div>
                                    </a>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="font-bold text-[#0F766E]">{{ $rx->drug_name }}</div>
                                    <div class="text-[11px] text-slate-600">{{ $rx->dosage }} ({{ $rx->route }})@if($rx->frequency_text) &middot; {{ $rx->frequency_text }}@endif</div>
                                    @if($rx->instructions)<div class="text-[10.5px] text-slate-500 mt-0.5">{{ $rx->instructions }}</div>@endif
                                </td>
                                <td class="px-3 py-3.5">
                                    @if($mar)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-md border text-[11px] font-bold {{ $statusTone }}">{{ $statusLabel }}</span>
                                            <span class="font-mono text-[11px] text-slate-500">{{ $mar->administered_at?->format('H:i') }}</span>
                                        </div>
                                        @if($mar->note)<div class="text-[11px] text-slate-500 mt-0.5">{{ $mar->note }}</div>@endif
                                    @else
                                        <div class="space-y-1">
                                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold {{ $isPastDue ? 'bg-red-50 text-[#DC2626] border border-red-200' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $isPastDue ? __('shms.overdue_by', ['time' => $fmtDuration($minutesDiff)]) : __('shms.due_in', ['time' => $fmtDuration($minutesDiff)]) }}
                                            </span>
                                            <form method="POST" action="{{ route('clinical.nurse.mar.store') }}" class="flex items-center gap-1.5 flex-nowrap">
                                                @csrf
                                                <input type="hidden" name="prescription_id" value="{{ $rx->id }}">
                                                <input type="hidden" name="scheduled_date" value="{{ $date }}">
                                                <input type="hidden" name="slot" value="{{ $slot }}">
                                                <input type="text" name="note" placeholder="{{ __('shms.notes') }}" class="w-24 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] focus:border-[#0D9488] outline-none">
                                                <button type="submit" name="status" value="given"
                                                        data-confirm="{{ __('shms.confirm_mar_given_message', ['resident' => $rx->client?->full_name]) }}"
                                                        data-confirm-title="{{ __('shms.confirm_mar_given_title') }}"
                                                        data-confirm-label="{{ __('shms.given') }}"
                                                        data-confirm-variant="primary"
                                                        class="px-2.5 py-1 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold whitespace-nowrap cursor-pointer">{{ __('shms.given') }}</button>
                                                <button type="submit" name="status" value="refused"
                                                        data-confirm="{{ __('shms.confirm_mar_refused_message') }}"
                                                        data-confirm-title="{{ __('shms.confirm_mar_refused_title') }}"
                                                        data-confirm-label="{{ __('shms.refused') }}"
                                                        data-confirm-variant="danger"
                                                        class="px-2.5 py-1 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white font-semibold whitespace-nowrap cursor-pointer">{{ __('shms.refused') }}</button>
                                                <button type="submit" name="status" value="held"
                                                        data-confirm="{{ __('shms.confirm_mar_held_message') }}"
                                                        data-confirm-title="{{ __('shms.confirm_mar_held_title') }}"
                                                        data-confirm-label="{{ __('shms.held') }}"
                                                        data-confirm-variant="primary"
                                                        class="px-2.5 py-1 rounded-lg bg-[#D97706] hover:bg-amber-700 text-white font-semibold whitespace-nowrap cursor-pointer">{{ __('shms.held') }}</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    @if($rx->admission_id)
                                        <button type="button" onclick="openNurseVitalsDrawer('adm', '{{ $rx->admission_id }}')"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            + {{ __('shms.vitals') }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <div class="text-sm font-bold text-[#0F172A]">{{ __('shms.no_doses_shift') }}</div>
                                    <p class="text-xs text-slate-500 mt-1">{{ $sw ? 'Hakuna dawa zilizopangwa kwa zamu hii.' : 'No scheduled prescriptions due for this shift.' }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    {{-- VIEW 2: DAY-1 ARRIVALS TRIAGE & RECENT VITALS LOG --}}
    @elseif($viewMode === 'arrivals')
        <div class="space-y-4">
            {{-- New Arrivals Waiting for Baseline Vitals before Doctor Section R --}}
            <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex items-center justify-between text-xs">
                    <span class="font-bold text-[#0F172A]">{{ $sw ? 'Wageni Wapya — Vipimo vya Awali (Kabla ya Daktari)' : 'New Arrivals — Baseline Vitals & Initial Triage' }}</span>
                    <span class="font-mono text-[11px] text-slate-500">{{ $pendingResidentialIntakes->count() }} {{ $sw ? 'wanasubiri' : 'waiting' }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-2.5">{{ $sw ? 'Mgeni' : 'Arrival' }}</th>
                                <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Maelezo ya Mapokezi' : 'Reception Handover' }}</th>
                                <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Vitals za Awali' : 'Baseline Vitals' }}</th>
                                <th scope="col" class="px-4 py-2.5 text-right">{{ $sw ? 'Hatua' : 'Action' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($pendingResidentialIntakes as $rIntake)
                                @php
                                    $rVital = $rIntake->client?->nursingVitals
                                        ?->filter(fn ($v) => (int) $v->admission_intake_id === (int) $rIntake->id)
                                        ->sortByDesc('id')
                                        ->first();
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('clients.show', $rIntake->client_id) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">{{ $rIntake->client?->displayName() }}</a>
                                        <div class="font-mono text-[11px] text-slate-500">
                                            {{ $rIntake->intake_ref }} &middot; {{ $rIntake->arrival_at?->format('d M H:i') }}
                                            @if($rIntake->emergency_flag)<span class="ml-1 px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[9.5px] font-bold">URGENT</span>@endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 text-slate-600 max-w-sm">
                                        {{ $rIntake->reason_for_rehab ?: ($rIntake->administrative_notes ?: '—') }}
                                    </td>
                                    <td class="px-3 py-3 font-mono text-[11px]">
                                        @if($rVital)
                                            <span class="text-teal-700 font-bold">BP {{ $rVital->bp_systolic ?? '-' }}/{{ $rVital->bp_diastolic ?? '-' }}</span>
                                            <span class="text-slate-600"> &middot; P {{ $rVital->pulse ?? '-' }} &middot; {{ $rVital->temp_c ?? '-' }}&deg;C</span>
                                        @else
                                            <span class="text-amber-700 font-sans font-semibold">Pending baseline vitals</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick="openNurseVitalsDrawer('intake', '{{ $rIntake->id }}')"
                                                    class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                                                + Record Vitals
                                            </button>
                                            <a href="{{ route('clients.show', $rIntake->client_id) }}"
                                               class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] text-slate-700 font-semibold">
                                                Open Chart &rarr;
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-slate-500">
                                        {{ $sw ? 'Hakuna mgeni mpya anayesubiri vitals za awali.' : 'No new arrivals awaiting baseline nursing vitals.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recent Vitals & Detox Monitoring Log --}}
            <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 text-xs font-bold text-[#0F172A]">
                    {{ __('shms.recent_vitals_detox') }}
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50/50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-2.5">{{ __('shms.resident') }}</th>
                                <th scope="col" class="px-3 py-2.5">BP / Pulse</th>
                                <th scope="col" class="px-3 py-2.5">Temp / Weight</th>
                                <th scope="col" class="px-3 py-2.5">CIWA / Alert</th>
                                <th scope="col" class="px-4 py-2.5 text-right">{{ __('shms.recorded') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentVitals as $v)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-2.5">
                                        <a href="{{ route('clients.show', ['client' => $v->client_id, 'tab' => 'vitals']) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">
                                            {{ $v->client?->displayName() }}
                                        </a>
                                    </td>
                                    <td class="px-3 py-2.5 font-mono text-slate-700">BP {{ $v->bp_systolic ?? '-' }}/{{ $v->bp_diastolic ?? '-' }} &middot; P {{ $v->pulse ?? '-' }}</td>
                                    <td class="px-3 py-2.5 font-mono text-slate-600">{{ $v->temp_c ?? '-' }}&deg;C &middot; {{ $v->weight_kg ?? '-' }} kg</td>
                                    <td class="px-3 py-2.5">
                                        @if($v->withdrawal_score !== null)
                                            <span class="px-2 py-0.5 rounded font-mono text-[10.5px] font-bold {{ $v->withdrawal_score >= 15 ? 'bg-red-100 text-[#DC2626]' : ($v->withdrawal_score >= 10 ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700') }}">
                                                CIWA {{ $v->withdrawal_score }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                        @if($v->is_abnormal_flagged)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-red-600 text-white text-[9.5px] font-bold">ABNORMAL</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono text-[11px] text-slate-500">
                                        {{ $v->recorded_at?->format('d M Y H:i') }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">{{ __('shms.no_vitals_logged') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    {{-- VIEW 3: ALL RESIDENTS (Replaces duplicate Clients Directory for Nurse!) --}}
    @else
        <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-bold text-[#0F172A]">{{ $sw ? 'Wakazi Wote' : 'All Active Residents' }} ({{ $activeAdmissionsPaginated->total() }})</span>
                <form method="GET" action="{{ route('clinical.nurse') }}" class="flex items-center gap-1.5">
                    <input type="hidden" name="view" value="residents">
                    <input type="hidden" name="centre_id" value="{{ $centreId }}">
                    <input type="search" name="q" value="{{ $search }}" placeholder="{{ $sw ? 'Tafuta jina au namba...' : 'Search resident or ID...' }}"
                           class="w-56 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0D9488] outline-none">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#0F172A] text-white font-semibold cursor-pointer">{{ $sw ? 'Tafuta' : 'Search' }}</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ $sw ? 'Mgonjwa' : 'Patient' }}</th>
                            <th scope="col" class="px-3 py-3">{{ $sw ? 'Kitanda' : 'Bed / Stay' }}</th>
                            <th scope="col" class="px-3 py-3">{{ $sw ? 'Vitals za Mwisho' : 'Latest Vitals' }}</th>
                            <th scope="col" class="px-3 py-3">{{ $sw ? 'Tahadhari' : 'Substance / Allergies' }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ $sw ? 'Hatua' : 'Action' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($activeAdmissionsPaginated as $adm)
                            @php
                                $c = $adm->client;
                                $lv = $c?->nursingVitals?->sortByDesc('recorded_at')->first();
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('clients.show', ['client' => $adm->client_id, 'tab' => 'vitals']) }}" class="flex items-center gap-3 group">
                                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ $c?->initials() ?? 'RS' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#0F172A] group-hover:text-[#0D9488] transition">{{ $c?->displayName() }}</div>
                                            <div class="font-mono text-[11px] text-slate-500">{{ $c?->client_code }}</div>
                                        </div>
                                    </a>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="font-semibold text-slate-700">{{ $adm->bed?->displayLabel() ?? $adm->admission_code }}</div>
                                    <div class="text-[11px] text-slate-500">Day {{ max(1, (int) ($adm->admitted_at?->diffInDays(now()) ?? 0) + 1) }}</div>
                                </td>
                                <td class="px-3 py-3.5 font-mono text-[11px]">
                                    @if($lv)
                                        <span class="text-slate-800 font-semibold">BP {{ $lv->bp_systolic ?? '-' }}/{{ $lv->bp_diastolic ?? '-' }}</span>
                                        <span class="text-slate-500"> &middot; P {{ $lv->pulse ?? '-' }}</span>
                                        <div class="text-[10px] text-slate-400">{{ $lv->recorded_at?->format('d M H:i') }}</div>
                                    @else
                                        <span class="text-slate-400 font-sans">No vitals yet</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="font-medium text-slate-700">{{ $c?->primary_substance ?: '—' }}</div>
                                    @if($c?->allergies)<div class="text-[10.5px] font-bold text-[#DC2626] mt-0.5">ALLERGY: {{ $c->allergies }}</div>@endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" onclick="openNurseVitalsDrawer('adm', '{{ $adm->id }}')"
                                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-700 font-semibold cursor-pointer">
                                            + Vitals
                                        </button>
                                        <a href="{{ route('clients.show', ['client' => $adm->client_id, 'tab' => 'vitals']) }}"
                                           class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-800 font-semibold">
                                            Open Patient &rarr;
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">{{ $sw ? 'Hakuna mkazi aliyepatikana.' : 'No active residents found.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($activeAdmissionsPaginated->hasPages())
                <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $activeAdmissionsPaginated->links() }}</div>
            @endif
        </div>
    @endif
</div>

{{-- Focused Single-Task Drawer: Record Vitals & Withdrawal Score (Residents OR New Arrivals) --}}
<div id="recordVitalsDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="recordVitalsDrawer-title">
    <div onclick="closeShmsDrawer('recordVitalsDrawer')" class="fixed inset-0 bg-slate-900/50"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 id="recordVitalsDrawer-title" class="text-sm font-bold text-[#0F172A]">{{ __('shms.nurse_record_vitals_detox_score') }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Abnormal thresholds automatically alert the centre Doctor.</p>
            </div>
            <button type="button" onclick="closeShmsDrawer('recordVitalsDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="{{ route('clinical.nurse.vitals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            @csrf
            @include('clients.partials.form-errors')

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="vitalsAdmSelect" class="font-semibold text-slate-700">{{ __('shms.client') }} *</label>
                    @if($pendingResidentialIntakes->isNotEmpty())
                        <div class="flex gap-1 text-[11px] font-semibold">
                            <button type="button" id="vModeAdmBtn" onclick="setNurseVitalsTarget('adm')" class="px-2 py-0.5 rounded bg-[#0F172A] text-white cursor-pointer">Residents</button>
                            <button type="button" id="vModeIntakeBtn" onclick="setNurseVitalsTarget('intake')" class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer">New Arrivals</button>
                        </div>
                    @endif
                </div>
                <select id="vitalsAdmSelect" name="admission_id" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                    @foreach($activeAdmissions as $adm)
                        <option value="{{ $adm->id }}">{{ $adm->client?->client_code }} — {{ $adm->client?->full_name }}</option>
                    @endforeach
                </select>
                @if($pendingResidentialIntakes->isNotEmpty())
                    <select id="vitalsIntakeSelect" name="admission_intake_id" disabled class="hidden w-full rounded-xl border border-amber-300 bg-amber-50/30 px-3 py-2 focus:border-[#0D9488] outline-none">
                        @foreach($pendingResidentialIntakes as $rIntake)
                            <option value="{{ $rIntake->id }}">{{ $rIntake->intake_ref }} — {{ $rIntake->client?->full_name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="v_bp_sys" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_bp_systolic') }}</label>
                    <input id="v_bp_sys" type="number" name="bp_systolic" min="60" max="260" placeholder="120" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label for="v_bp_dia" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_bp_diastolic') }}</label>
                    <input id="v_bp_dia" type="number" name="bp_diastolic" min="30" max="160" placeholder="80" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label for="v_pulse" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_pulse_bpm') }}</label>
                    <input id="v_pulse" type="number" name="pulse" min="30" max="220" placeholder="76" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label for="v_temp" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_temp_c') }}</label>
                    <input id="v_temp" type="number" step="0.1" name="temp_c" min="33" max="43" placeholder="36.8" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label for="v_weight" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_weight_kg') }}</label>
                    <input id="v_weight" type="number" step="0.1" name="weight_kg" min="20" max="250" placeholder="68.5" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label for="v_ciwa" class="block font-semibold text-slate-700 mb-1">{{ __('shms.nurse_ciwa_detox') }}</label>
                    <input id="v_ciwa" type="number" name="withdrawal_score" min="0" max="40" placeholder="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
            </div>

            <div>
                <label for="v_note" class="block font-semibold text-slate-700 mb-1">{{ __('shms.observation_note') }}</label>
                <textarea id="v_note" name="nursing_note" rows="3" placeholder="Nursing observations, symptoms, hydration..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('recordVitalsDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
function setNurseVitalsTarget(mode) {
    const admSel = document.getElementById('vitalsAdmSelect');
    const intakeSel = document.getElementById('vitalsIntakeSelect');
    const admBtn = document.getElementById('vModeAdmBtn');
    const intakeBtn = document.getElementById('vModeIntakeBtn');
    if (!admSel || !intakeSel) return;
    const isIntake = mode === 'intake';
    admSel.classList.toggle('hidden', isIntake);
    admSel.disabled = isIntake;
    admSel.required = !isIntake;
    intakeSel.classList.toggle('hidden', !isIntake);
    intakeSel.disabled = !isIntake;
    intakeSel.required = isIntake;
    if (admBtn && intakeBtn) {
        admBtn.className = isIntake ? 'px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer' : 'px-2 py-0.5 rounded bg-[#0F172A] text-white cursor-pointer';
        intakeBtn.className = isIntake ? 'px-2 py-0.5 rounded bg-[#0D9488] text-white cursor-pointer' : 'px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer';
    }
}

function openNurseVitalsDrawer(mode, id) {
    setNurseVitalsTarget(mode);
    if (mode === 'intake') {
        const sel = document.getElementById('vitalsIntakeSelect');
        if (sel && id) sel.value = id;
    } else {
        const sel = document.getElementById('vitalsAdmSelect');
        if (sel && id) sel.value = id;
    }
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
    @if($errors->any())
    openShmsDrawer('recordVitalsDrawer');
    @endif
})();
</script>
@endsection
