@extends('layouts.app')

@section('title', (app()->getLocale() === 'sw' ? 'Wagonjwa' : 'Patients') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $scopeLabel = $centreId === 0
        ? 'All Centres (' . $accessibleCentres->pluck('code')->implode(', ') . ')'
        : ($accessibleCentres->firstWhere('id', $centreId)?->name ?? 'Assigned Centre');

    $attentionCount = $pendingResidentialIntakes->count() + $observationHoldIntakes->count() + $attentionAdmissions->count();
    $arrivalsCount = $pendingResidentialIntakes->count();
    $allResidentsCount = (int) ($kpis['active_residents'] ?? $activeAdmissions->count());

    // If Doctor searched by name/ID on the default view and nothing matched the action queue, show All Residents matches smoothly
    $effectiveView = $viewMode;
    if ($search !== '' && $effectiveView === 'attention' && $attentionCount === 0 && $activeAdmissionsPaginated->total() > 0) {
        $effectiveView = 'all';
    }
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    {{-- Page Header: Clean, Enterprise, Zero Noise --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-bold text-[#0F172A]">{{ $sw ? 'Wagonjwa' : 'Patients' }}</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-semibold">
                {{ $scopeLabel }}
            </span>
        </div>

        <form method="GET" action="{{ route('clinical.doctor') }}" class="flex items-center gap-2">
            @if($effectiveView !== 'attention')
                <input type="hidden" name="view" value="{{ $effectiveView }}">
            @endif
            <div class="relative">
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ $sw ? 'Tafuta jina, namba au ref...' : 'Search patient, ID, or intake ref...' }}"
                       class="w-64 sm:w-72 rounded-xl border border-slate-200 bg-white pl-3.5 pr-3 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#0D9488] focus:ring-2 focus:ring-[#0D9488]/15 outline-none">
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                {{ $sw ? 'Tafuta' : 'Search' }}
            </button>
            @if($search !== '')
                <a href="{{ route('clinical.doctor', $effectiveView === 'attention' ? [] : ['view' => $effectiveView]) }}"
                   class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold">
                    {{ $sw ? 'Futa' : 'Reset' }}
                </a>
            @endif
        </form>
    </div>

    {{-- Cross-Centre Pending Arrivals Alert (Only when filtered to 1 centre and another assigned centre has waiting arrivals) --}}
    @if(($otherCentresPendingArrivalsCount ?? 0) > 0)
        <div class="bg-amber-50 border border-amber-300 rounded-xl px-4 py-2.5 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
            <span><strong>{{ $otherCentresPendingArrivalsCount }} arrival(s)</strong> awaiting Doctor review in your other assigned centre(s).</span>
            <a href="{{ route('clinical.doctor', ['centre_id' => 'all']) }}" class="px-3 py-1 rounded-lg bg-[#0F172A] text-white font-semibold hover:bg-slate-800">
                View All Centres &rarr;
            </a>
        </div>
    @endif

    {{-- Legacy OPD Visit Banner (Rendered ONLY when explicitly opened via ?opd_id=) --}}
    @if(isset($selectedOpdVisit) && $selectedOpdVisit)
        @php $opdClient = $selectedOpdVisit->client; @endphp
        <div class="bg-white border border-teal-200 rounded-2xl p-4 shadow-2xs text-xs flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] border border-teal-200 font-bold">{{ $selectedOpdVisit->visit_no }}</span>
                    <span class="font-bold text-[#0F172A] text-sm">{{ $opdClient?->displayName() }}</span>
                    @if($opdClient?->tribe)<span class="text-slate-500">&middot; {{ $opdClient->tribe }}</span>@endif
                </div>
                <div class="text-slate-600">
                    @if($opdClient?->substancesSummary())<strong>Substances:</strong> {{ $opdClient->substancesSummary() }}@endif
                    @if($opdClient?->substance_route) &middot; {{ $opdClient->substance_route }}@endif
                    @if($selectedOpdVisit->triage_notes) &middot; {{ $selectedOpdVisit->triage_notes }}@endif
                </div>
            </div>
            @if($opdClient)
                <a href="{{ route('clients.show', $opdClient) }}" class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold">Open Patient File &rarr;</a>
            @endif
        </div>
    @endif

    {{-- Clean 3-View Pill Tabs --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        @php
            $views = [
                'attention' => ['label' => $sw ? 'Wanaohitaji Daktari' : 'Needs Attention', 'count' => $attentionCount, 'tone' => 'teal'],
                'arrivals' => ['label' => $sw ? 'Wageni Wapya (Day-1)' : 'Waiting Arrivals', 'count' => $arrivalsCount, 'tone' => 'amber'],
                'all' => ['label' => $sw ? 'Wakazi Wote' : 'All Residents', 'count' => $allResidentsCount, 'tone' => 'slate'],
            ];
        @endphp
        @foreach($views as $vKey => $vMeta)
            @php $isActive = $effectiveView === $vKey; @endphp
            <a href="{{ route('clinical.doctor', array_filter(['view' => $vKey === 'attention' ? null : $vKey, 'q' => $search ?: null])) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $isActive ? 'bg-[#0F172A] text-white shadow-2xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                <span>{{ $vMeta['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md font-mono text-[10.5px] font-bold {{ $isActive ? 'bg-white/15 text-white' : ($vMeta['tone'] === 'amber' && $vMeta['count'] > 0 ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600') }}">
                    {{ $vMeta['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- SINGLE FULL-WIDTH PATIENTS TABLE (Zero Split-Pane! Click Any Patient -> Unified Patient Page) --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ $sw ? 'Mgonjwa' : 'Patient' }}</th>
                        <th scope="col" class="px-3 py-3">{{ $sw ? 'Kituo / Kitanda' : 'Centre / Ref' }}</th>
                        <th scope="col" class="px-3 py-3">{{ $sw ? 'Hali / Sababu' : 'Status / Clinical Context' }}</th>
                        <th scope="col" class="px-3 py-3">{{ $sw ? 'Dawa / Tahadhari' : 'Substance / Alerts' }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ $sw ? 'Hatua' : 'Action' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @if($effectiveView === 'attention' || $effectiveView === 'arrivals')
                        {{-- 1. New Arrivals Awaiting Day-1 Section R Clearance --}}
                        @foreach($pendingResidentialIntakes as $rIntake)
                            @php
                                $rClient = $rIntake->client;
                                $latestVital = $rClient?->nursingVitals
                                    ?->filter(fn ($v) => (int) $v->admission_intake_id === (int) $rIntake->id)
                                    ->sortByDesc('id')
                                    ->first();
                                $handoverSnippet = $rIntake->reason_for_rehab ?: $rIntake->administrative_notes;
                            @endphp
                            <tr class="hover:bg-teal-50/30 transition">
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('clients.show', ['client' => $rIntake->client_id, 'action' => 'clearance']) }}" class="flex items-center gap-3 group">
                                        <div class="w-9 h-9 rounded-xl {{ $rIntake->emergency_flag ? 'bg-red-50 text-[#DC2626] border border-red-200' : 'bg-amber-50 text-[#D97706] border border-amber-200' }} font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ $rClient?->initials() ?? 'CL' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#0F172A] group-hover:text-[#0D9488] transition">{{ $rClient?->displayName() }}</div>
                                            <div class="font-mono text-[11px] text-slate-500">
                                                {{ $rClient?->client_code }}@if($rClient?->gender) &middot; {{ ucfirst((string) $rClient->gender) }}{{ $rClient?->ageYears() !== null ? ', ' . $rClient->ageYears() . ' yrs' : '' }}@elseif($rClient?->ageYears() !== null) &middot; {{ $rClient->ageYears() }} yrs @endif
                                            </div>
                                        </div>
                                    </a>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="inline-block px-2 py-0.5 rounded bg-slate-100 font-mono text-[10.5px] font-bold text-slate-700">{{ $rIntake->centre?->code }}</span>
                                    <div class="font-mono text-[11px] text-slate-500 mt-1">{{ $rIntake->intake_ref }}</div>
                                </td>
                                <td class="px-3 py-3.5 max-w-sm">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-md {{ $rIntake->emergency_flag ? 'bg-[#DC2626] text-white' : 'bg-amber-100 text-amber-900' }} text-[10.5px] font-bold">
                                            {{ $rIntake->emergency_flag ? 'URGENT ARRIVAL' : 'New Arrival — Day-1 Clearance' }}
                                        </span>
                                        <span class="font-mono text-[10.5px] text-slate-400">{{ $rIntake->arrival_at?->format('d M H:i') }}</span>
                                    </div>
                                    @if($handoverSnippet)
                                        <div class="text-[11px] text-slate-600 mt-1 line-clamp-1" title="{{ $handoverSnippet }}">{{ $handoverSnippet }}</div>
                                    @endif
                                    @if($latestVital && ($latestVital->bp_systolic || $latestVital->pulse || $latestVital->temp_c))
                                        <div class="font-mono text-[10.5px] text-teal-700 font-semibold mt-0.5">
                                            Vitals: @if($latestVital->bp_systolic)BP {{ $latestVital->bp_systolic }}/{{ $latestVital->bp_diastolic }}@endif
                                            @if($latestVital->pulse) &middot; P {{ $latestVital->pulse }}@endif
                                            @if($latestVital->temp_c) &middot; T {{ $latestVital->temp_c }}&deg;C @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="font-medium text-slate-700">{{ $rClient?->primary_substance ?: '—' }}</div>
                                    @if($rClient?->allergies)
                                        <div class="text-[10.5px] font-bold text-[#DC2626] mt-0.5">ALLERGY: {{ $rClient->allergies }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('clients.show', ['client' => $rIntake->client_id, 'action' => 'clearance']) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold transition">
                                        {{ $sw ? 'Pima & Ruhusu' : 'Attend & Clear' }} &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach

                        @if($effectiveView === 'attention')
                            {{-- 2. Observation Holds (Post Day-1 Special Observation) --}}
                            @foreach($observationHoldIntakes as $oIntake)
                                @php $oClient = $oIntake->client; @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-4 py-3.5">
                                        <a href="{{ route('clients.show', $oIntake->client_id) }}" class="flex items-center gap-3 group">
                                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-[#D97706] border border-amber-200 font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ $oClient?->initials() ?? 'OB' }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-bold text-[#0F172A] group-hover:text-[#0D9488] transition">{{ $oClient?->displayName() }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">{{ $oClient?->client_code }}</div>
                                            </div>
                                        </a>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-block px-2 py-0.5 rounded bg-slate-100 font-mono text-[10.5px] font-bold text-slate-700">{{ $oIntake->centre?->code }}</span>
                                        <div class="font-mono text-[11px] text-slate-500 mt-1">{{ $oIntake->intake_ref }}</div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-[#D97706] text-[10.5px] font-bold">Special Observation Hold</span>
                                        @if($oIntake->doctor_clearance_summary)
                                            <div class="text-[11px] text-slate-600 mt-1 line-clamp-1">{{ $oIntake->doctor_clearance_summary }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <div class="font-medium text-slate-700">{{ $oClient?->primary_substance ?: '—' }}</div>
                                        @if($oClient?->allergies)
                                            <div class="text-[10.5px] font-bold text-[#DC2626] mt-0.5">ALLERGY: {{ $oClient->allergies }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <a href="{{ route('clients.show', $oIntake->client_id) }}"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-800 font-semibold transition">
                                            {{ $sw ? 'Fungua Faili' : 'Open Patient' }} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach

                            {{-- 3. Active Residents Needing Doctor Action --}}
                            @foreach($attentionAdmissions as $adm)
                                @php
                                    $c = $adm->client;
                                    $flagVital = $flaggedVitals->firstWhere('client_id', $adm->client_id);
                                    $pendLab = $pendingLabReviews->firstWhere('client_id', $adm->client_id);
                                    $obsStatus = $c?->latestAssessment?->observation_status;
                                    $humanLab = $pendLab
                                        ? preg_replace_callback('/\b(Hiv|Tb|Fbc|Lft|Rft|Uds|Hbsag|Hcv)\b/i', fn ($m) => strtoupper($m[1]), ucwords(str_replace('_', ' ', strtolower((string) $pendLab->test_type))))
                                        : '';
                                    $badge = $flagVital
                                        ? ['label' => 'Abnormal Vital', 'cls' => 'bg-red-50 text-[#DC2626] border border-red-200', 'detail' => 'BP ' . $flagVital->bp_systolic . '/' . $flagVital->bp_diastolic . ' · Pulse ' . $flagVital->pulse]
                                        : ($pendLab
                                            ? ['label' => 'Lab Result To Review', 'cls' => 'bg-amber-50 text-amber-900 border border-amber-200', 'detail' => $humanLab]
                                            : (in_array($obsStatus, ['detox_supervision', 'special_observation', 'high_watch'], true)
                                                ? ['label' => ucwords(str_replace('_', ' ', $obsStatus)), 'cls' => 'bg-teal-50 text-[#0F766E] border border-teal-200', 'detail' => 'Active medical watchlist']
                                                : ['label' => 'Follow-Up Review Due', 'cls' => 'bg-slate-100 text-slate-700 border border-slate-200', 'detail' => 'Scheduled clinical review']));
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="px-4 py-3.5">
                                        <a href="{{ route('clients.show', $adm->client_id) }}" class="flex items-center gap-3 group">
                                            <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ $c?->initials() ?? 'RS' }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-bold text-[#0F172A] group-hover:text-[#0D9488] transition">{{ $c?->displayName() }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">
                                                    {{ $c?->client_code }}@if($c?->gender) &middot; {{ ucfirst((string) $c->gender) }}{{ $c?->ageYears() !== null ? ', ' . $c->ageYears() . ' yrs' : '' }}@elseif($c?->ageYears() !== null) &middot; {{ $c->ageYears() }} yrs @endif
                                                </div>
                                            </div>
                                        </a>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-block px-2 py-0.5 rounded bg-slate-100 font-mono text-[10.5px] font-bold text-slate-700">{{ $adm->centre?->code }}</span>
                                        <div class="text-[11px] text-slate-500 mt-1">{{ $adm->bed?->displayLabel() ?? $adm->admission_code }}</div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-bold {{ $badge['cls'] }}">{{ $badge['label'] }}</span>
                                        <div class="text-[11px] text-slate-500 mt-1">{{ $badge['detail'] }}</div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <div class="font-medium text-slate-700">{{ $c?->primary_substance ?: '—' }}</div>
                                        @if($c?->allergies)
                                            <div class="text-[10.5px] font-bold text-[#DC2626] mt-0.5">ALLERGY: {{ $c->allergies }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <a href="{{ route('clients.show', $adm->client_id) }}"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-800 font-semibold transition">
                                            {{ $sw ? 'Fungua Faili' : 'Open Patient' }} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @endif

                        @if(($effectiveView === 'arrivals' && $pendingResidentialIntakes->isEmpty()) || ($effectiveView === 'attention' && $attentionCount === 0))
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="text-sm font-bold text-[#0F172A]">{{ $sw ? 'Hakuna foleni ya haraka hivi sasa' : 'All Clear' }}</div>
                                    <p class="text-xs text-slate-500 mt-1">
                                        @if($effectiveView === 'arrivals')
                                            {{ $sw ? 'Wageni wote wapya wameshakaguliwa na Daktari.' : 'All new arrivals have completed Day-1 Doctor assessment.' }}
                                        @else
                                            {{ $sw ? 'Hakuna mgeni mpya, kipimo au review inayokusubiri sasa. Fungua tab ya Wakazi Wote kutafuta mteja yeyote.' : 'No arrivals, unreviewed labs, abnormal vitals, or due reviews right now. Switch to All Residents to open any chart.' }}
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endif
                    @else
                        {{-- ALL RESIDENTS VIEW (Replaces duplicate Clients Directory for Doctor!) --}}
                        @forelse($activeAdmissionsPaginated as $adm)
                            @php
                                $c = $adm->client;
                                $obsStatus = $c?->latestAssessment?->observation_status;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('clients.show', $adm->client_id) }}" class="flex items-center gap-3 group">
                                        <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ $c?->initials() ?? 'RS' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#0F172A] group-hover:text-[#0D9488] transition">{{ $c?->displayName() }}</div>
                                            <div class="font-mono text-[11px] text-slate-500">
                                                {{ $c?->client_code }}@if($c?->gender) &middot; {{ ucfirst((string) $c->gender) }}{{ $c?->ageYears() !== null ? ', ' . $c->ageYears() . ' yrs' : '' }}@elseif($c?->ageYears() !== null) &middot; {{ $c->ageYears() }} yrs @endif
                                            </div>
                                        </div>
                                    </a>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="inline-block px-2 py-0.5 rounded bg-slate-100 font-mono text-[10.5px] font-bold text-slate-700">{{ $adm->centre?->code }}</span>
                                    <div class="text-[11px] text-slate-500 mt-1">{{ $adm->bed?->displayLabel() ?? $adm->admission_code }}</div>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10.5px] font-bold">
                                        Admitted &middot; Day {{ max(1, (int) ($adm->admitted_at?->diffInDays(now()) ?? 0) + 1) }}
                                    </span>
                                    @if($obsStatus && $obsStatus !== 'routine')
                                        <span class="ml-1 px-2 py-0.5 rounded-md bg-amber-50 text-[#D97706] border border-amber-200 text-[10px] font-bold">
                                            {{ ucwords(str_replace('_', ' ', $obsStatus)) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="font-medium text-slate-700">{{ $c?->primary_substance ?: '—' }}</div>
                                    @if($c?->allergies)
                                        <div class="text-[10.5px] font-bold text-[#DC2626] mt-0.5">ALLERGY: {{ $c->allergies }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('clients.show', $adm->client_id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-800 font-semibold transition">
                                        {{ $sw ? 'Fungua Faili' : 'Open Patient' }} &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                    {{ $sw ? 'Hakuna mteja aliyepatikana.' : 'No matching residents found.' }}
                                </td>
                            </tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>

        @if($effectiveView === 'all' && $activeAdmissionsPaginated->hasPages())
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
                {{ $activeAdmissionsPaginated->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
