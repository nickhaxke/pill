@extends('layouts.app')

@section('title', __('shms.nav_doctor') . ' — SHMS')

@section('content')
@php
    $centreQueryParam = $centreId > 0 ? $centreId : 'all';
    $tabs = [
        'arrivals' => ['label' => 'Arrivals', 'badge' => $kpis['arrivals_awaiting']],
        'residents' => ['label' => 'Active Residents', 'badge' => $kpis['active_residents']],
        'orders' => ['label' => 'Rx & Labs', 'badge' => $pendingLabReviews->count()],
        'referrals' => ['label' => 'Referrals & Discharge', 'badge' => $referrals->total()],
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
@endphp

<div class="max-w-7xl mx-auto space-y-5">
    {{-- Minimal Clean Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0F172A]">Doctor Workspace</h1>
            <p class="text-xs text-slate-500 mt-0.5">Examine arrivals, clear for Room/Bed, manage residents &amp; prescriptions.</p>
        </div>

        <form method="GET" action="{{ route('clinical.doctor') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if($accessibleCentres->count() > 1)
                <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white font-semibold text-slate-700">
                    <option value="all" @selected($centreId === 0)>All My Centres ({{ $accessibleCentres->pluck('code')->implode(', ') }})</option>
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
            @endif
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name or ref..."
                   class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white w-44">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">Find</button>
        </form>
    </div>

    {{-- Alert if another assigned centre has waiting arrivals --}}
    @if(($otherCentresPendingArrivalsCount ?? 0) > 0)
        <div class="bg-amber-50 border border-amber-300 rounded-xl px-4 py-2.5 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
            <span><strong>{{ $otherCentresPendingArrivalsCount }} new arrival(s)</strong> awaiting Doctor review in your other assigned centre(s).</span>
            <a href="{{ route('clinical.doctor', ['centre_id' => 'all', 'tab' => 'arrivals']) }}" class="px-3 py-1 rounded-lg bg-[#0F172A] text-white font-semibold">
                View All My Centres &rarr;
            </a>
        </div>
    @endif

    {{-- Simple Clean Tab Navigation --}}
    <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-2.5 text-xs" role="tablist">
        @foreach($tabs as $tabKey => $tabMeta)
            <a href="{{ route('clinical.doctor', array_filter(['centre_id' => $centreQueryParam, 'tab' => $tabKey, 'intake_id' => $selectedIntake?->id, 'admission_id' => $selectedAdmission?->id, 'client_id' => $selectedClient?->id])) }}"
               role="tab" aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}"
               class="px-3.5 py-2 rounded-lg font-semibold inline-flex items-center gap-2 transition {{ $activeTab === $tabKey ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>{{ $tabMeta['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded font-mono text-[10.5px] {{ $activeTab === $tabKey ? 'bg-white/20 text-white' : ($tabKey === 'arrivals' && $tabMeta['badge'] > 0 ? 'bg-amber-100 text-[#D97706]' : 'bg-slate-100 text-slate-600') }}">{{ $tabMeta['badge'] }}</span>
            </a>
        @endforeach
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-3.5 text-xs">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- TAB 1: ARRIVALS & MEDICAL CLEARANCE (CLEAN 2-COLUMN SCREEN)       --}}
    {{-- ================================================================= --}}
    @if($activeTab === 'arrivals')
        <div class="grid lg:grid-cols-12 gap-5 items-start">
            {{-- Left Column: Simple Waiting Queue --}}
            <div class="lg:col-span-4 space-y-3">
                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between text-xs">
                        <span class="font-bold text-[#0F172A]">Waiting for Doctor</span>
                        <span class="font-mono font-bold text-[#D97706]">{{ $pendingResidentialIntakes->count() }}</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse($pendingResidentialIntakes as $rIntake)
                            @php $isSel = $selectedIntake && $selectedIntake->id === $rIntake->id; @endphp
                            <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals', 'intake_id' => $rIntake->id]) }}"
                               class="block px-4 py-3 text-xs transition {{ $isSel ? 'bg-teal-50/70 border-l-4 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#0F172A] truncate">{{ $rIntake->client?->displayName() }}</span>
                                    @if($rIntake->emergency_flag)
                                        <span class="px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold">URGENT</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px] font-semibold">{{ $rIntake->centre?->code }}</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] text-slate-400 mt-0.5">
                                    {{ $rIntake->intake_ref }} &middot; {{ $rIntake->arrival_at?->format('d M H:i') }}
                                </div>
                            </a>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-400">No new arrivals waiting right now.</div>
                        @endforelse
                    </div>
                </div>

                @if(isset($recentlyClearedIntakes) && $recentlyClearedIntakes->isNotEmpty())
                    <details class="bg-white border border-slate-200 rounded-xl text-xs">
                        <summary class="px-4 py-3 cursor-pointer font-semibold text-slate-600 flex items-center justify-between">
                            <span>Recently Cleared ({{ $recentlyClearedIntakes->count() }})</span>
                        </summary>
                        <div class="divide-y divide-slate-100 border-t border-slate-100">
                            @foreach($recentlyClearedIntakes as $rc)
                                <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals', 'intake_id' => $rc->id]) }}"
                                   class="block px-4 py-2.5 hover:bg-slate-50">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-800 truncate">{{ $rc->client?->displayName() }}</span>
                                        <span class="text-[10.5px] font-semibold text-[#0D9488]">{{ $rc->nextResponsibleDepartment() }}</span>
                                    </div>
                                    <div class="font-mono text-[10.5px] text-slate-400">{{ $rc->centre?->code }} &middot; {{ $rc->intake_ref }}</div>
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>

            {{-- Right Column: ONE Calm Clinical Check Card --}}
            <div class="lg:col-span-8">
                @if($selectedIntake && $selectedClient)
                    @php
                        $isSectionRFinalized = (bool) ($selectedIntake->assessment?->is_finalized);
                        $docDone = $selectedIntake->hasValidDoctorClearance();
                        $bedDone = $selectedIntake->intake_stage === \App\Models\AdmissionIntake::STAGE_ADMITTED;
                    @endphp
                    <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-5 text-xs">
                        {{-- Clean 3-Step Flow Strip --}}
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">1. Reception ✓</span>
                            <span class="text-slate-300">&rarr;</span>
                            <span class="px-2.5 py-1 rounded-full {{ $docDone ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-900 border-amber-300' }} border font-bold">
                                2. Doctor Check {{ $docDone ? '✓' : '← NOW' }}
                            </span>
                            <span class="text-slate-300">&rarr;</span>
                            <span class="px-2.5 py-1 rounded-full {{ $bedDone ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }} border font-semibold">
                                3. Room &amp; Bed {{ $bedDone ? '✓' : '' }}
                            </span>
                            <span class="ml-auto text-slate-400">Cashier tracks billing in parallel</span>
                        </div>

                        {{-- Client Identity & Handover Summary --}}
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-lg font-bold text-[#0F172A]">{{ $selectedClient->displayName() }}</h2>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[11px] font-semibold text-slate-600">{{ $selectedIntake->centre?->code }}</span>
                                </div>
                                <div class="text-slate-500 mt-0.5">
                                    <span class="font-mono">{{ $selectedClient->client_code }}</span>
                                    &middot; {{ $selectedClient->gender }}
                                    @if($selectedClient->ageYears() !== null) &middot; {{ $selectedClient->ageYears() }} yrs @endif
                                    &middot; Ref: <span class="font-mono">{{ $selectedIntake->intake_ref }}</span>
                                </div>
                                @if($selectedIntake->reason_for_rehab || $selectedIntake->administrative_notes)
                                    <p class="mt-2 text-slate-700 bg-slate-50 border border-slate-200/70 rounded-lg px-3 py-2">
                                        {{ $selectedIntake->reason_for_rehab ?: $selectedIntake->administrative_notes }}
                                    </p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold">Client File</a>
                            </div>
                        </div>

                        {{-- Initial Nursing Vitals (only shown if recorded) --}}
                        @if($episodeVitals->isNotEmpty())
                            @php $lv = $episodeVitals->first(); @endphp
                            <div class="flex flex-wrap items-center gap-4 px-3.5 py-2.5 rounded-lg bg-slate-50 border border-slate-200/70 text-[11.5px]">
                                <span class="font-semibold text-slate-500">Latest Vitals:</span>
                                <span class="font-mono font-bold text-[#0F172A]">BP {{ $lv->bp_systolic ?? '-' }}/{{ $lv->bp_diastolic ?? '-' }}</span>
                                <span class="font-mono">Pulse {{ $lv->pulse ?? '-' }}</span>
                                <span class="font-mono">Temp {{ $lv->temp_c ?? '-' }}°C</span>
                                @if($lv->withdrawal_score !== null)
                                    <span class="font-mono text-[#D97706] font-bold">Withdrawal {{ $lv->withdrawal_score }}</span>
                                @endif
                            </div>
                        @endif

                        {{-- Clean Section R Medical Clearance Form --}}
                        @if($isSectionRFinalized)
                            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-950 space-y-1.5">
                                <div class="font-bold text-sm">
                                    Doctor Clearance Complete: {{ strtoupper(str_replace('_', ' ', (string) $selectedIntake->doctor_clearance_status)) }} ✓
                                </div>
                                <p class="text-slate-700">{{ $selectedIntake->doctor_clearance_summary }}</p>
                                <div class="text-[11px] text-emerald-800 pt-1">
                                    Signed by {{ $selectedIntake->doctorClearer?->name ?? 'Doctor' }} on {{ $selectedIntake->doctor_cleared_at?->format('d M Y H:i') }}
                                    &middot; Next Step: <strong>{{ $selectedIntake->nextResponsibleDepartment() }}</strong>
                                </div>
                            </div>
                        @else
                            <form method="POST" action="{{ route('clinical.intakes.doctor-clearance', $selectedIntake) }}" class="space-y-4">
                                @csrf

                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Presenting Complaint &amp; Initial Assessment *</label>
                                    <textarea name="chief_complaint" rows="2" required placeholder="Brief clinical assessment findings..." class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:outline-none">{{ old('chief_complaint', $episodeAssessment?->presenting_problem) }}</textarea>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Medical Decision (Section R) *</label>
                                        <select name="clearance_status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold text-[#0F172A]">
                                            <option value="cleared">Cleared — Ready for Room &amp; Bed</option>
                                            <option value="special_observation">Special Observation {{ $specialObsAllowsBed ? '(High-Watch Bed)' : '(Clinical Hold)' }}</option>
                                            <option value="not_cleared">Not Cleared (Do Not Admit)</option>
                                            <option value="detox_supervision">Detox Supervision</option>
                                            <option value="hospital_referral">Refer to External Hospital</option>
                                            <option value="further_assessment">Further Assessment Required</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Clearance Summary *</label>
                                        <input type="text" name="clearance_summary" required value="{{ old('clearance_summary', $episodeAssessment?->medical_officer_comments) }}" placeholder="e.g. Medically stable for residential admission" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    </div>
                                </div>

                                {{-- Optional Detailed Clinical Fields Tucked Neatly Out of the Way --}}
                                <details class="rounded-lg border border-slate-200 px-3.5 py-2.5">
                                    <summary class="cursor-pointer font-semibold text-slate-600">Optional: Detailed Examination, Diagnosis &amp; Treatment Plan</summary>
                                    <div class="grid sm:grid-cols-2 gap-3 mt-3">
                                        <div>
                                            <label class="block font-semibold text-slate-600 mb-1">Physical &amp; Mental Findings</label>
                                            <textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('clinical_findings', $episodeAssessment?->clinical_impression) }}</textarea>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-600 mb-1">Diagnosis</label>
                                            <input type="text" name="diagnosis" value="{{ old('diagnosis') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-600 mb-1">Withdrawal Risk</label>
                                            <select name="withdrawal_risk_level" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                                <option value="">Select...</option>
                                                @foreach(['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High', 'severe' => 'Severe'] as $rk => $rl)
                                                    <option value="{{ $rk }}" @selected(old('withdrawal_risk_level', $episodeAssessment?->withdrawal_risk_level) === $rk)>{{ $rl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-600 mb-1">Follow-Up Review Date</label>
                                            <input type="date" name="follow_up_date" value="{{ old('follow_up_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block font-semibold text-slate-600 mb-1">Medical Plan</label>
                                            <input type="text" name="treatment_plan" value="{{ old('treatment_plan') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                        </div>
                                    </div>
                                </details>

                                {{-- Just 2 Clean Action Buttons --}}
                                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                                    <button type="submit" name="submit_mode" value="draft" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                                        Save Draft
                                    </button>
                                    <button type="submit" name="submit_mode" value="finalize" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                        Finalize Section R Clearance &rarr;
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @elseif(isset($selectedOpdVisit) && $selectedOpdVisit && $selectedOpdVisit->client)
                    {{-- Legacy OPD compatibility card (only shown when explicitly opened via ?opd_id=) --}}
                    @php $opdClient = $selectedOpdVisit->client; @endphp
                    <div class="bg-white border border-slate-200 rounded-xl p-5 text-xs space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <span class="font-mono font-bold text-[#0D9488]">{{ $selectedOpdVisit->visit_no }}</span>
                                <h2 class="text-base font-bold text-[#0F172A]">{{ $opdClient->displayName() }} ({{ $opdClient->client_code }})</h2>
                                <div class="text-slate-500">{{ $opdClient->gender }} @if($opdClient->tribe) &middot; {{ $opdClient->tribe }} @endif</div>
                            </div>
                            <a href="{{ route('clients.show', $opdClient) }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Client File</a>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3 bg-slate-50 rounded-lg p-3">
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
                    <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-xs text-slate-400">
                        Select an arrival on the left to review and clear for Room &amp; Bed allocation.
                    </div>
                @endif
            </div>
        </div>

    {{-- ================================================================= --}}
    {{-- TAB 2: ACTIVE RESIDENTS & MEDICAL WATCHLIST                       --}}
    {{-- ================================================================= --}}
    @elseif($activeTab === 'residents')
        <div class="space-y-4 text-xs">
            @if($flaggedVitals->isNotEmpty())
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 space-y-2">
                    <div class="font-bold text-[#DC2626]">Abnormal Vitals Requiring Review ({{ $flaggedVitals->count() }})</div>
                    @foreach($flaggedVitals as $fv)
                        <form method="POST" action="{{ route('clinical.doctor.vitals.acknowledge', $fv) }}" class="bg-white border border-red-100 rounded-lg px-3 py-2 flex flex-wrap items-center justify-between gap-2">
                            @csrf
                            <div>
                                <strong>{{ $fv->client?->displayName() }}</strong>
                                <span class="font-mono text-slate-600 ml-2">BP {{ $fv->bp_systolic ?? '-' }}/{{ $fv->bp_diastolic ?? '-' }} &middot; P {{ $fv->pulse ?? '-' }} &middot; T {{ $fv->temp_c ?? '-' }}°C</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" name="doctor_review_note" required placeholder="Doctor review note..." class="rounded-lg border border-slate-300 px-2.5 py-1 w-52">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-[#DC2626] text-white font-semibold cursor-pointer">Acknowledge</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            @endif

            <div class="grid lg:grid-cols-12 gap-5 items-start">
                <div class="lg:col-span-5 bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <form method="GET" action="{{ route('clinical.doctor') }}" class="p-3 border-b border-slate-100 flex flex-wrap gap-2">
                        <input type="hidden" name="centre_id" value="{{ $centreQueryParam }}">
                        <input type="hidden" name="tab" value="residents">
                        <input type="search" name="q" value="{{ $search }}" placeholder="Search resident..." class="flex-1 rounded-lg border border-slate-200 px-2.5 py-1.5">
                        <select name="obs" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2 py-1.5 bg-white">
                            <option value="">All Status</option>
                            <option value="detox_supervision" @selected($obsFilter === 'detox_supervision')>Detox</option>
                            <option value="special_observation" @selected($obsFilter === 'special_observation')>Special Obs</option>
                            <option value="high_watch" @selected($obsFilter === 'high_watch')>High Watch</option>
                        </select>
                    </form>
                    <div class="divide-y divide-slate-100 max-h-[520px] overflow-y-auto">
                        @forelse($activeAdmissionsPaginated as $adm)
                            @php $isSel = $selectedAdmission && $selectedAdmission->id === $adm->id; @endphp
                            <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'residents', 'admission_id' => $adm->id]) }}"
                               class="block px-4 py-3 transition {{ $isSel ? 'bg-teal-50/70 border-l-4 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#0F172A]">{{ $adm->client?->displayName() }}</span>
                                    <span class="font-mono text-[10.5px] text-slate-500">{{ $adm->centre?->code }} &middot; {{ $adm->bed?->displayLabel() ?? 'No Bed' }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-mono">{{ $adm->client?->client_code }} &middot; Admitted {{ $adm->admitted_at?->format('d M Y') }}</div>
                            </a>
                        @empty
                            <div class="p-6 text-center text-slate-400">No active residents found.</div>
                        @endforelse
                    </div>
                    @if($activeAdmissionsPaginated->hasPages())
                        <div class="p-3 border-t border-slate-100">{{ $activeAdmissionsPaginated->links() }}</div>
                    @endif
                </div>

                <div class="lg:col-span-7 space-y-4">
                    @if($selectedClient && $selectedAdmission)
                        <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                <div>
                                    <h2 class="text-base font-bold text-[#0F172A]">{{ $selectedClient->displayName() }}</h2>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $selectedAdmission->admission_code }} &middot; {{ $selectedAdmission->centre?->code }} &middot; {{ $selectedAdmission->bed?->displayLabel() ?? 'No Bed' }}</div>
                                </div>
                                <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50">Open Client File</a>
                            </div>

                            <details open class="rounded-lg border border-slate-200 p-3.5">
                                <summary class="cursor-pointer font-bold text-[#0F172A]">+ Record Medical Review</summary>
                                <form method="POST" action="{{ route('clinical.doctor.consultations.store') }}" class="space-y-3 mt-3">
                                    @csrf
                                    <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                    <input type="text" name="chief_complaint" required placeholder="Review reason / complaint *" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <textarea name="clinical_findings" rows="2" placeholder="Clinical findings" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                                        <textarea name="treatment_plan" rows="2" placeholder="Medical plan" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                                    </div>
                                    <div class="grid sm:grid-cols-3 gap-2">
                                        <input type="text" name="diagnosis" placeholder="Diagnosis" class="rounded-lg border border-slate-300 px-3 py-1.5">
                                        <input type="date" name="follow_up_date" class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Review</button>
                                    </div>
                                </form>
                            </details>

                            <div class="space-y-2">
                                <div class="font-bold text-slate-700">Recent Medical Reviews ({{ $episodeConsults->count() }})</div>
                                @forelse($episodeConsults->take(5) as $mc)
                                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                                            <span class="font-bold text-slate-800">{{ $mc->chief_complaint }}</span>
                                            <span class="font-mono">{{ $mc->consulted_at?->format('d M Y H:i') }}</span>
                                        </div>
                                        @if($mc->diagnosis || $mc->treatment_plan)
                                            <div class="text-slate-600 mt-1">{{ $mc->diagnosis }} {{ $mc->treatment_plan ? '— ' . $mc->treatment_plan : '' }}</div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="text-slate-400">No medical reviews recorded for this stay yet.</div>
                                @endforelse
                            </div>

                            @if($breakGlassEnabled)
                                <details class="rounded-lg border border-amber-200 bg-amber-50/40 p-3">
                                    <summary class="cursor-pointer font-semibold text-amber-900">Emergency Break-Glass (Confidential Psychology Notes)</summary>
                                    <form method="POST" action="{{ route('clinical.doctor.break-glass.activate', $selectedClient) }}" class="mt-2.5 flex flex-wrap gap-2">
                                        @csrf
                                        <input type="text" name="reason" required minlength="10" placeholder="Clinical emergency reason..." class="flex-1 rounded-lg border border-amber-300 bg-white px-3 py-1.5">
                                        <input type="number" name="duration_minutes" value="30" min="5" max="60" class="w-20 rounded-lg border border-amber-300 bg-white px-2 py-1.5 font-mono">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#D97706] text-white font-bold cursor-pointer">Activate</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    @else
                        <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-slate-400">
                            Select an active resident to record medical reviews.
                        </div>
                    @endif
                </div>
            </div>
        </div>

    {{-- ================================================================= --}}
    {{-- TAB 3: PRESCRIPTIONS & LABORATORY INVESTIGATIONS                  --}}
    {{-- ================================================================= --}}
    @elseif($activeTab === 'orders')
        <div class="space-y-5 text-xs">
            {{-- Pending Lab Results Review Queue --}}
            @if($pendingLabReviews->isNotEmpty())
                <div class="bg-white border border-amber-200 rounded-xl p-4 space-y-2.5">
                    <div class="font-bold text-[#0F172A]">Pending Lab Results Requiring Doctor Review ({{ $pendingLabReviews->count() }})</div>
                    @foreach($pendingLabReviews as $plab)
                        <form method="POST" action="{{ route('clinical.doctor.labs.review', $plab) }}" class="p-3 rounded-lg bg-slate-50 border border-slate-200 grid sm:grid-cols-5 gap-2 items-center">
                            @csrf
                            <div class="sm:col-span-2">
                                <div class="font-bold text-[#0F172A]">{{ $plab->client?->displayName() }} &middot; {{ strtoupper($plab->test_type) }}</div>
                                <div class="text-slate-500">{{ $plab->result_summary }}</div>
                            </div>
                            <select name="result_status" required class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                <option value="normal">Normal</option>
                                <option value="abnormal">Abnormal</option>
                                <option value="critical">Critical</option>
                            </select>
                            <input type="text" name="review_interpretation" required placeholder="Interpretation *" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Sign Review</button>
                        </form>
                    @endforeach
                </div>
            @endif

            @if($selectedClient && ($selectedAdmission || $selectedIntake))
                <div class="grid lg:grid-cols-2 gap-5">
                    {{-- Prescriptions --}}
                    <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                        <div class="font-bold text-sm text-[#0F172A]">Prescriptions — {{ $selectedClient->displayName() }}</div>
                        <details open class="rounded-lg border border-slate-200 p-3.5">
                            <summary class="cursor-pointer font-semibold text-[#0D9488]">+ New Prescription</summary>
                            <form method="POST" action="{{ route('clinical.doctor.prescriptions.store') }}" class="space-y-2.5 mt-3">
                                @csrf
                                @if($selectedAdmission)
                                    <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                @elseif($selectedIntake)
                                    <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                                @endif
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" name="drug_name" required placeholder="Medication name *" class="rounded-lg border border-slate-300 px-3 py-1.5">
                                    <input type="text" name="strength" placeholder="Strength (e.g. 100mg)" class="rounded-lg border border-slate-300 px-3 py-1.5">
                                    <input type="text" name="dosage" required placeholder="Dose (e.g. 1 tab) *" class="rounded-lg border border-slate-300 px-3 py-1.5">
                                    <input type="text" name="route" value="Oral" required placeholder="Route *" class="rounded-lg border border-slate-300 px-3 py-1.5">
                                    <input type="text" name="frequency_text" placeholder="Frequency (BD / TDS / PRN)" class="rounded-lg border border-slate-300 px-3 py-1.5">
                                    <input type="number" name="duration_days" min="1" placeholder="Duration (days)" class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                    <input type="date" name="start_date" value="{{ today()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                    <input type="date" name="end_date" value="{{ today()->addDays(7)->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                </div>
                                <input type="text" name="instructions" placeholder="Instructions (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                                <button type="submit" class="w-full py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Save Prescription</button>
                            </form>
                        </details>

                        <div class="divide-y divide-slate-100">
                            @forelse($episodePrescriptions as $rx)
                                <div class="py-2.5 flex items-center justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-slate-800">{{ $rx->drug_name }} {{ $rx->strength }} &middot; {{ $rx->dosage }}</div>
                                        <div class="text-slate-500">{{ $rx->frequencySummary() }} &middot; {{ ucfirst($rx->status) }}</div>
                                    </div>
                                    @if($rx->status === 'active')
                                        <form method="POST" action="{{ route('clinical.doctor.prescriptions.discontinue', $rx) }}" class="flex items-center gap-1">
                                            @csrf
                                            <input type="hidden" name="discontinue_reason" value="Discontinued by Doctor">
                                            <button type="submit" class="px-2.5 py-1 rounded border border-red-200 text-[#DC2626] font-semibold cursor-pointer">Stop</button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <div class="py-4 text-slate-400">No prescriptions recorded.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Laboratory & Investigations --}}
                    <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                        <div class="font-bold text-sm text-[#0F172A]">Laboratory &amp; Investigations</div>
                        <details open class="rounded-lg border border-slate-200 p-3.5">
                            <summary class="cursor-pointer font-semibold text-[#0D9488]">+ Order Investigation / Record Result</summary>
                            <form method="POST" action="{{ route('clinical.doctor.labs.store') }}" enctype="multipart/form-data" class="space-y-2.5 mt-3">
                                @csrf
                                @if($selectedAdmission)
                                    <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                @elseif($selectedIntake)
                                    <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                                @endif
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" name="test_type" required placeholder="Investigation / Test *" class="rounded-lg border border-slate-300 px-3 py-1.5">
                                    <input type="date" name="tested_at" value="{{ today()->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                </div>
                                <input type="text" name="clinical_indication" placeholder="Clinical indication" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                                <input type="text" name="result_summary" placeholder="Result summary (leave blank if ordered)" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                                <button type="submit" class="w-full py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Save Investigation</button>
                            </form>
                        </details>
                    </div>
                </div>
            @else
                <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-slate-400">
                    Select an arrival or active resident first to prescribe medications or order labs.
                </div>
            @endif
        </div>

    {{-- ================================================================= --}}
    {{-- TAB 4: REFERRALS & MEDICAL DISCHARGE                              --}}
    {{-- ================================================================= --}}
    @elseif($activeTab === 'referrals')
        <div class="grid lg:grid-cols-2 gap-5 text-xs">
            {{-- External Hospital Referrals --}}
            <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                <div class="font-bold text-sm text-[#0F172A]">External Hospital Referrals</div>
                @if($selectedAdmission || $selectedIntake)
                    <details class="rounded-lg border border-slate-200 p-3.5">
                        <summary class="cursor-pointer font-semibold text-[#0D9488]">+ New Hospital Referral ({{ $selectedClient?->displayName() }})</summary>
                        <form method="POST" action="{{ route('clinical.doctor.referrals.store') }}" class="space-y-2.5 mt-3">
                            @csrf
                            @if($selectedAdmission)
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                            @elseif($selectedIntake)
                                <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                            @endif
                            <input type="text" name="destination_hospital" required placeholder="Destination hospital *" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                            <input type="text" name="referral_reason" required placeholder="Referral reason *" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                            <input type="text" name="clinical_indication" required placeholder="Clinical indication *" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="date" name="referral_date" value="{{ today()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-1.5 font-mono">
                                <input type="text" name="accompanying_staff" placeholder="Accompanying staff" class="rounded-lg border border-slate-300 px-3 py-1.5">
                            </div>
                            <button type="submit" class="w-full py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Create Referral</button>
                        </form>
                    </details>
                @endif

                <div class="divide-y divide-slate-100">
                    @forelse($referrals as $ref)
                        <div class="py-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-[#0F172A]">{{ $ref->client?->displayName() }} &rarr; {{ $ref->destination_hospital }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700">{{ strtoupper(str_replace('_', ' ', $ref->status)) }}</span>
                            </div>
                            @if(! in_array($ref->status, ['closed', 'cancelled'], true))
                                <form method="POST" action="{{ route('clinical.doctor.referrals.status', $ref) }}" class="flex flex-wrap gap-2">
                                    @csrf
                                    <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 bg-white">
                                        @foreach(['approved_arranged','sent_to_hospital','admitted_elsewhere','returned_to_centre','reassessed','closed','cancelled'] as $st)
                                            <option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="return_assessment" placeholder="Return assessment / notes" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1">
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">Update</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="py-6 text-center text-slate-400">No external hospital referrals recorded.</div>
                    @endforelse
                </div>
            </div>

            {{-- Medical Discharge / AMA / Absconded Clinical Closure --}}
            <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                <div class="font-bold text-sm text-[#0F172A]">Medical Discharge &amp; Clinical Closure</div>
                @if($selectedAdmission)
                    <details class="rounded-lg border border-slate-200 p-3.5">
                        <summary class="cursor-pointer font-semibold text-[#DC2626]">+ Record Medical Closure ({{ $selectedClient?->displayName() }})</summary>
                        <form method="POST" action="{{ route('clinical.doctor.medical-closure.store', $selectedAdmission) }}" class="space-y-2.5 mt-3">
                            @csrf
                            <select name="closure_type" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 bg-white font-semibold">
                                <option value="medical_discharge">Planned Medical Discharge</option>
                                <option value="ama">Against Medical Advice (AMA)</option>
                                <option value="absconded">Absconded</option>
                            </select>
                            <input type="text" name="condition_at_closure" required placeholder="Condition at closure *" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                            <textarea name="clinical_assessment" rows="2" required placeholder="Clinical summary &amp; discharge notes *" class="w-full rounded-lg border border-slate-300 px-3 py-1.5"></textarea>
                            <input type="text" name="medication_instructions" placeholder="Medication reconciliation notes" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                            <button type="submit" class="w-full py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Record Clinical Closure</button>
                        </form>
                    </details>
                @endif

                <div class="divide-y divide-slate-100">
                    @forelse($medicalClosures as $mc)
                        <div class="py-2.5">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ $mc->client?->displayName() }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-600">{{ strtoupper(str_replace('_', ' ', $mc->closure_type)) }}</span>
                            </div>
                            <div class="text-slate-500 mt-0.5">{{ $mc->condition_at_closure }} &middot; {{ $mc->closed_at?->format('d M Y') }}</div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-slate-400">No medical closures recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
