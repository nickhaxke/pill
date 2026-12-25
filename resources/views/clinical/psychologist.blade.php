@extends('layouts.app')

@section('title', __('shms.nav_psychologist') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canConfidential = $canConfidential ?? false;
    $isCounsellor = $isCounsellor ?? (! $canConfidential);
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $lockIcon = '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>';
    $riskLabels = ['low' => __('shms.risk_low'), 'medium' => __('shms.risk_medium'), 'high' => __('shms.risk_high')];
    $riskTones = [
        'low' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'medium' => 'bg-amber-50 text-amber-800 border-amber-200',
        'high' => 'bg-red-50 text-red-700 border-red-200',
    ];
    $modeLabels = ['individual' => __('shms.mode_individual'), 'group' => __('shms.mode_group'), 'family' => __('shms.mode_family')];
    $latestSession = $selectedClient?->therapySessions?->first();
    $latestAssessment = $selectedClient?->latestAssessment;
    $queueRiskCount = $activeAdmissions->filter(fn ($a) => $a->client?->latestAssessment && ($a->client->latestAssessment->isHighSuicideRisk() || $a->client->latestAssessment->isHighWithdrawalRisk()))->count();
@endphp

<div class="space-y-4">
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-lg font-bold text-slate-900">{{ $isCounsellor ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}</h1>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                {{ $activeAdmissions->count() }} {{ __('shms.psych_residents') }}
            </span>
            @if($queueRiskCount > 0)
                <span class="px-2 py-0.5 rounded bg-red-50 border border-red-200 text-red-700 text-[11px] font-bold inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    {{ $queueRiskCount }} {{ __('shms.psych_high_risk') }}
                </span>
            @endif
        </div>

        <form method="GET" action="{{ route('clinical.psychologist') }}" class="flex items-center gap-2 text-xs">
            <label for="psychCentre" class="sr-only">{{ __('shms.centre') }}</label>
            <select id="psychCentre" name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[34px] bg-white font-semibold text-slate-700">
                @foreach($accessibleCentres as $c)
                    <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                @endforeach
            </select>
            @if($selectedClient)
                <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 min-h-[34px] inline-flex items-center rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold">
                    {{ __('shms.client_360') }} &rarr;
                </a>
            @endif
        </form>
    </div>

    {{-- Two-column layout --}}
    <div class="grid lg:grid-cols-12 gap-4 items-start">
        {{-- Residents queue --}}
        <div class="lg:col-span-4 xl:col-span-3 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="p-2.5 bg-slate-50 border-b border-slate-200 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-900">{{ __('shms.active_residents_list') }}</span>
                    <span class="font-mono text-[11px] text-slate-500">{{ $activeAdmissions->count() }}</span>
                </div>
                <label for="psych-client-filter" class="sr-only">{{ __('shms.filter_name_code') }}</label>
                <input type="search" id="psych-client-filter" placeholder="{{ __('shms.filter_name_code') }}"
                       class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 min-h-[34px] text-xs">
            </div>
            <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto">
                @forelse($activeAdmissions as $adm)
                    @php
                        $isSel = $selectedClient && $selectedClient->id === $adm->client_id;
                        $qAssess = $adm->client?->latestAssessment;
                        $qHigh = $qAssess && ($qAssess->isHighSuicideRisk() || $qAssess->isHighWithdrawalRisk());
                    @endphp
                    <a href="{{ route('clinical.psychologist', ['centre_id' => $centreId, 'client_id' => $adm->client_id]) }}"
                       data-search="{{ strtolower($adm->client->client_code . ' ' . $adm->client->full_name) }}"
                       aria-current="{{ $isSel ? 'true' : 'false' }}"
                       class="psych-queue-row block px-3.5 py-2.5 text-xs transition {{ $isSel ? 'bg-teal-50/70 border-l-3 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 truncate">{{ $adm->client->full_name }}</span>
                            <span class="font-mono text-[10px] shrink-0 {{ $adm->isInProbation() ? 'text-amber-700 font-bold' : 'text-slate-500' }}">
                                {{ $adm->isInProbation() ? 'P '.$adm->stayDayCount().'/90' : 'D'.$adm->stayDayCount() }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 mt-0.5">
                            <span class="font-mono text-[11px] text-slate-500">{{ $adm->client->client_code }}</span>
                            @if($qHigh)
                                <span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[9.5px] font-bold">
                                    {{ $qAssess->isHighSuicideRisk() ? __('shms.suicide_risk_high') : __('shms.withdrawal_risk_label') }}
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500">
                        <p class="font-medium">{{ __('shms.no_active_residents') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Therapy desk --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-4">
            @if(!$selectedClient || !$selectedAdmission)
                <div class="bg-white border border-slate-200 rounded-xl p-12 text-center">
                    <svg class="w-10 h-10 mx-auto mb-3 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 21l1.8-4.8A7.9 7.9 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    <p class="text-xs font-medium text-slate-600">{{ __('shms.select_resident_left') }}</p>
                </div>
            @else
                {{-- Resident header --}}
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $selectedClient->displayName() }}</h2>
                            <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $selectedClient->client_code }}</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-mono font-semibold {{ $selectedAdmission->isInProbation() ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-teal-50 text-[#0F766E] border border-teal-200' }}">
                                {{ $selectedAdmission->isInProbation() ? __('shms.probation').' '.$selectedAdmission->stayDayCount().'/90d' : __('shms.days').' '.$selectedAdmission->stayDayCount() }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $selectedClient->substancesSummary() }}</div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <a href="{{ route('clients.show', ['client' => $selectedClient->id, 'tab' => 'assessment']) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">
                            {{ __('shms.pimifo_assessment') }}
                        </a>
                        <a href="{{ route('clients.show', ['client' => $selectedClient->id, 'tab' => 'itp']) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">
                            {{ __('shms.treatment_plan_itp') }}
                        </a>
                        <button type="button" onclick="openShmsDrawer('logTherapyDrawer')" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                            + {{ __('shms.log_session') }}
                        </button>
                    </div>
                </div>

                @if(!$canConfidential)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 text-xs flex items-start gap-2">
                        {!! $lockIcon !!}
                        <span>{{ __('shms.access_note') }}</span>
                    </div>
                @endif

                {{-- Risk Summary --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs p-4">
                    <h3 class="text-xs font-bold text-slate-900 mb-2.5">{{ __('shms.risk_summary') }}</h3>
                    <div class="grid sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/60">
                            <div class="text-[11px] font-semibold text-slate-500 mb-1.5">{{ __('shms.pimifo_assessment') }}</div>
                            @if($latestAssessment)
                                <div class="flex flex-wrap gap-1.5">
                                    @if($latestAssessment->isHighSuicideRisk())
                                        <span class="px-2 py-0.5 rounded bg-red-600 text-white text-[10.5px] font-bold">{{ __('shms.suicide_risk_high') }}</span>
                                    @endif
                                    @if($latestAssessment->isHighWithdrawalRisk())
                                        <span class="px-2 py-0.5 rounded bg-amber-500 text-white text-[10.5px] font-bold">{{ __('shms.withdrawal_risk_label') }}</span>
                                    @endif
                                    @if(!$latestAssessment->isHighSuicideRisk() && !$latestAssessment->isHighWithdrawalRisk())
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10.5px] font-semibold">{{ __('shms.no_acute_risk_flags') }}</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-500 mt-1.5">{{ __('shms.last_updated') }}: {{ $latestAssessment->updated_at?->format('d M Y') }}</div>
                            @else
                                <span class="text-slate-500">{{ __('shms.no_data') }}</span>
                            @endif
                        </div>
                        <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/60">
                            <div class="text-[11px] font-semibold text-slate-500 mb-1.5">{{ __('shms.latest_session') }}</div>
                            @if($latestSession)
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded border text-[10.5px] font-bold {{ $riskTones[$latestSession->relapse_risk] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                        {{ __('shms.relapse_risk') }}: {{ $riskLabels[$latestSession->relapse_risk] ?? ucfirst((string) $latestSession->relapse_risk) }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10.5px] font-mono font-semibold">
                                        {{ __('shms.progress_score') }} {{ $latestSession->progress_score }}/5
                                    </span>
                                </div>
                                <div class="text-[10px] text-slate-500 mt-1.5">{{ $latestSession->session_date?->format('d M Y') }} &bull; {{ $latestSession->psychologist?->name }}</div>
                            @else
                                <span class="text-slate-500">{{ __('shms.therapy_no_sessions') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Session History --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ __('shms.therapy_history') }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->therapySessions->count() }}</span>
                    </div>

                    <div class="p-4 space-y-2.5 text-xs">
                        @forelse($selectedClient->therapySessions as $ts)
                            <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono font-bold text-slate-900">{{ $ts->session_date->format('d M Y') }}</span>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10.5px]">{{ $modeLabels[$ts->mode] ?? ucfirst((string) $ts->mode) }}</span>
                                        <span class="px-2 py-0.5 rounded border font-bold text-[10.5px] {{ $riskTones[$ts->relapse_risk] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                            {{ __('shms.relapse_risk') }}: {{ $riskLabels[$ts->relapse_risk] ?? ucfirst((string) $ts->relapse_risk) }}
                                        </span>
                                        @if($ts->mood_state)
                                            <span class="text-[10.5px] text-slate-500">{{ __('shms.mood_state') }}: {{ $ts->mood_state }}</span>
                                        @endif
                                    </div>
                                    <span class="font-mono font-semibold text-[#0F766E]">{{ __('shms.progress_score') }} {{ $ts->progress_score }}/5 &bull; {{ $ts->psychologist?->name }}</span>
                                </div>

                                <div class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200 text-emerald-900">
                                    <strong>{{ __('shms.parent_safe_summary') }}:</strong> {{ $ts->parent_safe_summary }}
                                </div>

                                @if($canConfidential && trim((string) $ts->confidential_clinical_notes) !== '')
                                    <div class="p-2.5 rounded-lg bg-slate-100 border border-slate-300 text-slate-800 flex items-start gap-2">
                                        {!! $lockIcon !!}
                                        <div>
                                            <strong>{{ __('shms.confidential_note') }}:</strong> {{ $ts->confidential_clinical_notes }}
                                            <div class="text-[10px] text-slate-500 mt-1">{{ __('shms.access_note') }}</div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="py-8 text-center">
                                <svg class="w-9 h-9 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.8L3 21l1.8-4.8A7.9 7.9 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                <p class="text-xs font-medium text-slate-600 mb-2">{{ __('shms.therapy_no_sessions') }}</p>
                                <button type="button" onclick="openShmsDrawer('logTherapyDrawer')" class="inline-flex px-3 py-1.5 min-h-[34px] items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                                    + {{ __('shms.log_session') }}
                                </button>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@if($selectedClient && $selectedAdmission)
    {{-- Log Session Drawer --}}
    <div id="logTherapyDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="logTherapyDrawer-title" aria-hidden="true">
        <div onclick="closeShmsDrawer('logTherapyDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 id="logTherapyDrawer-title" class="text-sm font-bold text-slate-900">+ {{ __('shms.log_session') }} &mdash; {{ $selectedClient->full_name }}</h2>
                <button type="button" onclick="closeShmsDrawer('logTherapyDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <form id="therapyForm" method="POST" action="{{ route('clinical.psychologist.store') }}" class="flex-1 min-h-0 flex flex-col text-xs" novalidate>
                @csrf
                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                    <div id="therapyDraftBanner" class="hidden p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold">{{ __('shms.draft_restored') }}</span>
                        <button type="button" id="therapyDraftDiscard" class="px-2.5 py-1 rounded border border-amber-300 bg-white text-amber-900 font-semibold cursor-pointer">{{ __('shms.discard_draft') }}</button>
                    </div>
                    @include('clients.partials.form-errors')
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="session_date" class="block font-semibold text-slate-700 mb-1">{{ __('shms.date') }} *</label>
                            <input id="session_date" type="date" name="session_date" value="{{ old('session_date', now()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                        </div>
                        <div>
                            <label for="session_mode" class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_mode') }} *</label>
                            <select id="session_mode" name="mode" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="individual" @selected(old('mode') === 'individual')>{{ __('shms.mode_individual') }}</option>
                                <option value="group" @selected(old('mode') === 'group')>{{ __('shms.mode_group') }}</option>
                                <option value="family" @selected(old('mode') === 'family')>{{ __('shms.mode_family') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label for="mood_state" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mood_state') }} *</label>
                            <input id="mood_state" type="text" name="mood_state" value="{{ old('mood_state', 'Calm') }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        </div>
                        <div>
                            <label for="relapse_risk" class="block font-semibold text-slate-700 mb-1">{{ __('shms.relapse_risk') }} *</label>
                            <select id="relapse_risk" name="relapse_risk" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="low" @selected(old('relapse_risk') === 'low')>{{ __('shms.risk_low') }}</option>
                                <option value="medium" @selected(old('relapse_risk') === 'medium')>{{ __('shms.risk_medium') }}</option>
                                <option value="high" @selected(old('relapse_risk') === 'high')>{{ __('shms.risk_high') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="progress_score" class="block font-semibold text-slate-700 mb-1">{{ __('shms.psych_score_1_5') }}</label>
                            <select id="progress_score" name="progress_score" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-mono">
                                <option value="5" @selected((string) old('progress_score') === '5')>5 - {{ __('shms.psych_strong') }}</option>
                                <option value="4" @selected((string) old('progress_score') === '4')>4 - {{ __('shms.psych_good') }}</option>
                                <option value="3" @selected((string) old('progress_score', '3') === '3')>3 - {{ __('shms.psych_steady') }}</option>
                                <option value="2" @selected((string) old('progress_score') === '2')>2 - {{ __('shms.psych_at_risk') }}</option>
                                <option value="1" @selected((string) old('progress_score') === '1')>1 - {{ __('shms.psych_critical') }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="triggers_noted" class="block font-semibold text-slate-700 mb-1">{{ __('shms.triggers_noted') }}</label>
                        <input id="triggers_noted" type="text" name="triggers_noted" value="{{ old('triggers_noted') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    @if($canConfidential)
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-300 space-y-1.5">
                            <label for="confidential_clinical_notes" class="flex items-center gap-1.5 font-bold text-slate-800">
                                {!! $lockIcon !!} {{ __('shms.confidential_note') }} *
                            </label>
                            <textarea id="confidential_clinical_notes" name="confidential_clinical_notes" rows="3" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">{{ old('confidential_clinical_notes') }}</textarea>
                            <p class="text-[10.5px] text-slate-500">{{ __('shms.access_note') }}</p>
                        </div>
                    @endif
                    <div class="p-3 rounded-lg bg-emerald-50/60 border border-emerald-200 space-y-1.5">
                        <label for="parent_safe_summary" class="block font-bold text-emerald-800">{{ __('shms.parent_safe_summary') }} *</label>
                        <textarea id="parent_safe_summary" name="parent_safe_summary" rows="2" required class="w-full rounded-lg border border-emerald-300 bg-white px-3 py-2">{{ old('parent_safe_summary') }}</textarea>
                    </div>
                    <div>
                        <label for="next_goal" class="block font-semibold text-slate-700 mb-1">{{ __('shms.next_goal') }}</label>
                        <input id="next_goal" type="text" name="next_goal" value="{{ old('next_goal') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div id="therapyDraftStamp" class="text-[10.5px] text-slate-500" aria-live="polite"></div>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('logTherapyDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
(function () {
    const f = document.getElementById('psych-client-filter');
    if (f) {
        f.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.psych-queue-row').forEach(el => {
                el.classList.toggle('hidden', !!q && !(el.dataset.search || '').includes(q));
            });
        });
    }
})();

(function () {
    const form = document.getElementById('therapyForm');
    if (!form) return;
    const key = 'therapy-draft-{{ $selectedAdmission?->id ?? 0 }}';
    const banner = document.getElementById('therapyDraftBanner');
    const discard = document.getElementById('therapyDraftDiscard');
    const stamp = document.getElementById('therapyDraftStamp');
    // Confidentiality shield: never persist confidential_clinical_notes to browser localStorage
    const fields = ['session_date', 'mode', 'mood_state', 'relapse_risk', 'progress_score', 'triggers_noted', 'parent_safe_summary', 'next_goal'];
    let timer = null;

    function serialize() {
        const data = {};
        fields.forEach(name => {
            const el = form.elements[name];
            if (el) data[name] = el.value;
        });
        return data;
    }

    function saveDraft() {
        try {
            const payload = { data: serialize(), savedAt: new Date().toISOString() };
            sessionStorage.setItem(key, JSON.stringify(payload));
            if (stamp) {
                const t = new Date(payload.savedAt);
                stamp.textContent = @json(__('shms.draft_saved', ['time' => ':time'])).replace(':time', t.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
            }
        } catch (e) {}
    }

    function clearDraft() {
        try { sessionStorage.removeItem(key); localStorage.removeItem(key); } catch (e) {}
        if (banner) banner.classList.add('hidden');
        if (stamp) stamp.textContent = '';
    }

    try {
        localStorage.removeItem(key);
        const raw = sessionStorage.getItem(key);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (parsed && parsed.data) {
                let restored = false;
                fields.forEach(name => {
                    const el = form.elements[name];
                    if (!el || parsed.data[name] === undefined) return;
                    if (el.value !== parsed.data[name]) { el.value = parsed.data[name]; restored = true; }
                });
                if (restored && banner) banner.classList.remove('hidden');
            }
        }
    } catch (e) {}

    form.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(saveDraft, 600);
    });
    form.addEventListener('change', saveDraft);
    form.addEventListener('submit', clearDraft);
    if (discard) {
        discard.addEventListener('click', function () {
            clearDraft();
            form.reset();
        });
    }
})();

(function () {
    @if($errors->any() && ($selectedClient && $selectedAdmission))
    openShmsDrawer('logTherapyDrawer');
    @endif
})();
</script>
@endsection
