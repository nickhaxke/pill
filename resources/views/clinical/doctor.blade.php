@extends('layouts.app')

@section('title', __('shms.nav_doctor') . ' — SHMS')

@section('content')
@php
    $centreQueryParam = $centreId > 0 ? $centreId : 'all';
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
    $clientFlaggedVitals = $selectedClient
        ? $flaggedVitals->where('client_id', $selectedClient->id)->values()
        : collect();
    $clientPendingLabs = $selectedClient
        ? $pendingLabReviews->where('client_id', $selectedClient->id)->values()
        : collect();
    $clientReferrals = $selectedClient
        ? $referrals->getCollection()->where('client_id', $selectedClient->id)->values()
        : collect();
    $scopeLabel = $centreId === 0
        ? 'All My Centres (' . $accessibleCentres->pluck('code')->implode(', ') . ')'
        : ($accessibleCentres->firstWhere('id', $centreId)?->name ?? 'Assigned Centre');

    $totalQueueCount = $pendingResidentialIntakes->count() + $observationHoldIntakes->count() + $attentionAdmissions->count();
    $isNewArrivalWaiting = $selectedIntake && $selectedIntake->doctor_cleared_at === null && ! (bool) ($selectedIntake->assessment?->is_finalized);
@endphp

<div class="max-w-[1440px] mx-auto space-y-4">
    {{-- Clean Single-Line Header (Zero Duplicate Tabs or Search Controls) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-lg font-bold text-[#0F172A] tracking-tight">Doctor Clinical Queue</h1>
                <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 text-[11px] font-semibold">{{ $scopeLabel }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Only patients needing clinical action: new arrivals, scheduled follow-ups, observation holds, abnormal vitals &amp; pending labs.</p>
        </div>

        @if(($otherCentresPendingArrivalsCount ?? 0) > 0)
            <a href="{{ route('clinical.doctor', ['centre_id' => 'all']) }}"
               class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold hover:bg-amber-100 transition">
                {{ $otherCentresPendingArrivalsCount }} arrival(s) awaiting Doctor review in your other assigned centre(s) &rarr;
            </a>
        @endif
    </div>

    @if($errors->any())
        <div role="alert" class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 text-xs">
            <div class="font-bold mb-1">Please review the following:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Unified Split-Pane: Left Smart Action Queue | Right Single-Patient Clinical Workspace --}}
    <div class="flex flex-col lg:flex-row gap-5 items-start">
        {{-- LEFT RAIL: Smart Action Queue (NOT all 175 residents!) --}}
        <aside class="w-full lg:w-80 shrink-0 bg-white border border-slate-200/90 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            {{-- Filter Strip + Quick Resident Lookup --}}
            <div class="p-3 bg-slate-50/80 border-b border-slate-200/80 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-[#0F172A]">Needs Attention</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 font-mono text-[10.5px] font-bold">{{ $totalQueueCount }}</span>
                </div>
                <form method="GET" action="{{ route('clinical.doctor') }}" class="flex gap-1.5 text-xs">
                    <input type="hidden" name="centre_id" value="{{ $centreQueryParam }}">
                    <input type="search" name="q" value="{{ $search }}" placeholder="Search any resident..." class="flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-[#0D9488] outline-none">
                    @if($search !== '')
                        <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam]) }}" class="px-2 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-500 font-semibold">×</a>
                    @endif
                </form>
                <div class="flex gap-1 text-[10.5px] font-semibold">
                    @foreach(['all' => 'All', 'arrivals' => 'Arrivals (' . $pendingResidentialIntakes->count() . ')', 'followups' => 'Follow-Up'] as $fk => $fl)
                        <a href="{{ route('clinical.doctor', array_filter(['centre_id' => $centreQueryParam, 'filter' => $fk === 'all' ? null : $fk, 'q' => $search ?: null])) }}"
                           class="flex-1 py-1 px-1.5 rounded-md text-center transition {{ $queueFilter === $fk ? 'bg-[#0F172A] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                            {{ $fl }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="divide-y divide-slate-100 max-h-[640px] overflow-y-auto text-xs">
                {{-- 1. New Arrivals Awaiting Day-1 Assessment (disappears once completed!) --}}
                @if(in_array($queueFilter, ['all', 'arrivals'], true))
                    @foreach($pendingResidentialIntakes as $rIntake)
                        @php $isSel = $selectedIntake && $selectedIntake->id === $rIntake->id; @endphp
                        <a href="{{ route('clinical.doctor', array_filter(['centre_id' => $centreQueryParam, 'filter' => $queueFilter === 'all' ? null : $queueFilter, 'intake_id' => $rIntake->id])) }}"
                           class="flex items-start gap-2.5 px-3.5 py-3 transition {{ $isSel ? 'bg-teal-50/70 border-l-[3px] border-[#0D9488]' : 'hover:bg-slate-50 border-l-[3px] border-transparent' }}">
                            <div class="w-8 h-8 rounded-lg {{ $isSel ? 'bg-[#0D9488] text-white' : 'bg-amber-50 text-[#D97706]' }} font-bold text-[11px] flex items-center justify-center shrink-0">
                                {{ $rIntake->client?->initials() ?? 'CL' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-bold text-[#0F172A] truncate">{{ $rIntake->client?->displayName() }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9.5px] font-semibold shrink-0">{{ $rIntake->centre?->code }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded {{ $rIntake->emergency_flag ? 'bg-[#DC2626] text-white' : 'bg-amber-100 text-amber-900' }} text-[9.5px] font-bold">
                                        {{ $rIntake->emergency_flag ? 'URGENT ARRIVAL' : 'New Arrival' }}
                                    </span>
                                    <span class="font-mono text-[10px] text-slate-400">{{ $rIntake->arrival_at?->format('d M H:i') }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                @endif

                {{-- 2. Observation Holds (post Day-1 Special Observation monitoring) --}}
                @if(in_array($queueFilter, ['all', 'followups'], true))
                    @foreach($observationHoldIntakes as $oIntake)
                        @php $isSel = $selectedIntake && $selectedIntake->id === $oIntake->id; @endphp
                        <a href="{{ route('clinical.doctor', array_filter(['centre_id' => $centreQueryParam, 'filter' => $queueFilter === 'all' ? null : $queueFilter, 'intake_id' => $oIntake->id])) }}"
                           class="flex items-start gap-2.5 px-3.5 py-3 transition {{ $isSel ? 'bg-teal-50/70 border-l-[3px] border-[#0D9488]' : 'hover:bg-slate-50 border-l-[3px] border-transparent' }}">
                            <div class="w-8 h-8 rounded-lg {{ $isSel ? 'bg-[#0D9488] text-white' : 'bg-slate-100 text-slate-700' }} font-bold text-[11px] flex items-center justify-center shrink-0">
                                {{ $oIntake->client?->initials() ?? 'OB' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-bold text-[#0F172A] truncate">{{ $oIntake->client?->displayName() }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9.5px] font-semibold shrink-0">{{ $oIntake->centre?->code }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-[#D97706] text-[9.5px] font-bold">Special Observation</span>
                                    <span class="font-mono text-[10px] text-slate-400">{{ $oIntake->intake_ref }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach

                    {{-- 3. Active Residents Needing Doctor Action (Due This Week / Watchlist / Abnormal Vitals / Pending Labs / Search) --}}
                    @foreach($attentionAdmissions as $adm)
                        @php
                            $isSel = ! $selectedIntake && $selectedAdmission && $selectedAdmission->id === $adm->id;
                            $hasFlagVital = $flaggedVitals->contains('client_id', $adm->client_id);
                            $hasPendLab = $pendingLabReviews->contains('client_id', $adm->client_id);
                            $obsStatus = $adm->client?->latestAssessment?->observation_status;
                            $reasonBadge = $hasFlagVital
                                ? ['label' => 'Abnormal Vital', 'cls' => 'bg-red-100 text-[#DC2626]']
                                : ($hasPendLab
                                    ? ['label' => 'Lab To Review', 'cls' => 'bg-amber-100 text-amber-900']
                                    : (in_array($obsStatus, ['detox_supervision', 'special_observation', 'high_watch'], true)
                                        ? ['label' => ucfirst(str_replace('_', ' ', $obsStatus)), 'cls' => 'bg-teal-50 text-[#0F766E]']
                                        : ['label' => $search !== '' ? 'Resident' : 'Review Due', 'cls' => 'bg-slate-100 text-slate-700']));
                        @endphp
                        <a href="{{ route('clinical.doctor', array_filter(['centre_id' => $centreQueryParam, 'filter' => $queueFilter === 'all' ? null : $queueFilter, 'q' => $search ?: null, 'admission_id' => $adm->id])) }}"
                           class="flex items-start gap-2.5 px-3.5 py-3 transition {{ $isSel ? 'bg-teal-50/70 border-l-[3px] border-[#0D9488]' : 'hover:bg-slate-50 border-l-[3px] border-transparent' }}">
                            <div class="w-8 h-8 rounded-lg {{ $isSel ? 'bg-[#0D9488] text-white' : 'bg-slate-100 text-slate-700' }} font-bold text-[11px] flex items-center justify-center shrink-0">
                                {{ $adm->client?->initials() ?? 'RS' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-bold text-[#0F172A] truncate">{{ $adm->client?->displayName() }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9.5px] font-semibold shrink-0">{{ $adm->centre?->code }}</span>
                                </div>
                                <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded {{ $reasonBadge['cls'] }} text-[9.5px] font-bold">{{ $reasonBadge['label'] }}</span>
                                    <span class="font-mono text-[10px] text-slate-400">{{ $adm->bed?->displayLabel() ?? $adm->admission_code }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                @endif

                @if($pendingResidentialIntakes->isEmpty() && $observationHoldIntakes->isEmpty() && $attentionAdmissions->isEmpty())
                    <div class="px-4 py-10 text-center text-slate-400">
                        <div class="font-semibold text-slate-600">All Clear ✓</div>
                        <p class="mt-1 text-[11px]">No arrivals, due follow-ups, abnormal vitals, or unreviewed labs right now. Use search above or Clients Directory to open any resident.</p>
                    </div>
                @endif
            </div>
        </aside>

        {{-- RIGHT CANVAS: Unified Single-Patient Clinical Encounter (NO 4-Tab Fragmentation!) --}}
        <div class="flex-1 min-w-0 w-full space-y-4">
            @if($selectedClient && ($selectedIntake || $selectedAdmission))
                @php
                    $lv = $episodeVitals->first();
                    $guardian = $selectedClient->primaryGuardian;
                    $currentDecision = old('clearance_status', $episodeAssessment?->medical_clearance_decision ?: 'cleared');
                    $currentRisk = old('withdrawal_risk_level', $episodeAssessment?->withdrawal_risk_level ?: 'low');
                @endphp

                <div class="bg-white border border-slate-200/90 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden text-xs">
                    {{-- Patient Clinical Context Header --}}
                    <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-[#0F172A] text-white font-bold text-sm flex items-center justify-center shrink-0">
                                {{ $selectedClient->initials() }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-[#0F172A]">{{ $selectedClient->displayName() }}</h2>
                                    <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600">{{ $selectedClient->client_code }}</span>
                                    <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-semibold">
                                        {{ $selectedIntake?->centre?->code ?? $selectedAdmission?->centre?->code }}
                                    </span>
                                    @if($selectedClient->substancesSummary())
                                        <span class="text-[11px] px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 font-semibold">{{ $selectedClient->substancesSummary() }}</span>
                                    @endif
                                </div>
                                <div class="text-[11.5px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2">
                                    <span>{{ $selectedClient->gender }}@if($selectedClient->ageYears() !== null), {{ $selectedClient->ageYears() }} yrs @endif</span>
                                    <span>&middot;</span>
                                    <span class="font-mono">{{ $selectedAdmission ? ($selectedAdmission->bed?->displayLabel() ?? $selectedAdmission->admission_code) : $selectedIntake?->intake_ref }}</span>
                                    @if($guardian)
                                        <span>&middot;</span>
                                        <span>Guardian: <strong class="text-slate-700">{{ $guardian->full_name }}</strong> ({{ $guardian->phone }})</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($selectedIntake)
                                <a href="{{ route('reception.intakes.show', $selectedIntake) }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold">Intake Sheet</a>
                            @endif
                            <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold">Client File &rarr;</a>
                        </div>
                    </div>

                    {{-- Reception Handover Note (if intake) --}}
                    @if($selectedIntake && ($selectedIntake->reason_for_rehab || $selectedIntake->administrative_notes))
                        <div class="px-5 py-2.5 bg-teal-50/40 border-b border-slate-100 text-[11.5px] text-slate-700">
                            <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#0F766E] mr-2">Reception Handover:</span>
                            <span>{{ $selectedIntake->reason_for_rehab ?: $selectedIntake->administrative_notes }}</span>
                        </div>
                    @endif

                    {{-- Immediate Patient-Scoped Alerts: Abnormal Vitals & Pending Labs --}}
                    @if($clientFlaggedVitals->isNotEmpty() || $clientPendingLabs->isNotEmpty())
                        <div class="px-5 py-3 bg-red-50/50 border-b border-red-100 space-y-2">
                            @foreach($clientFlaggedVitals as $fv)
                                <form method="POST" action="{{ route('clinical.doctor.vitals.acknowledge', $fv) }}" class="bg-white border border-red-200 rounded-xl px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
                                    @csrf
                                    <div>
                                        <span class="px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold mr-1.5">ABNORMAL VITAL</span>
                                        <span class="font-mono font-semibold text-slate-800">BP {{ $fv->bp_systolic ?? '-' }}/{{ $fv->bp_diastolic ?? '-' }} &middot; P {{ $fv->pulse ?? '-' }} &middot; T {{ $fv->temp_c ?? '-' }}°C @if($fv->withdrawal_score !== null) &middot; W/D {{ $fv->withdrawal_score }} @endif</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="text" name="doctor_review_note" required placeholder="Clinical action note *" class="rounded-lg border border-slate-300 px-2.5 py-1 w-52">
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-[#DC2626] text-white font-semibold cursor-pointer">Acknowledge</button>
                                    </div>
                                </form>
                            @endforeach

                            @foreach($clientPendingLabs as $plab)
                                <form method="POST" action="{{ route('clinical.doctor.labs.review', $plab) }}" class="bg-white border border-amber-200 rounded-xl px-3.5 py-2 flex flex-wrap items-center justify-between gap-2">
                                    @csrf
                                    <div>
                                        <span class="px-1.5 py-0.5 rounded bg-[#D97706] text-white text-[10px] font-bold mr-1.5">LAB TO SIGN</span>
                                        <strong class="text-[#0F172A]">{{ strtoupper($plab->test_type) }}:</strong>
                                        <span class="text-slate-600">{{ $plab->result_summary }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <select name="result_status" required class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                            <option value="normal">Normal</option>
                                            <option value="abnormal">Abnormal</option>
                                            <option value="critical">Critical</option>
                                        </select>
                                        <input type="text" name="review_interpretation" required placeholder="Interpretation *" class="rounded-lg border border-slate-300 px-2.5 py-1 w-48">
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Sign</button>
                                    </div>
                                </form>
                            @endforeach
                        </div>
                    @endif

                    {{-- PRIMARY CLINICAL ACTION: Day-1 Clearance (for New Arrival) OR Progress Review (for Resident / Observation) --}}
                    @if($isNewArrivalWaiting)
                        <form method="POST" action="{{ route('clinical.intakes.doctor-clearance', $selectedIntake) }}">
                            @csrf
                            <div class="p-5 space-y-5">
                                {{-- 1. Baseline Vital Signs --}}
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">1. Baseline Vital Signs</h3>
                                        <span class="text-[11px] text-slate-400">{{ $lv ? 'Recorded ' . $lv->recorded_at?->format('d M H:i') : 'Optional — record directly if not captured by Nursing' }}</span>
                                    </div>
                                    @if($lv)
                                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">BP</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->bp_systolic ?? '-' }}/{{ $lv->bp_diastolic ?? '-' }}</div></div>
                                            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Pulse</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->pulse ?? '-' }}</div></div>
                                            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Temp °C</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->temp_c ?? '-' }}</div></div>
                                            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Weight kg</div><div class="font-mono font-bold text-sm text-[#0F172A]">{{ $lv->weight_kg ?? '-' }}</div></div>
                                            <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80"><div class="text-[10px] text-slate-400 uppercase">Withdrawal</div><div class="font-mono font-bold text-sm text-[#D97706]">{{ $lv->withdrawal_score ?? '-' }}</div></div>
                                        </div>
                                    @else
                                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                                            <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">BP Systolic</label><input type="number" name="bp_systolic" value="{{ old('bp_systolic') }}" placeholder="120" min="50" max="260" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono"></div>
                                            <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">BP Diastolic</label><input type="number" name="bp_diastolic" value="{{ old('bp_diastolic') }}" placeholder="80" min="30" max="160" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono"></div>
                                            <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">Pulse (bpm)</label><input type="number" name="pulse" value="{{ old('pulse') }}" placeholder="76" min="30" max="220" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono"></div>
                                            <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">Temp (°C)</label><input type="number" step="0.1" name="temp_c" value="{{ old('temp_c') }}" placeholder="36.6" min="33" max="43" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono"></div>
                                            <div><label class="block text-[10.5px] font-semibold text-slate-500 mb-1">Weight (kg)</label><input type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg') }}" placeholder="70.0" min="20" max="250" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono"></div>
                                        </div>
                                    @endif
                                </div>

                                {{-- 2. Clinical Assessment --}}
                                <div class="grid sm:grid-cols-2 gap-3.5">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Presenting Complaint &amp; Substance History *</label>
                                        <textarea name="chief_complaint" rows="2" required placeholder="Presenting complaints, last use, symptoms..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('chief_complaint', $episodeAssessment?->presenting_problem) }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Physical &amp; Mental Examination Findings</label>
                                        <textarea name="clinical_findings" rows="2" placeholder="Appearance, orientation, tremors, systemic findings..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('clinical_findings', $episodeAssessment?->clinical_impression) }}</textarea>
                                    </div>
                                </div>

                                {{-- 3. Risk, Diagnosis & Plan --}}
                                <div class="grid sm:grid-cols-12 gap-3.5">
                                    <div class="sm:col-span-4">
                                        <label class="block font-semibold text-slate-700 mb-1">Withdrawal Risk</label>
                                        <div class="grid grid-cols-4 gap-1">
                                            @foreach(['low' => 'Low', 'moderate' => 'Mod', 'high' => 'High', 'severe' => 'Severe'] as $rk => $rl)
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="withdrawal_risk_level" value="{{ $rk }}" @checked($currentRisk === $rk) class="peer sr-only">
                                                    <div class="py-2 text-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600 font-semibold peer-checked:border-[#0F172A] peer-checked:bg-[#0F172A] peer-checked:text-white transition">{{ $rl }}</div>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label class="block font-semibold text-slate-700 mb-1">Working Diagnosis</label>
                                        <input type="text" name="diagnosis" value="{{ old('diagnosis') }}" placeholder="e.g. Alcohol Use Disorder" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label class="block font-semibold text-slate-700 mb-1">Initial Medical Plan</label>
                                        <input type="text" name="treatment_plan" value="{{ old('treatment_plan') }}" placeholder="Hydration, Thiamine, vitals q8h" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    </div>
                                </div>

                                {{-- 4. Section R Decision Cards --}}
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Section R — Medical Clearance Decision *</label>
                                    <div class="grid sm:grid-cols-3 gap-2.5 mb-3">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="clearance_status" value="cleared" @checked($currentDecision === 'cleared') class="peer sr-only">
                                            <div class="p-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 peer-checked:border-[#0D9488] peer-checked:bg-teal-50/70 peer-checked:ring-1 peer-checked:ring-[#0D9488] transition">
                                                <div class="flex items-center justify-between"><span class="font-bold text-[#0F172A]">Cleared for Admission</span><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span></div>
                                                <p class="text-[11px] text-slate-500 mt-0.5">Ready for Room &amp; Bed immediately.</p>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="clearance_status" value="special_observation" @checked($currentDecision === 'special_observation') class="peer sr-only">
                                            <div class="p-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 peer-checked:border-[#D97706] peer-checked:bg-amber-50/70 peer-checked:ring-1 peer-checked:ring-[#D97706] transition">
                                                <div class="flex items-center justify-between"><span class="font-bold text-[#0F172A]">Special Observation</span><span class="w-2.5 h-2.5 rounded-full bg-[#D97706]"></span></div>
                                                <p class="text-[11px] text-slate-500 mt-0.5">Hold for close clinical monitoring.</p>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="clearance_status" value="not_cleared" @checked(in_array($currentDecision, ['not_cleared', 'hospital_referral'], true)) class="peer sr-only">
                                            <div class="p-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 peer-checked:border-[#DC2626] peer-checked:bg-red-50/70 peer-checked:ring-1 peer-checked:ring-[#DC2626] transition">
                                                <div class="flex items-center justify-between"><span class="font-bold text-[#0F172A]">Not Cleared / Refer</span><span class="w-2.5 h-2.5 rounded-full bg-[#DC2626]"></span></div>
                                                <p class="text-[11px] text-slate-500 mt-0.5">Unstable — do not admit; hospital care.</p>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="grid sm:grid-cols-12 gap-3">
                                        <div class="sm:col-span-8">
                                            <label class="block font-semibold text-slate-700 mb-1">Doctor Clearance Remarks *</label>
                                            <input type="text" name="clearance_summary" required value="{{ old('clearance_summary', $episodeAssessment?->medical_officer_comments) }}" placeholder="Document medical clearance rationale..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        </div>
                                        <div class="sm:col-span-4">
                                            <label class="block font-semibold text-slate-700 mb-1">Next Follow-Up Date</label>
                                            <input type="date" name="follow_up_date" value="{{ old('follow_up_date', today()->addDays(7)->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="px-5 py-3.5 bg-slate-50/90 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-[11px] text-slate-500">Finalizing removes this arrival from Waiting and routes them to the next stage.</span>
                                <div class="flex items-center gap-2.5">
                                    <button type="submit" name="submit_mode" value="draft" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer">Save Draft</button>
                                    <button type="submit" name="submit_mode" value="finalize" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Sign &amp; Finalize Section R &rarr;</button>
                                </div>
                            </div>
                        </form>
                    @else
                        {{-- Active Resident OR Observation Hold: Follow-Up Clinical Review Form --}}
                        <div class="p-5 space-y-4">
                            @if($selectedIntake && $selectedIntake->doctor_cleared_at)
                                <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <strong class="text-amber-950">Section R Status: {{ strtoupper(str_replace('_', ' ', (string) $selectedIntake->doctor_clearance_status)) }}</strong>
                                        <span class="text-slate-600 ml-2">{{ $selectedIntake->doctor_clearance_summary }}</span>
                                    </div>
                                    <span class="text-[11px] font-mono text-amber-800">{{ $selectedIntake->doctor_cleared_at->format('d M Y H:i') }}</span>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('clinical.doctor.consultations.store') }}" class="space-y-3">
                                @csrf
                                @if($selectedAdmission)
                                    <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                @elseif($selectedIntake)
                                    <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                                @endif
                                <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Clinical Progress Review &amp; Schedule Next Follow-Up</h3>
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div><label class="block font-semibold text-slate-700 mb-1">Review Complaint / Focus *</label><input type="text" name="chief_complaint" required placeholder="e.g. Weekly medical review & sleep check" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                                    <div><label class="block font-semibold text-slate-700 mb-1">Diagnosis / Clinical Impression</label><input type="text" name="diagnosis" placeholder="Working diagnosis" class="w-full rounded-lg border border-slate-300 px-3 py-2"></div>
                                    <div><label class="block font-semibold text-slate-700 mb-1">Examination Findings</label><textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea></div>
                                    <div><label class="block font-semibold text-slate-700 mb-1">Medical Plan</label><textarea name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea></div>
                                </div>
                                <div class="flex flex-wrap items-end justify-between gap-3 pt-2 border-t border-slate-100">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Next Review Date (Auto-queues when due)</label>
                                            <input type="date" name="follow_up_date" value="{{ today()->addDays(7)->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Observation Level</label>
                                            <select name="observation_status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                                <option value="routine">Routine</option>
                                                <option value="detox_supervision">Detox Supervision</option>
                                                <option value="special_observation">Special Observation</option>
                                                <option value="high_watch">High Watch</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Medical Review</button>
                                </div>
                            </form>

                            @if($episodeConsults->isNotEmpty())
                                <div class="pt-3 border-t border-slate-100 space-y-2">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Recent Reviews ({{ $episodeConsults->count() }})</div>
                                    @foreach($episodeConsults->take(4) as $mc)
                                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-[#0F172A]">{{ $mc->chief_complaint }}</span>
                                                <span class="font-mono text-[10.5px] text-slate-400">{{ $mc->consulted_at?->format('d M Y H:i') }}</span>
                                            </div>
                                            @if($mc->diagnosis || $mc->treatment_plan)
                                                <div class="text-slate-600 mt-0.5">{{ $mc->diagnosis }} {{ $mc->treatment_plan ? '— ' . $mc->treatment_plan : '' }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- ===================================================================== --}}
                    {{-- INLINE PATIENT ORDERS (RX, LABS, REFERRAL, DISCHARGE — NO TAB SWITCH!) --}}
                    {{-- ===================================================================== --}}
                    <div class="px-5 py-4 bg-slate-50/60 border-t border-slate-200/80 space-y-2.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Clinical Orders &amp; Actions for {{ $selectedClient->displayName() }}</div>

                        <div class="grid sm:grid-cols-2 gap-2.5">
                            {{-- 1. Prescriptions --}}
                            <details class="bg-white rounded-xl border border-slate-200 p-3.5">
                                <summary class="cursor-pointer font-bold text-[#0F172A] flex items-center justify-between">
                                    <span>+ Prescribe Medication</span>
                                    <span class="font-mono text-[10.5px] text-[#0D9488]">{{ $episodePrescriptions->where('status', 'active')->count() }} active</span>
                                </summary>
                                <form method="POST" action="{{ route('clinical.doctor.prescriptions.store') }}" class="space-y-2.5 mt-3">
                                    @csrf
                                    @if($selectedAdmission)
                                        <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                    @elseif($selectedIntake)
                                        <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                                    @endif
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" name="drug_name" required placeholder="Medication *" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <input type="text" name="strength" placeholder="Strength (100mg)" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <input type="text" name="dosage" required placeholder="Dose (1 tab) *" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <input type="text" name="route" value="Oral" required placeholder="Route *" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <input type="text" name="frequency_text" placeholder="Freq (BD / PRN)" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <input type="number" name="duration_days" value="7" min="1" placeholder="Days" class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                        <input type="date" name="start_date" value="{{ today()->toDateString() }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                        <input type="date" name="end_date" value="{{ today()->addDays(7)->toDateString() }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                    </div>
                                    <button type="submit" class="w-full py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Save Prescription</button>
                                </form>
                                @if($episodePrescriptions->isNotEmpty())
                                    <div class="mt-3 pt-2.5 border-t border-slate-100 divide-y divide-slate-100">
                                        @foreach($episodePrescriptions as $rx)
                                            <div class="py-1.5 flex items-center justify-between gap-2">
                                                <div><strong class="text-slate-800">{{ $rx->drug_name }}</strong> <span class="text-slate-500">{{ $rx->dosage }} &middot; {{ $rx->frequencySummary() }}</span></div>
                                                @if($rx->status === 'active')
                                                    <form method="POST" action="{{ route('clinical.doctor.prescriptions.discontinue', $rx) }}">
                                                        @csrf
                                                        <input type="hidden" name="discontinue_reason" value="Discontinued by Doctor">
                                                        <button type="submit" class="text-[11px] font-semibold text-[#DC2626] hover:underline cursor-pointer">Stop</button>
                                                    </form>
                                                @else
                                                    <span class="text-[10px] uppercase text-slate-400">{{ $rx->status }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </details>

                            {{-- 2. Laboratory / Investigations --}}
                            <details class="bg-white rounded-xl border border-slate-200 p-3.5">
                                <summary class="cursor-pointer font-bold text-[#0F172A] flex items-center justify-between">
                                    <span>+ Order / Record Lab Test</span>
                                    <span class="font-mono text-[10.5px] text-slate-500">{{ $selectedClient->labRecords->count() }} tests</span>
                                </summary>
                                <form method="POST" action="{{ route('clinical.doctor.labs.store') }}" enctype="multipart/form-data" class="space-y-2.5 mt-3">
                                    @csrf
                                    @if($selectedAdmission)
                                        <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                    @elseif($selectedIntake)
                                        <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                                    @endif
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" name="test_type" required placeholder="Test name (e.g. LFT) *" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <input type="date" name="tested_at" value="{{ today()->toDateString() }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                    </div>
                                    <input type="text" name="clinical_indication" placeholder="Clinical indication" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <input type="text" name="result_summary" placeholder="Result summary (leave blank if ordered)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <button type="submit" class="w-full py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Save Lab Order</button>
                                </form>
                            </details>

                            {{-- 3. External Hospital Referral --}}
                            <details class="bg-white rounded-xl border border-slate-200 p-3.5">
                                <summary class="cursor-pointer font-bold text-[#0F172A] flex items-center justify-between">
                                    <span>+ Hospital Referral</span>
                                    <span class="font-mono text-[10.5px] text-slate-500">{{ $clientReferrals->count() }}</span>
                                </summary>
                                <form method="POST" action="{{ route('clinical.doctor.referrals.store') }}" class="space-y-2 mt-3">
                                    @csrf
                                    @if($selectedAdmission)
                                        <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                    @elseif($selectedIntake)
                                        <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                                    @endif
                                    <input type="text" name="destination_hospital" required placeholder="Destination hospital *" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <input type="text" name="referral_reason" required placeholder="Reason *" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <input type="text" name="clinical_indication" required placeholder="Clinical indication *" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <input type="date" name="referral_date" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                    <button type="submit" class="w-full py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Create Referral</button>
                                </form>
                                @foreach($clientReferrals as $ref)
                                    <div class="mt-2.5 pt-2 border-t border-slate-100 space-y-1.5">
                                        <div class="flex justify-between"><strong>{{ $ref->destination_hospital }}</strong><span class="uppercase text-[10px] font-bold text-slate-500">{{ str_replace('_', ' ', $ref->status) }}</span></div>
                                        @if(! in_array($ref->status, ['closed', 'cancelled'], true))
                                            <form method="POST" action="{{ route('clinical.doctor.referrals.status', $ref) }}" class="flex gap-1.5">
                                                @csrf
                                                <select name="status" class="rounded border border-slate-300 px-1.5 py-1 bg-white text-[11px]">
                                                    @foreach(['approved_arranged','sent_to_hospital','admitted_elsewhere','returned_to_centre','reassessed','closed','cancelled'] as $st)
                                                        <option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="return_assessment" placeholder="Notes" class="flex-1 rounded border border-slate-300 px-2 py-1 text-[11px]">
                                                <button type="submit" class="px-2 py-1 rounded bg-[#0F172A] text-white font-semibold cursor-pointer">Save</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </details>

                            {{-- 4. Medical Discharge / AMA Closure (only for admitted residents) --}}
                            @if($selectedAdmission)
                                <details class="bg-white rounded-xl border border-slate-200 p-3.5">
                                    <summary class="cursor-pointer font-bold text-[#DC2626]">+ Medical Discharge / AMA</summary>
                                    <form method="POST" action="{{ route('clinical.doctor.medical-closure.store', $selectedAdmission) }}" class="space-y-2 mt-3">
                                        @csrf
                                        <select name="closure_type" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-semibold">
                                            <option value="medical_discharge">Planned Medical Discharge</option>
                                            <option value="ama">Against Medical Advice (AMA)</option>
                                            <option value="absconded">Absconded</option>
                                        </select>
                                        <input type="text" name="condition_at_closure" required placeholder="Condition at closure *" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <textarea name="clinical_assessment" rows="2" required placeholder="Clinical summary *" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5"></textarea>
                                        <button type="submit" class="w-full py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Record Clinical Closure</button>
                                    </form>
                                </details>
                            @endif
                        </div>

                        @if($breakGlassEnabled)
                            <details class="bg-amber-50/50 rounded-xl border border-amber-200 p-3">
                                <summary class="cursor-pointer font-semibold text-amber-900">Emergency Break-Glass (Confidential Psychology Notes)</summary>
                                <form method="POST" action="{{ route('clinical.doctor.break-glass.activate', $selectedClient) }}" class="mt-2.5 flex flex-wrap gap-2">
                                    @csrf
                                    <input type="text" name="reason" required minlength="10" placeholder="Documented emergency reason *" class="flex-1 rounded-lg border border-amber-300 bg-white px-2.5 py-1.5">
                                    <input type="number" name="duration_minutes" value="30" min="5" max="60" class="w-20 rounded-lg border border-amber-300 bg-white px-2 py-1.5 font-mono">
                                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#D97706] text-white font-bold cursor-pointer">Activate</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            @elseif(isset($selectedOpdVisit) && $selectedOpdVisit && $selectedOpdVisit->client)
                {{-- Legacy OPD compatibility card (only when explicitly opened via ?opd_id=) --}}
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
                    <div class="text-base font-bold text-[#0F172A]">Doctor Queue Clear ✓</div>
                    <p class="mt-1">No patients currently waiting for urgent Doctor action. Select a patient from the queue or search by name on the left.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
