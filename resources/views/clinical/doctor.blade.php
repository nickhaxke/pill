@extends('layouts.app')

@section('title', __('shms.nav_doctor') . ' — SHMS')

@section('content')
@php
    $centreQueryParam = $centreId > 0 ? $centreId : 'all';
    $queueView = request('queue') === 'cleared' ? 'cleared' : 'waiting';
    $tabs = [
        'arrivals' => ['label' => 'Day-1 Arrivals', 'badge' => $kpis['arrivals_awaiting'], 'alert' => $kpis['arrivals_awaiting'] > 0],
        'residents' => ['label' => 'Active Residents', 'badge' => $kpis['active_residents'], 'alert' => $flaggedVitals->isNotEmpty()],
        'orders' => ['label' => 'Prescriptions & Labs', 'badge' => $pendingLabReviews->count(), 'alert' => $pendingLabReviews->isNotEmpty()],
        'referrals' => ['label' => 'Referrals & Discharge', 'badge' => $referrals->total(), 'alert' => false],
    ];
    $episodeAssessment = $selectedIntake?->assessment ?? $selectedClient?->latestAssessment;
    $episodeVitals = $selectedClient
        ? $selectedClient->nursingVitals->filter(fn ($v) => $selectedIntake
            ? ((int) $v->admission_intake_id === (int) $selectedIntake->id || ($selectedAdmission && (int) $v->admission_id === (int) $selectedAdmission->id))
            : (! $selectedAdmission || (int) $v->admission_id === (int) $selectedAdmission->id || $v->admission_id === null))
        : collect();
    $episodeConsults = $selectedClient
        ? $selectedClient->medicalConsultations->filter(fn ($c) => $selectedAdmission
            ? ((int) $c->admission_id === (int) $selectedAdmission->id || ($selectedIntake && (int) $c->admission_intake_id === (int) $selectedIntake->id))
            : ($selectedIntake ? (int) $c->admission_intake_id === (int) $selectedIntake->id : true))
        : collect();
    $episodePrescriptions = $selectedClient
        ? $selectedClient->prescriptions->filter(fn ($p) => $selectedAdmission
            ? ((int) $p->admission_id === (int) $selectedAdmission->id || ($selectedIntake && (int) $p->admission_intake_id === (int) $selectedIntake->id))
            : ($selectedIntake ? (int) $p->admission_intake_id === (int) $selectedIntake->id : true))
        : collect();
    $scopeLabel = $centreId === 0
        ? 'All My Centres (' . $accessibleCentres->pluck('code')->implode(', ') . ')'
        : ($accessibleCentres->firstWhere('id', $centreId)?->name ?? 'Assigned Centre');
@endphp

<div class="max-w-[1440px] mx-auto space-y-4">
    {{-- Compact Enterprise Header + Underline Tabs (Zero Duplicate Centre/Search Controls) --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="px-5 pt-4 pb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-[#0F172A] text-teal-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-3-3v6m-7 4h14a2 2 0 002-2V7a2 2 0 00-2-2h-3.5l-1-1h-5l-1 1H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-base sm:text-lg font-bold text-[#0F172A] tracking-tight">Doctor Clinical Workspace</h1>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] font-semibold">{{ $scopeLabel }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 text-xs">
                @if(($otherCentresPendingArrivalsCount ?? 0) > 0)
                    <a href="{{ route('clinical.doctor', ['centre_id' => 'all', 'tab' => 'arrivals']) }}"
                       class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 font-semibold hover:bg-amber-100 transition">
                        {{ $otherCentresPendingArrivalsCount }} arrival(s) awaiting Doctor review in your other assigned centre(s) &rarr;
                    </a>
                @endif
                <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold transition">
                    Overview
                </a>
            </div>
        </div>

        {{-- Clean Enterprise Underline Tab Bar --}}
        <div class="px-5 border-t border-slate-100 flex items-center gap-6 overflow-x-auto text-xs" role="tablist">
            @foreach($tabs as $tabKey => $tabMeta)
                @php $isAct = $activeTab === $tabKey; @endphp
                <a href="{{ route('clinical.doctor', array_filter(['centre_id' => $centreQueryParam, 'tab' => $tabKey, 'intake_id' => $selectedIntake?->id, 'admission_id' => $selectedAdmission?->id, 'client_id' => $selectedClient?->id])) }}"
                   role="tab" aria-selected="{{ $isAct ? 'true' : 'false' }}"
                   class="relative py-3 inline-flex items-center gap-2 whitespace-nowrap font-semibold border-b-2 transition {{ $isAct ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    <span>{{ $tabMeta['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full font-mono text-[10.5px] {{ $isAct ? 'bg-[#0D9488]/12 text-[#0F766E] font-bold' : ($tabMeta['alert'] ? 'bg-amber-100 text-[#D97706] font-bold' : 'bg-slate-100 text-slate-500') }}">
                        {{ $tabMeta['badge'] }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    @if($errors->any())
        <div role="alert" class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-xs">
            <div class="font-bold mb-1">Please review the following clinical fields:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- TAB 1: DAY-1 ARRIVALS & MEDICAL CLEARANCE (ENTERPRISE EMR SPLIT-PANE) --}}
    {{-- ===================================================================== --}}
    @if($activeTab === 'arrivals')
        <div class="grid lg:grid-cols-12 gap-4 items-start">
            {{-- Left Queue Rail --}}
            <aside class="lg:col-span-3 bg-white border border-slate-200/90 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                <div class="p-2.5 bg-slate-50/80 border-b border-slate-200/80 grid grid-cols-2 gap-1 text-[11px] font-semibold">
                    <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals', 'queue' => 'waiting']) }}"
                       class="py-1.5 px-2 rounded-lg text-center transition {{ $queueView === 'waiting' ? 'bg-white text-[#0F172A] shadow-2xs ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800' }}">
                        Waiting ({{ $pendingResidentialIntakes->count() }})
                    </a>
                    <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals', 'queue' => 'cleared']) }}"
                       class="py-1.5 px-2 rounded-lg text-center transition {{ $queueView === 'cleared' ? 'bg-white text-[#0F172A] shadow-2xs ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800' }}">
                        Cleared ({{ isset($recentlyClearedIntakes) ? $recentlyClearedIntakes->count() : 0 }})
                    </a>
                </div>

                @php $queueList = $queueView === 'cleared' ? ($recentlyClearedIntakes ?? collect()) : $pendingResidentialIntakes; @endphp
                <div class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto">
                    @forelse($queueList as $rIntake)
                        @php $isSel = $selectedIntake && $selectedIntake->id === $rIntake->id; @endphp
                        <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals', 'queue' => $queueView, 'intake_id' => $rIntake->id]) }}"
                           class="flex items-start gap-2.5 px-3.5 py-3 text-xs transition {{ $isSel ? 'bg-teal-50/70 border-l-[3px] border-[#0D9488]' : 'hover:bg-slate-50 border-l-[3px] border-transparent' }}">
                            <div class="w-8 h-8 rounded-lg {{ $isSel ? 'bg-[#0D9488] text-white' : 'bg-slate-100 text-slate-700' }} font-bold text-[11px] flex items-center justify-center shrink-0">
                                {{ $rIntake->client?->initials() ?? 'CL' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-bold text-[#0F172A] truncate">{{ $rIntake->client?->displayName() }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9.5px] font-semibold shrink-0">{{ $rIntake->centre?->code }}</span>
                                </div>
                                <div class="font-mono text-[10.5px] text-slate-400 mt-0.5 truncate">{{ $rIntake->intake_ref }} &middot; {{ $rIntake->arrival_at?->format('d M H:i') }}</div>
                                @if($rIntake->emergency_flag)
                                    <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[9.5px] font-bold">URGENT EMERGENCY</span>
                                @elseif($queueView === 'cleared')
                                    <span class="inline-block mt-1 text-[10px] font-semibold text-[#0D9488]">Next: {{ $rIntake->nextResponsibleDepartment() }}</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="px-4 py-10 text-center text-xs text-slate-400">
                            {{ $queueView === 'cleared' ? 'No recently cleared arrivals.' : 'No new arrivals awaiting Doctor assessment.' }}
                        </div>
                    @endforelse
                </div>
            </aside>

            {{-- Right Enterprise Clinical Assessment Chart --}}
            <div class="lg:col-span-9">
                @if($selectedIntake && $selectedClient)
                    @php
                        $isSectionRFinalized = (bool) ($selectedIntake->assessment?->is_finalized);
                        $lv = $episodeVitals->first();
                        $guardian = $selectedClient->primaryGuardian;
                        $currentDecision = old('clearance_status', $episodeAssessment?->medical_clearance_decision ?: 'cleared');
                        $currentRisk = old('withdrawal_risk_level', $episodeAssessment?->withdrawal_risk_level ?: 'low');
                    @endphp
                    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden text-xs">
                        {{-- Crisp Patient Clinical Context Header --}}
                        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-xl bg-[#0F172A] text-white font-bold text-sm flex items-center justify-center shrink-0">
                                    {{ $selectedClient->initials() }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-base font-bold text-[#0F172A]">{{ $selectedClient->displayName() }}</h2>
                                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600">{{ $selectedClient->client_code }}</span>
                                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-semibold">{{ $selectedIntake->centre?->code }}</span>
                                        @if($selectedClient->substancesSummary())
                                            <span class="text-[11px] px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 font-semibold">{{ $selectedClient->substancesSummary() }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11.5px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-0.5">
                                        <span>{{ $selectedClient->gender }}@if($selectedClient->ageYears() !== null), {{ $selectedClient->ageYears() }} yrs @endif</span>
                                        <span>&middot;</span>
                                        <span class="font-mono">{{ $selectedIntake->intake_ref }}</span>
                                        @if($guardian)
                                            <span>&middot;</span>
                                            <span>Guardian: <strong class="text-slate-700">{{ $guardian->full_name }}</strong> ({{ $guardian->phone }})</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('reception.intakes.show', $selectedIntake) }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold transition">
                                    Intake Sheet
                                </a>
                                <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold transition">
                                    Client File &rarr;
                                </a>
                            </div>
                        </div>

                        {{-- Reception Handover Note Bar --}}
                        @if($selectedIntake->reason_for_rehab || $selectedIntake->administrative_notes)
                            <div class="px-5 py-2.5 bg-teal-50/40 border-b border-slate-100 text-[11.5px] text-slate-700 flex flex-wrap items-center gap-x-4 gap-y-1">
                                <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#0F766E]">Reception Handover:</span>
                                <span>{{ $selectedIntake->reason_for_rehab ?: $selectedIntake->administrative_notes }}</span>
                                @if($selectedIntake->reason_for_rehab && $selectedIntake->administrative_notes)
                                    <span class="text-slate-500">({{ $selectedIntake->administrative_notes }})</span>
                                @endif
                            </div>
                        @endif

                        {{-- Finalized State vs Active Enterprise Assessment Form --}}
                        @if($isSectionRFinalized)
                            <div class="p-5 space-y-4">
                                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-start justify-between gap-3">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-emerald-600 text-white text-[10.5px] font-bold uppercase">Section R Finalized</span>
                                            <strong class="text-sm text-emerald-950">{{ strtoupper(str_replace('_', ' ', (string) $selectedIntake->doctor_clearance_status)) }}</strong>
                                        </div>
                                        <p class="text-slate-700">{{ $selectedIntake->doctor_clearance_summary }}</p>
                                        <div class="text-[11px] text-emerald-800">
                                            Signed by <strong>{{ $selectedIntake->doctorClearer?->name ?? 'Doctor' }}</strong> on {{ $selectedIntake->doctor_cleared_at?->format('d M Y H:i') }}
                                            &middot; Next Responsible: <strong>{{ $selectedIntake->nextResponsibleDepartment() }}</strong>
                                        </div>
                                    </div>
                                    @if($lv)
                                        <div class="font-mono text-[11px] bg-white border border-emerald-200 rounded-lg px-3 py-2 text-slate-700">
                                            BP {{ $lv->bp_systolic ?? '-' }}/{{ $lv->bp_diastolic ?? '-' }} &middot; P {{ $lv->pulse ?? '-' }} &middot; T {{ $lv->temp_c ?? '-' }}°C
                                        </div>
                                    @endif
                                </div>

                                @if($episodeAssessment)
                                    <div class="grid sm:grid-cols-3 gap-3 text-xs">
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                            <div class="text-[10.5px] font-bold uppercase text-slate-400">Presenting Problem</div>
                                            <div class="mt-1 text-slate-800">{{ $episodeAssessment->presenting_problem ?: '—' }}</div>
                                        </div>
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                            <div class="text-[10.5px] font-bold uppercase text-slate-400">Withdrawal Risk</div>
                                            <div class="mt-1 font-bold text-slate-800 uppercase">{{ $episodeAssessment->withdrawal_risk_level ?: 'Not specified' }}</div>
                                        </div>
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                            <div class="text-[10.5px] font-bold uppercase text-slate-400">Clinical Impression</div>
                                            <div class="mt-1 text-slate-800">{{ $episodeAssessment->clinical_impression ?: '—' }}</div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @else
                            <form method="POST" action="{{ route('clinical.intakes.doctor-clearance', $selectedIntake) }}">
                                @csrf
                                <div class="p-5 space-y-5">
                                    {{-- 1. Baseline Vital Signs --}}
                                    <div>
                                        <div class="flex items-center justify-between mb-2">
                                            <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">1. Baseline Vital Signs</h3>
                                            @if($lv)
                                                <span class="text-[11px] text-emerald-700 font-semibold">Recorded {{ $lv->recorded_at?->format('d M H:i') }}</span>
                                            @else
                                                <span class="text-[11px] text-slate-400">Optional — record directly if not yet captured by Nursing</span>
                                            @endif
                                        </div>
                                        @if($lv)
                                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                                <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Blood Pressure</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->bp_systolic ?? '-' }}/{{ $lv->bp_diastolic ?? '-' }}</div></div>
                                                <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Pulse (bpm)</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->pulse ?? '-' }}</div></div>
                                                <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Temp (°C)</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->temp_c ?? '-' }}</div></div>
                                                <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Weight (kg)</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->weight_kg ?? '-' }}</div></div>
                                                <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Withdrawal</div><div class="font-mono font-bold text-sm text-[#D97706]">{{ $lv->withdrawal_score ?? '-' }}</div></div>
                                            </div>
                                        @else
                                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                                <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">BP Systolic</label><input type="number" name="bp_systolic" value="{{ old('bp_systolic') }}" placeholder="120" min="50" max="260" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none"></div>
                                                <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">BP Diastolic</label><input type="number" name="bp_diastolic" value="{{ old('bp_diastolic') }}" placeholder="80" min="30" max="160" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none"></div>
                                                <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">Pulse (bpm)</label><input type="number" name="pulse" value="{{ old('pulse') }}" placeholder="76" min="30" max="220" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none"></div>
                                                <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">Temp (°C)</label><input type="number" step="0.1" name="temp_c" value="{{ old('temp_c') }}" placeholder="36.6" min="33" max="43" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none"></div>
                                                <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">Weight (kg)</label><input type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg') }}" placeholder="70.0" min="20" max="250" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none"></div>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- 2. Clinical History & Examination --}}
                                    <div>
                                        <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">2. Clinical Assessment &amp; Examination</h3>
                                        <div class="grid sm:grid-cols-2 gap-3.5">
                                            <div>
                                                <label class="block font-semibold text-slate-700 mb-1">Presenting Complaint &amp; Substance History *</label>
                                                <textarea name="chief_complaint" rows="2" required placeholder="Presenting complaints, last substance use, withdrawal symptoms..." class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none">{{ old('chief_complaint', $episodeAssessment?->presenting_problem) }}</textarea>
                                            </div>
                                            <div>
                                                <label class="block font-semibold text-slate-700 mb-1">Physical &amp; Mental Examination Findings</label>
                                                <textarea name="clinical_findings" rows="2" placeholder="General appearance, orientation, tremors, cardiovascular/respiratory findings..." class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none">{{ old('clinical_findings', $episodeAssessment?->clinical_impression) }}</textarea>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 3. Risk Stratification, Diagnosis & Plan --}}
                                    <div>
                                        <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">3. Risk Level, Diagnosis &amp; Stabilization Plan</h3>
                                        <div class="grid sm:grid-cols-12 gap-3.5 items-start">
                                            <div class="sm:col-span-4">
                                                <label class="block font-semibold text-slate-700 mb-1">Withdrawal Risk Level</label>
                                                <div class="grid grid-cols-4 gap-1">
                                                    @foreach(['low' => 'Low', 'moderate' => 'Mod', 'high' => 'High', 'severe' => 'Severe'] as $rk => $rl)
                                                        <label class="cursor-pointer">
                                                            <input type="radio" name="withdrawal_risk_level" value="{{ $rk }}" @checked($currentRisk === $rk) class="peer sr-only">
                                                            <div class="py-2 text-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600 font-semibold peer-checked:border-[#0F172A] peer-checked:bg-[#0F172A] peer-checked:text-white transition">
                                                                {{ $rl }}
                                                            </div>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div class="sm:col-span-4">
                                                <label class="block font-semibold text-slate-700 mb-1">Working Diagnosis</label>
                                                <input type="text" name="diagnosis" value="{{ old('diagnosis') }}" placeholder="e.g. Alcohol Use Disorder (F10.2)" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none">
                                            </div>
                                            <div class="sm:col-span-4">
                                                <label class="block font-semibold text-slate-700 mb-1">Initial Medical Plan</label>
                                                <input type="text" name="treatment_plan" value="{{ old('treatment_plan') }}" placeholder="e.g. Oral hydration, Thiamine, vitals q8h" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 4. Section R — Enterprise Medical Clearance Decision Cards --}}
                                    <div>
                                        <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">4. Section R — Medical Clearance Decision *</h3>
                                        <div class="grid sm:grid-cols-3 gap-2.5 mb-3">
                                            <label class="cursor-pointer">
                                                <input type="radio" name="clearance_status" value="cleared" @checked($currentDecision === 'cleared') class="peer sr-only">
                                                <div class="p-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 peer-checked:border-[#0D9488] peer-checked:bg-teal-50/70 peer-checked:ring-1 peer-checked:ring-[#0D9488] transition">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-bold text-[#0F172A]">Cleared for Admission</span>
                                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">Fit for residential stay &rarr; Ready for Room &amp; Bed.</p>
                                                </div>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" name="clearance_status" value="special_observation" @checked($currentDecision === 'special_observation') class="peer sr-only">
                                                <div class="p-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 peer-checked:border-[#D97706] peer-checked:bg-amber-50/70 peer-checked:ring-1 peer-checked:ring-[#D97706] transition">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-bold text-[#0F172A]">Special Observation</span>
                                                        <span class="w-2.5 h-2.5 rounded-full bg-[#D97706]"></span>
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $specialObsAllowsBed ? 'High-watch residential bed.' : 'Clinical hold pending stabilization.' }}</p>
                                                </div>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" name="clearance_status" value="not_cleared" @checked(in_array($currentDecision, ['not_cleared', 'hospital_referral'], true)) class="peer sr-only">
                                                <div class="p-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 peer-checked:border-[#DC2626] peer-checked:bg-red-50/70 peer-checked:ring-1 peer-checked:ring-[#DC2626] transition">
                                                    <div class="flex items-center justify-between">
                                                        <span class="font-bold text-[#0F172A]">Not Cleared / Refer</span>
                                                        <span class="w-2.5 h-2.5 rounded-full bg-[#DC2626]"></span>
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 mt-0.5">Unstable — do not admit; external hospital care.</p>
                                                </div>
                                            </label>
                                        </div>

                                        <div class="grid sm:grid-cols-12 gap-3.5">
                                            <div class="sm:col-span-8">
                                                <label class="block font-semibold text-slate-700 mb-1">Doctor Clearance Remarks *</label>
                                                <input type="text" name="clearance_summary" required value="{{ old('clearance_summary', $episodeAssessment?->medical_officer_comments) }}" placeholder="Document medical clearance rationale..." class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none">
                                            </div>
                                            <div class="sm:col-span-4">
                                                <label class="block font-semibold text-slate-700 mb-1">Next Follow-Up Date</label>
                                                <input type="date" name="follow_up_date" value="{{ old('follow_up_date', today()->addDays(3)->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] focus:ring-1 focus:ring-[#0D9488] outline-none">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Anchored Clean Enterprise Action Footer --}}
                                <div class="px-5 py-3.5 bg-slate-50/90 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                                    <span class="text-[11px] text-slate-500">
                                        Once finalized as <strong class="text-slate-700">Cleared</strong>, Admissions can assign Room &amp; Bed immediately; Cashier tracks billing in parallel.
                                    </span>
                                    <div class="flex items-center gap-2.5 shrink-0">
                                        <button type="submit" name="submit_mode" value="draft" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold transition cursor-pointer">
                                            Save Draft
                                        </button>
                                        <button type="submit" name="submit_mode" value="finalize" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            Sign &amp; Finalize Section R
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                @elseif(isset($selectedOpdVisit) && $selectedOpdVisit && $selectedOpdVisit->client)
                    {{-- Historical Legacy OPD Compatibility Card (only when explicitly opened via ?opd_id=) --}}
                    @php $opdClient = $selectedOpdVisit->client; @endphp
                    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 text-xs space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <span class="font-mono font-bold text-[#0D9488]">{{ $selectedOpdVisit->visit_no }}</span>
                                <h2 class="text-base font-bold text-[#0F172A]">{{ $opdClient->displayName() }} ({{ $opdClient->client_code }})</h2>
                                <div class="text-slate-500">{{ $opdClient->gender }} @if($opdClient->tribe) &middot; {{ $opdClient->tribe }} @endif</div>
                            </div>
                            <a href="{{ route('clients.show', $opdClient) }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Client File</a>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3 bg-slate-50 rounded-xl p-3">
                            <div>
                                <div class="text-slate-500">Presenting Complaint</div>
                                <div class="font-semibold text-slate-800">{{ $selectedOpdVisit->chief_complaint ?: $selectedOpdVisit->doctor_push_reason ?: '—' }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Substance Profile</div>
                                <div class="font-semibold text-slate-800">{{ $opdClient->substancesSummary() ?: '—' }}</div>
                                @if(is_array($opdClient->substance_profile) && count($opdClient->substance_profile) > 0)
                                    <div class="text-[11px] text-slate-600 mt-0.5">
                                        @foreach($opdClient->substance_profile as $sp)
                                            <span>{{ $sp['substance'] ?? $sp['name'] ?? '' }}@if(!empty($sp['route'] ?? $sp['method'] ?? null)) ({{ $sp['route'] ?? $sp['method'] }})@endif</span>@if(!$loop->last), @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                        <form method="POST" action="{{ route('clinical.doctor.opd.review', $selectedOpdVisit) }}" class="space-y-3">
                            @csrf
                            <input type="text" name="chief_complaint" required value="{{ old('chief_complaint', $selectedOpdVisit->chief_complaint) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="Chief complaint">
                            <input type="text" name="doctor_clearance_notes" required class="w-full rounded-lg border border-slate-300 px-3 py-2" placeholder="Doctor clearance notes">
                            <div class="flex justify-end gap-2">
                                <select name="outcome" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                                    <option value="ready_to_admit">Ready to Admit</option>
                                    <option value="outpatient_done">Outpatient Done</option>
                                </select>
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Submit Review</button>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="bg-white border border-slate-200/90 rounded-2xl p-12 text-center text-xs text-slate-500">
                        <div class="font-semibold text-slate-700 text-sm">No Arrival Selected</div>
                        <p class="mt-1">Select a waiting arrival on the left to complete Day-1 Medical Assessment &amp; Section R Clearance.</p>
                    </div>
                @endif
            </div>
        </div>

    {{-- ===================================================================== --}}
    {{-- TAB 2: ACTIVE RESIDENTS & MEDICAL WATCHLIST                           --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'residents')
        <div class="space-y-4 text-xs">
            @if($flaggedVitals->isNotEmpty())
                <div class="bg-red-50 border border-red-200 rounded-2xl p-4 space-y-2.5">
                    <div class="font-bold text-[#DC2626] flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span>
                        Abnormal Nursing Observations Requiring Doctor Sign-Off ({{ $flaggedVitals->count() }})
                    </div>
                    @foreach($flaggedVitals as $fv)
                        <form method="POST" action="{{ route('clinical.doctor.vitals.acknowledge', $fv) }}" class="bg-white border border-red-100 rounded-xl px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            @csrf
                            <div>
                                <strong class="text-[#0F172A]">{{ $fv->client?->displayName() }}</strong>
                                <span class="font-mono text-slate-600 ml-2">BP {{ $fv->bp_systolic ?? '-' }}/{{ $fv->bp_diastolic ?? '-' }} &middot; P {{ $fv->pulse ?? '-' }} &middot; T {{ $fv->temp_c ?? '-' }}°C @if($fv->withdrawal_score !== null) &middot; W/D {{ $fv->withdrawal_score }} @endif</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" name="doctor_review_note" required placeholder="Clinical action / review note *" class="rounded-lg border border-slate-300 px-3 py-1.5 w-60">
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white font-semibold cursor-pointer">Acknowledge</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            @endif

            <div class="grid lg:grid-cols-12 gap-4 items-start">
                <aside class="lg:col-span-4 bg-white border border-slate-200/90 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                    <form method="GET" action="{{ route('clinical.doctor') }}" class="p-3 bg-slate-50/70 border-b border-slate-200/80 flex gap-2">
                        <input type="hidden" name="centre_id" value="{{ $centreQueryParam }}">
                        <input type="hidden" name="tab" value="residents">
                        <input type="search" name="q" value="{{ $search }}" placeholder="Filter residents..." class="flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5">
                        <select name="obs" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2 py-1.5 bg-white">
                            <option value="">All</option>
                            <option value="detox_supervision" @selected($obsFilter === 'detox_supervision')>Detox</option>
                            <option value="special_observation" @selected($obsFilter === 'special_observation')>Special Obs</option>
                            <option value="high_watch" @selected($obsFilter === 'high_watch')>High Watch</option>
                        </select>
                    </form>
                    <div class="divide-y divide-slate-100 max-h-[560px] overflow-y-auto">
                        @forelse($activeAdmissionsPaginated as $adm)
                            @php $isSel = $selectedAdmission && $selectedAdmission->id === $adm->id; @endphp
                            <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'residents', 'admission_id' => $adm->id]) }}"
                               class="flex items-center gap-2.5 px-3.5 py-3 transition {{ $isSel ? 'bg-teal-50/70 border-l-[3px] border-[#0D9488]' : 'hover:bg-slate-50 border-l-[3px] border-transparent' }}">
                                <div class="w-8 h-8 rounded-lg {{ $isSel ? 'bg-[#0D9488] text-white' : 'bg-slate-100 text-slate-700' }} font-bold text-[11px] flex items-center justify-center shrink-0">
                                    {{ $adm->client?->initials() ?? 'RS' }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-[#0F172A] truncate">{{ $adm->client?->displayName() }}</span>
                                        <span class="font-mono text-[10px] text-slate-500 shrink-0">{{ $adm->centre?->code }}</span>
                                    </div>
                                    <div class="text-[10.5px] text-slate-400 font-mono truncate">{{ $adm->bed?->displayLabel() ?? 'No Bed' }} &middot; {{ $adm->admitted_at?->format('d M Y') }}</div>
                                </div>
                            </a>
                        @empty
                            <div class="p-8 text-center text-slate-400">No active residents matching filter.</div>
                        @endforelse
                    </div>
                    @if($activeAdmissionsPaginated->hasPages())
                        <div class="p-3 border-t border-slate-100">{{ $activeAdmissionsPaginated->links() }}</div>
                    @endif
                </aside>

                <div class="lg:col-span-8">
                    @if($selectedClient && $selectedAdmission)
                        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
                            <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-base font-bold text-[#0F172A]">{{ $selectedClient->displayName() }}</h2>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $selectedAdmission->admission_code }} &middot; {{ $selectedAdmission->centre?->name }} &middot; {{ $selectedAdmission->bed?->displayLabel() ?? 'No Bed' }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'orders', 'admission_id' => $selectedAdmission->id]) }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 font-semibold text-slate-700">Rx &amp; Labs</a>
                                    <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Client File &rarr;</a>
                                </div>
                            </div>

                            <div class="p-5 space-y-5">
                                <form method="POST" action="{{ route('clinical.doctor.consultations.store') }}" class="space-y-3.5">
                                    @csrf
                                    <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">New Clinical Progress Review</h3>
                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Chief Complaint / Review Focus *</label>
                                            <input type="text" name="chief_complaint" required placeholder="e.g. Day-7 follow-up & sleep check" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Diagnosis / Assessment</label>
                                            <input type="text" name="diagnosis" placeholder="Current working diagnosis" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Clinical Findings</label>
                                            <textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Medical Plan</label>
                                            <textarea name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-end justify-between gap-3 pt-2 border-t border-slate-100">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Next Review Date</label>
                                            <input type="date" name="follow_up_date" class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                        </div>
                                        <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Medical Review</button>
                                    </div>
                                </form>

                                <div class="pt-4 border-t border-slate-100 space-y-2.5">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Episode Review History ({{ $episodeConsults->count() }})</h3>
                                    @forelse($episodeConsults->take(6) as $mc)
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-[#0F172A]">{{ $mc->chief_complaint }}</span>
                                                <span class="font-mono text-[10.5px] text-slate-400">{{ $mc->consulted_at?->format('d M Y H:i') }} &middot; {{ $mc->doctor?->name }}</span>
                                            </div>
                                            @if($mc->diagnosis || $mc->treatment_plan)
                                                <div class="text-slate-600 mt-1">{{ $mc->diagnosis }} {{ $mc->treatment_plan ? '— ' . $mc->treatment_plan : '' }}</div>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-slate-400">No medical reviews recorded for this admission episode yet.</p>
                                    @endforelse
                                </div>

                                @if($breakGlassEnabled)
                                    <details class="rounded-xl border border-amber-200 bg-amber-50/40 p-3.5">
                                        <summary class="cursor-pointer font-semibold text-amber-900">Emergency Break-Glass Access (Confidential Psychology Notes)</summary>
                                        <form method="POST" action="{{ route('clinical.doctor.break-glass.activate', $selectedClient) }}" class="mt-3 flex flex-wrap gap-2">
                                            @csrf
                                            <input type="text" name="reason" required minlength="10" placeholder="Documented emergency medical reason *" class="flex-1 rounded-lg border border-amber-300 bg-white px-3 py-1.5">
                                            <input type="number" name="duration_minutes" value="30" min="5" max="60" class="w-20 rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 font-mono">
                                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#D97706] text-white font-bold cursor-pointer">Activate</button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="bg-white border border-slate-200/90 rounded-2xl p-12 text-center text-slate-400">
                            Select an active resident on the left to view history and record clinical reviews.
                        </div>
                    @endif
                </div>
            </div>
        </div>

    {{-- ===================================================================== --}}
    {{-- TAB 3: PRESCRIPTIONS & LABORATORY INVESTIGATIONS                      --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'orders')
        <div class="space-y-4 text-xs">
            @if($pendingLabReviews->isNotEmpty())
                <div class="bg-white border border-amber-200 rounded-2xl overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                    <div class="px-5 py-3 bg-amber-50/70 border-b border-amber-200/80 flex items-center justify-between">
                        <span class="font-bold text-amber-950">Pending Laboratory Results Awaiting Doctor Sign-Off ({{ $pendingLabReviews->count() }})</span>
                        <span class="text-[11px] text-amber-800">Results remain unreviewed until clinically signed</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($pendingLabReviews as $plab)
                            <form method="POST" action="{{ route('clinical.doctor.labs.review', $plab) }}" class="px-5 py-3 grid sm:grid-cols-12 gap-2.5 items-center">
                                @csrf
                                <div class="sm:col-span-4">
                                    <div class="font-bold text-[#0F172A]">{{ $plab->client?->displayName() }} &middot; <span class="font-mono text-[#0D9488]">{{ strtoupper($plab->test_type) }}</span></div>
                                    <div class="text-slate-500 truncate">{{ $plab->result_summary }}</div>
                                </div>
                                <div class="sm:col-span-2">
                                    <select name="result_status" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                        <option value="normal">Normal</option>
                                        <option value="abnormal">Abnormal</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-4">
                                    <input type="text" name="review_interpretation" required placeholder="Clinical interpretation *" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                                </div>
                                <div class="sm:col-span-2 text-right">
                                    <button type="submit" class="w-full py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Sign Review</button>
                                </div>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($selectedClient && ($selectedAdmission || $selectedIntake))
                <div class="grid lg:grid-cols-2 gap-4">
                    {{-- Prescriptions Panel --}}
                    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="text-sm font-bold text-[#0F172A]">Prescriptions — {{ $selectedClient->displayName() }}</h2>
                            <span class="font-mono text-[11px] text-slate-400">{{ $episodePrescriptions->count() }} total</span>
                        </div>
                        <form method="POST" action="{{ route('clinical.doctor.prescriptions.store') }}" class="space-y-3">
                            @csrf
                            @if($selectedAdmission)
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                            @elseif($selectedIntake)
                                <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                            @endif
                            <div class="grid grid-cols-2 gap-2.5">
                                <div><label class="block font-semibold text-slate-600 mb-1">Medication *</label><input type="text" name="drug_name" required placeholder="e.g. Thiamine" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Strength</label><input type="text" name="strength" placeholder="e.g. 100mg" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Dose *</label><input type="text" name="dosage" required placeholder="e.g. 1 tablet" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Route *</label><input type="text" name="route" value="Oral" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Frequency</label><input type="text" name="frequency_text" placeholder="BD / TDS / PRN" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Duration (days)</label><input type="number" name="duration_days" min="1" value="7" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 font-mono"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Start Date *</label><input type="date" name="start_date" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 font-mono"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">End Date *</label><input type="date" name="end_date" value="{{ today()->addDays(7)->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 font-mono"></div>
                            </div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Instructions</label><input type="text" name="instructions" placeholder="Take after meals..." class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <button type="submit" class="w-full py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Issue Prescription</button>
                        </form>

                        <div class="divide-y divide-slate-100 pt-2 border-t border-slate-100">
                            @forelse($episodePrescriptions as $rx)
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-[#0F172A]">{{ $rx->drug_name }} {{ $rx->strength }} &middot; {{ $rx->dosage }}</div>
                                        <div class="text-slate-500">{{ $rx->frequencySummary() }} &middot; <span class="uppercase font-semibold">{{ $rx->status }}</span></div>
                                    </div>
                                    @if($rx->status === 'active')
                                        <form method="POST" action="{{ route('clinical.doctor.prescriptions.discontinue', $rx) }}">
                                            @csrf
                                            <input type="hidden" name="discontinue_reason" value="Discontinued by Doctor">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-red-200 text-[#DC2626] hover:bg-red-50 font-semibold cursor-pointer">Stop</button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <p class="py-3 text-slate-400">No prescriptions recorded for this episode.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Laboratory Investigations Panel --}}
                    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="text-sm font-bold text-[#0F172A]">Laboratory &amp; Investigations</h2>
                        </div>
                        <form method="POST" action="{{ route('clinical.doctor.labs.store') }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            @if($selectedAdmission)
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                            @elseif($selectedIntake)
                                <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                            @endif
                            <div class="grid grid-cols-2 gap-2.5">
                                <div><label class="block font-semibold text-slate-600 mb-1">Test / Investigation *</label><input type="text" name="test_type" required placeholder="e.g. LFT, CBC, Urinalysis" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Order / Test Date</label><input type="date" name="tested_at" value="{{ today()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 font-mono"></div>
                            </div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Clinical Indication</label><input type="text" name="clinical_indication" placeholder="Reason for investigation..." class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Result Summary (leave blank if ordered)</label><input type="text" name="result_summary" placeholder="Enter findings if already received" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <button type="submit" class="w-full py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">Save Investigation Order</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="bg-white border border-slate-200/90 rounded-2xl p-10 text-center text-slate-400">
                    Select an arrival or active resident first to issue prescriptions or order laboratory investigations.
                </div>
            @endif
        </div>

    {{-- ===================================================================== --}}
    {{-- TAB 4: REFERRALS & MEDICAL DISCHARGE                                  --}}
    {{-- ===================================================================== --}}
    @elseif($activeTab === 'referrals')
        <div class="grid lg:grid-cols-2 gap-4 text-xs">
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                <h2 class="text-sm font-bold text-[#0F172A] border-b border-slate-100 pb-3">External Hospital Referrals</h2>
                @if($selectedAdmission || $selectedIntake)
                    <details class="rounded-xl border border-slate-200 p-3.5">
                        <summary class="cursor-pointer font-semibold text-[#0D9488]">+ Create External Referral ({{ $selectedClient?->displayName() }})</summary>
                        <form method="POST" action="{{ route('clinical.doctor.referrals.store') }}" class="space-y-2.5 mt-3">
                            @csrf
                            @if($selectedAdmission)
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                            @elseif($selectedIntake)
                                <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                            @endif
                            <div><label class="block font-semibold text-slate-600 mb-1">Destination Hospital *</label><input type="text" name="destination_hospital" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Referral Reason *</label><input type="text" name="referral_reason" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Clinical Indication *</label><input type="text" name="clinical_indication" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <div class="grid grid-cols-2 gap-2">
                                <div><label class="block font-semibold text-slate-600 mb-1">Referral Date *</label><input type="date" name="referral_date" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 font-mono"></div>
                                <div><label class="block font-semibold text-slate-600 mb-1">Accompanying Staff</label><input type="text" name="accompanying_staff" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            </div>
                            <button type="submit" class="w-full py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Create Referral</button>
                        </form>
                    </details>
                @endif

                <div class="divide-y divide-slate-100">
                    @forelse($referrals as $ref)
                        <div class="py-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0F172A]">{{ $ref->client?->displayName() }} &rarr; {{ $ref->destination_hospital }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700">{{ strtoupper(str_replace('_', ' ', $ref->status)) }}</span>
                            </div>
                            @if(! in_array($ref->status, ['closed', 'cancelled'], true))
                                <form method="POST" action="{{ route('clinical.doctor.referrals.status', $ref) }}" class="flex flex-wrap gap-2">
                                    @csrf
                                    <select name="status" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                        @foreach(['approved_arranged','sent_to_hospital','admitted_elsewhere','returned_to_centre','reassessed','closed','cancelled'] as $st)
                                            <option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="return_assessment" placeholder="Return assessment / notes" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">Update</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400">No external hospital referrals recorded.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                <h2 class="text-sm font-bold text-[#0F172A] border-b border-slate-100 pb-3">Medical Discharge &amp; Clinical Closure</h2>
                @if($selectedAdmission)
                    <details class="rounded-xl border border-slate-200 p-3.5">
                        <summary class="cursor-pointer font-semibold text-[#DC2626]">+ Record Medical Closure ({{ $selectedClient?->displayName() }})</summary>
                        <form method="POST" action="{{ route('clinical.doctor.medical-closure.store', $selectedAdmission) }}" class="space-y-2.5 mt-3">
                            @csrf
                            <div><label class="block font-semibold text-slate-600 mb-1">Closure Type *</label>
                                <select name="closure_type" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 bg-white font-semibold">
                                    <option value="medical_discharge">Planned Medical Discharge</option>
                                    <option value="ama">Against Medical Advice (AMA)</option>
                                    <option value="absconded">Absconded</option>
                                </select>
                            </div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Condition at Closure *</label><input type="text" name="condition_at_closure" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Clinical Summary &amp; Discharge Assessment *</label><textarea name="clinical_assessment" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></textarea></div>
                            <div><label class="block font-semibold text-slate-600 mb-1">Medication Reconciliation Notes</label><input type="text" name="medication_instructions" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></div>
                            <button type="submit" class="w-full py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Record Clinical Closure</button>
                        </form>
                    </details>
                @endif

                <div class="divide-y divide-slate-100">
                    @forelse($medicalClosures as $mc)
                        <div class="py-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0F172A]">{{ $mc->client?->displayName() }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-600">{{ strtoupper(str_replace('_', ' ', $mc->closure_type)) }}</span>
                            </div>
                            <div class="text-slate-500 mt-0.5">{{ $mc->condition_at_closure }} &middot; {{ $mc->closed_at?->format('d M Y') }}</div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400">No medical closures recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
