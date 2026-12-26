@extends('layouts.app')

@section('title', __('shms.nav_doctor') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $tabs = [
        'arrivals' => ['label' => '1. Arrivals & Section R', 'badge' => $kpis['arrivals_awaiting']],
        'residents' => ['label' => '2. Active Residents & Watchlist', 'badge' => $kpis['active_residents']],
        'orders' => ['label' => '3. Prescriptions & Labs', 'badge' => $pendingLabReviews->count()],
        'referrals' => ['label' => '4. Referrals & Medical Discharge', 'badge' => $referrals->total()],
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

<div class="space-y-4">
    {{-- Top Workspace Header & Centre/Search Controls --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-[#0F172A]">{{ __('shms.nav_doctor') }} — Residential Clinical Workspace</h1>
            <p class="text-xs text-slate-500">Clinical clearance, medical reviews, treatment orders, referrals &amp; medical discharge.</p>
        </div>

        <form method="GET" action="{{ route('clinical.doctor') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                @if($accessibleCentres->count() > 1)
                    <option value="all" @selected($centreId === 0)>All My Centres ({{ $accessibleCentres->pluck('code')->implode(', ') }})</option>
                @endif
                @foreach($accessibleCentres as $c)
                    <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->code }} — {{ $c->name }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $search }}" placeholder="Search resident / intake ref..."
                   class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white w-48">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">Filter</button>
            @if($selectedClient)
                <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 rounded-lg border border-[#0D9488] text-[#0D9488] hover:bg-teal-50 font-semibold">
                    {{ __('shms.client_360') }} &rarr;
                </a>
            @endif
        </form>
    </div>

    @if(($otherCentresPendingArrivalsCount ?? 0) > 0)
        <div class="bg-amber-50 border border-amber-300 rounded-xl px-4 py-3 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
            <div class="font-semibold">
                <span class="inline-block px-1.5 py-0.5 rounded bg-[#D97706] text-white font-mono text-[10px] mr-1.5">ACTION REQUIRED</span>
                {{ $otherCentresPendingArrivalsCount }} new arrival(s) awaiting Doctor review in your other assigned centre(s).
            </div>
            <a href="{{ route('clinical.doctor', ['centre_id' => 'all', 'tab' => 'arrivals']) }}"
               class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold">
                View All My Centres &rarr;
            </a>
        </div>
    @endif

    @php $centreQueryParam = $centreId > 0 ? $centreId : 'all'; @endphp
    {{-- Maximum 4 Operational KPI Cards (Zero Clinical PHI) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals']) }}"
           class="bg-white border border-slate-200 hover:border-[#0D9488] rounded-xl p-3.5 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">New Arrivals Awaiting Review</div>
            <div class="mt-1 text-2xl font-extrabold font-mono {{ $kpis['arrivals_awaiting'] > 0 ? 'text-[#D97706]' : 'text-[#0F172A]' }}">{{ $kpis['arrivals_awaiting'] }}</div>
        </a>
        <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'residents']) }}"
           class="bg-white border border-slate-200 hover:border-[#0D9488] rounded-xl p-3.5 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Active Residents</div>
            <div class="mt-1 text-2xl font-extrabold font-mono text-[#0D9488]">{{ $kpis['active_residents'] }}</div>
        </a>
        <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'orders']) }}"
           class="bg-white border border-slate-200 hover:border-[#0D9488] rounded-xl p-3.5 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pending Clinical Actions</div>
            <div class="mt-1 text-2xl font-extrabold font-mono {{ $kpis['pending_actions'] > 0 ? 'text-[#DC2626]' : 'text-[#0F172A]' }}">{{ $kpis['pending_actions'] }}</div>
        </a>
        <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'residents', 'review_filter' => 'due']) }}"
           class="bg-white border border-slate-200 hover:border-[#0D9488] rounded-xl p-3.5 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Reviews Due / Overdue</div>
            <div class="mt-1 text-2xl font-extrabold font-mono {{ $kpis['reviews_due'] > 0 ? 'text-[#D97706]' : 'text-[#0F172A]' }}">{{ $kpis['reviews_due'] }}</div>
        </a>
    </div>

    {{-- 4 Operational Workspace Tabs --}}
    <div class="bg-white border border-slate-200 rounded-xl p-1.5 flex flex-wrap gap-1.5 text-xs" role="tablist">
        @foreach($tabs as $tabKey => $tabMeta)
            <a href="{{ route('clinical.doctor', array_filter(['centre_id' => $centreQueryParam, 'tab' => $tabKey, 'intake_id' => $selectedIntake?->id, 'admission_id' => $selectedAdmission?->id, 'client_id' => $selectedClient?->id])) }}"
               role="tab" aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}"
               class="px-3.5 py-2 rounded-lg font-semibold inline-flex items-center gap-2 transition {{ $activeTab === $tabKey ? 'bg-[#0F172A] text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                <span>{{ $tabMeta['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded font-mono text-[10.5px] {{ $activeTab === $tabKey ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $tabMeta['badge'] }}</span>
            </a>
        @endforeach
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-3.5 text-xs">
            <div class="font-bold mb-1">Please correct the following:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- TAB 1: ARRIVALS & MEDICAL CLEARANCE (SECTION R) --}}
    @if($activeTab === 'arrivals')
        <div class="grid lg:grid-cols-12 gap-4 items-start">
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-[#0F172A]">New Residential Arrivals</span>
                        <span class="font-mono font-bold text-[#D97706]">{{ $pendingResidentialIntakes->count() }} awaiting</span>
                    </div>
                    <div class="divide-y divide-slate-100 max-h-[420px] overflow-y-auto">
                        @forelse($pendingResidentialIntakes as $rIntake)
                            @php $isSel = $selectedIntake && $selectedIntake->id === $rIntake->id; @endphp
                            <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals', 'intake_id' => $rIntake->id]) }}"
                               class="block px-4 py-3 text-xs transition {{ $isSel ? 'bg-teal-50/70 border-l-4 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#0F172A] truncate">{{ $rIntake->client?->displayName() }}</span>
                                    @if($rIntake->emergency_flag)
                                        <span class="px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold">EMERGENCY</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-[#D97706] text-[10px] font-bold">{{ $rIntake->stageLabel() }}</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">{{ $rIntake->centre?->code }}</span>
                                    <span>{{ $rIntake->intake_ref }}</span>
                                    <span>&bull; {{ $rIntake->arrival_at?->format('d M Y H:i') }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="p-6 text-center text-xs text-slate-500">No residential arrivals currently awaiting Doctor review in this scope.</div>
                        @endforelse
                    </div>
                </div>

                @if(isset($recentlyClearedIntakes) && $recentlyClearedIntakes->isNotEmpty())
                    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700">Recently Cleared — Handover Tracking</span>
                            <span class="font-mono text-[11px] text-[#0D9488] font-bold">{{ $recentlyClearedIntakes->count() }}</span>
                        </div>
                        <div class="divide-y divide-slate-100 max-h-[260px] overflow-y-auto">
                            @foreach($recentlyClearedIntakes as $rc)
                                <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'arrivals', 'intake_id' => $rc->id]) }}"
                                   class="block px-4 py-2.5 text-xs hover:bg-slate-50 {{ $selectedIntake && $selectedIntake->id === $rc->id ? 'bg-teal-50/50 border-l-4 border-[#0D9488]' : '' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-800 truncate">{{ $rc->client?->displayName() }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] text-[10px] font-bold">{{ $rc->nextResponsibleDepartment() }}</span>
                                    </div>
                                    <div class="font-mono text-[10.5px] text-slate-500 mt-0.5">
                                        {{ $rc->centre?->code }} &bull; {{ $rc->intake_ref }} &bull; {{ strtoupper(str_replace('_', ' ', (string) $rc->doctor_clearance_status)) }}
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-8 space-y-4">
                @if($selectedIntake && $selectedClient)
                    @php
                        $isSectionRFinalized = (bool) ($selectedIntake->assessment?->is_finalized);
                        $docDone = $selectedIntake->hasValidDoctorClearance();
                        $finDone = $selectedIntake->hasValidFinancialClearance() || $selectedIntake->hasValidEmergencyBypass();
                        $authDone = $selectedIntake->hasValidAdmissionApproval();
                        $bedDone = $selectedIntake->intake_stage === \App\Models\AdmissionIntake::STAGE_ADMITTED;
                    @endphp
                    <div class="bg-white border border-slate-200 rounded-xl p-4 text-xs space-y-3">
                        {{-- 5-Step Admission Progress Tracker (Reception -> Doctor -> Cashier -> Approval -> Bed) --}}
                        <div class="grid grid-cols-5 gap-1.5 text-[10.5px]">
                            <div class="px-2 py-1.5 rounded-lg border bg-emerald-50 border-emerald-200 text-emerald-900 font-semibold">
                                1. Reception ✓
                            </div>
                            <div class="px-2 py-1.5 rounded-lg border {{ $docDone ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-300 text-amber-950 ring-1 ring-amber-300' }} font-bold">
                                2. Doctor {{ $docDone ? '✓' : '← NOW' }}
                            </div>
                            <div class="px-2 py-1.5 rounded-lg border {{ $finDone ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : ($docDone ? 'bg-teal-50 border-teal-200 text-teal-900' : 'bg-slate-50 border-slate-200 text-slate-500') }} font-semibold">
                                3. Cashier {{ $finDone ? '✓' : '' }}
                            </div>
                            <div class="px-2 py-1.5 rounded-lg border {{ $authDone ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-500' }} font-semibold">
                                4. Approval {{ $authDone ? '✓' : '' }}
                            </div>
                            <div class="px-2 py-1.5 rounded-lg border {{ $bedDone ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-500' }} font-semibold">
                                5. Bed/Room {{ $bedDone ? '✓' : '' }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                            <div>
                                <span class="font-mono font-bold text-[#0D9488]">{{ $selectedIntake->intake_ref }}</span>
                                <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-bold text-[10px]">{{ $selectedIntake->centre?->code }}</span>
                                <h2 class="text-base font-bold text-[#0F172A]">{{ $selectedClient->displayName() }} <span class="font-mono text-xs text-slate-500">({{ $selectedClient->client_code }})</span></h2>
                                <div class="text-[11px] text-slate-500">
                                    {{ $selectedClient->gender }} &bull; {{ $selectedClient->ageYears() !== null ? $selectedClient->ageYears().' yrs' : 'Age N/A' }}
                                    &bull; Centre: {{ $selectedIntake->centre?->name }}
                                    &bull; Arrived: {{ $selectedIntake->arrival_at?->format('d M Y H:i') }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('reception.intakes.show', $selectedIntake) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold">Reception Summary</a>
                                <a href="{{ route('clients.show', $selectedClient) }}" class="px-2.5 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Client File</a>
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3 bg-slate-50 rounded-lg p-3 border border-slate-200/70">
                            <div>
                                <div class="font-semibold text-slate-500">Arrival Mode &amp; Handover</div>
                                <div class="font-bold text-slate-800 mt-0.5">{{ ucfirst(str_replace('_', ' ', (string) $selectedIntake->arrival_mode)) }}</div>
                                @if($selectedIntake->reason_for_rehab)
                                    <div class="text-slate-700 mt-1"><span class="font-semibold">Reason:</span> {{ $selectedIntake->reason_for_rehab }}</div>
                                @endif
                                @if($selectedIntake->administrative_notes)
                                    <div class="text-slate-600 mt-1">{{ $selectedIntake->administrative_notes }}</div>
                                @endif
                            </div>
                            <div>
                                <div class="font-semibold text-slate-500">Available Initial Nursing Vitals</div>
                                @if($episodeVitals->isNotEmpty())
                                    @php $v = $episodeVitals->first(); @endphp
                                    <div class="font-mono font-bold text-slate-800 mt-0.5">
                                        BP {{ $v->bp_systolic ?? '-' }}/{{ $v->bp_diastolic ?? '-' }} &bull; Pulse {{ $v->pulse ?? '-' }} &bull; Temp {{ $v->temp_c ?? '-' }}°C &bull; Wt {{ $v->weight_kg ?? '-' }}kg
                                    </div>
                                    <div class="text-[11px] text-slate-500">Recorded {{ $v->recorded_at?->format('d M Y H:i') }} by {{ $v->nurse?->name ?? 'Nurse' }}</div>
                                @else
                                    <div class="text-slate-500 mt-0.5">No pre-admission nursing vitals recorded yet.</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-teal-200 rounded-xl p-4 text-xs space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                            <h3 class="text-sm font-bold text-[#0F172A]">Day-1 Medical Examination &amp; Section R Clearance</h3>
                            @if($isSectionRFinalized)
                                <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold">FINALIZED &amp; LOCKED</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-[#D97706] font-bold">Sole Doctor Authority</span>
                            @endif
                        </div>

                        @if($isSectionRFinalized)
                            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                                <div><span class="text-slate-500">Decision:</span> <strong class="uppercase">{{ str_replace('_', ' ', (string) $selectedIntake->doctor_clearance_status) }}</strong></div>
                                <div><span class="text-slate-500">Summary:</span> {{ $selectedIntake->doctor_clearance_summary }}</div>
                                <div class="text-[11px] text-slate-500">Finalized at {{ $selectedIntake->doctor_cleared_at?->format('d M Y H:i') }}</div>
                            </div>
                        @else
                            <form method="POST" action="{{ route('clinical.intakes.doctor-clearance', $selectedIntake) }}" class="space-y-3">
                                @csrf
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Presenting Complaints</label>
                                        <textarea name="chief_complaint" rows="2" placeholder="Presenting complaints &amp; acute symptoms..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('chief_complaint', $episodeAssessment?->presenting_problem) }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Clinical Examination Findings</label>
                                        <textarea name="clinical_findings" rows="2" placeholder="Physical &amp; mental examination findings..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('clinical_findings') }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Diagnosis / Clinical Impression</label>
                                        <input type="text" name="diagnosis" value="{{ old('diagnosis', $episodeAssessment?->clinical_impression) }}" placeholder="Working diagnosis..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Withdrawal Risk Level</label>
                                        <select name="withdrawal_risk_level" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                            <option value="">Select risk...</option>
                                            @foreach(['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High', 'severe' => 'Severe'] as $rk => $rl)
                                                <option value="{{ $rk }}" @selected(old('withdrawal_risk_level', $episodeAssessment?->withdrawal_risk_level) === $rk)>{{ $rl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Medical Recommendations / Plan</label>
                                        <input type="text" name="treatment_plan" value="{{ old('treatment_plan') }}" placeholder="Stabilization / detox / monitoring plan..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Follow-Up Review Date</label>
                                        <input type="date" name="follow_up_date" value="{{ old('follow_up_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                    </div>
                                </div>

                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2.5">
                                    <div class="grid sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block font-bold text-[#0F172A] mb-1">Section R Clinical Decision *</label>
                                            <select name="clearance_status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                                                <option value="cleared">Cleared (Fit for Residential Admission)</option>
                                                <option value="special_observation">Special Observation {{ $specialObsAllowsBed ? '(Admittable High-Watch)' : '(Clinical Hold — DEC-02 Gate)' }}</option>
                                                <option value="not_cleared">Not Cleared (Do Not Admit)</option>
                                                <option value="detox_supervision">Detox Supervision</option>
                                                <option value="hospital_referral">Hospital Referral</option>
                                                <option value="further_assessment">Further Assessment Required</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-bold text-[#0F172A] mb-1">Clearance Summary &amp; Clinical Rationale *</label>
                                            <input type="text" name="clearance_summary" required value="{{ old('clearance_summary', $episodeAssessment?->medical_officer_comments) }}" placeholder="Document clinical decision rationale..." class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                        </div>
                                    </div>
                                    @if(! $specialObsAllowsBed)
                                        <div class="text-[11px] text-[#D97706]">
                                            Policy Note (DEC-02): Special Observation currently holds admission prior to bed allocation pending Clinical Owner policy confirmation.
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <button type="submit" name="submit_mode" value="draft" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold cursor-pointer">
                                        Save Draft
                                    </button>
                                    <button type="submit" name="submit_mode" value="finalize" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                        Finalize Section R Clearance
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @elseif(isset($selectedOpdVisit) && $selectedOpdVisit && $selectedOpdVisit->client)
                    @php $opdClient = $selectedOpdVisit->client; @endphp
                    <div class="bg-white border border-slate-200 rounded-xl p-4 text-xs space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                            <div>
                                <span class="font-mono font-bold text-[#0D9488]">{{ $selectedOpdVisit->visit_no }}</span>
                                <h2 class="text-base font-bold text-[#0F172A]">{{ $opdClient->displayName() }} <span class="font-mono text-xs text-slate-500">({{ $opdClient->client_code }})</span></h2>
                                <div class="text-[11px] text-slate-500">
                                    {{ $opdClient->gender }}
                                    @if($opdClient->tribe) &bull; {{ $opdClient->tribe }} @endif
                                    &bull; Legacy OPD Consultation
                                </div>
                            </div>
                            <a href="{{ route('clients.show', $opdClient) }}" class="px-2.5 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Client File</a>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3 bg-slate-50 rounded-lg p-3 border border-slate-200/70">
                            <div>
                                <div class="font-semibold text-slate-500">Presenting Complaint / Reason</div>
                                <div class="text-slate-800 mt-0.5">{{ $selectedOpdVisit->chief_complaint ?: $selectedOpdVisit->doctor_push_reason ?: '—' }}</div>
                            </div>
                            <div>
                                <div class="font-semibold text-slate-500">Substance Profile</div>
                                <div class="font-semibold text-slate-800 mt-0.5">{{ $opdClient->substancesSummary() ?: '—' }}</div>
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
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Chief Complaint *</label>
                                    <input type="text" name="chief_complaint" required value="{{ old('chief_complaint', $selectedOpdVisit->chief_complaint) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Diagnosis</label>
                                    <input type="text" name="diagnosis" value="{{ old('diagnosis') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Clinical Findings</label>
                                    <textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Treatment Plan</label>
                                    <textarea name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                                </div>
                            </div>
                            <div class="flex justify-end gap-2">
                                <input type="text" name="doctor_clearance_notes" required placeholder="Doctor clearance notes..." class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                <select name="outcome" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-semibold">
                                    <option value="ready_to_admit">Ready to Admit</option>
                                    <option value="outpatient_done">Outpatient Done</option>
                                </select>
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Submit Legacy Review</button>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-xs text-slate-500">
                        Select a residential arrival from the queue to conduct Day-1 medical assessment and Section R clearance.
                    </div>
                @endif
            </div>
        </div>

    {{-- TAB 2: ACTIVE RESIDENTS & MEDICAL WATCHLIST --}}
    @elseif($activeTab === 'residents')
        <div class="space-y-4">
            <form method="GET" action="{{ route('clinical.doctor') }}" class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center gap-2 text-xs">
                <input type="hidden" name="centre_id" value="{{ $centreQueryParam }}">
                <input type="hidden" name="tab" value="residents">
                <input type="search" name="q" value="{{ $search }}" placeholder="Resident name, code, or admission..." class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white w-56">
                <select name="obs" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    <option value="">All Observation Statuses</option>
                    @foreach(['routine' => 'Routine', 'detox_supervision' => 'Detox Supervision', 'special_observation' => 'Special Observation', 'high_watch' => 'High Watch'] as $ok => $ol)
                        <option value="{{ $ok }}" @selected($obsFilter === $ok)>{{ $ol }}</option>
                    @endforeach
                </select>
                <select name="review_filter" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                    <option value="">All Review Schedules</option>
                    <option value="due" @selected($reviewFilter === 'due')>Review Due (Next 3 Days)</option>
                    <option value="overdue" @selected($reviewFilter === 'overdue')>Review Overdue</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">Apply</button>
                <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'residents']) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-600 font-semibold">Reset</a>
            </form>

            @if($flaggedVitals->isNotEmpty())
                <div class="bg-white border border-red-200 rounded-xl p-4 text-xs space-y-2.5">
                    <h2 class="text-sm font-bold text-[#DC2626]">Abnormal Nursing Observations Requiring Doctor Review ({{ $flaggedVitals->count() }})</h2>
                    <div class="divide-y divide-slate-100">
                        @foreach($flaggedVitals as $fv)
                            <form method="POST" action="{{ route('clinical.doctor.vitals.acknowledge', $fv) }}" class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                @csrf
                                <div>
                                    <span class="font-bold text-[#0F172A]">{{ $fv->client?->displayName() }}</span>
                                    <span class="font-mono text-slate-600 ml-2">BP {{ $fv->bp_systolic ?? '-' }}/{{ $fv->bp_diastolic ?? '-' }} &bull; P {{ $fv->pulse ?? '-' }} &bull; T {{ $fv->temp_c ?? '-' }}°C</span>
                                    @if($fv->nursing_note)<div class="text-[11px] text-slate-500">{{ $fv->nursing_note }}</div>@endif
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="text" name="doctor_review_note" required placeholder="Clinical action / acknowledgement..." class="rounded-lg border border-slate-300 px-2.5 py-1.5 w-64">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Acknowledge</button>
                                </div>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid lg:grid-cols-12 gap-4 items-start">
                <div class="lg:col-span-5 bg-white border border-slate-200 rounded-xl overflow-hidden text-xs">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 font-bold text-[#0F172A]">Active Residents ({{ $activeAdmissionsPaginated->total() }})</div>
                    <div class="divide-y divide-slate-100">
                        @forelse($activeAdmissionsPaginated as $adm)
                            @php
                                $isSelectedAdm = $selectedAdmission && $selectedAdmission->id === $adm->id;
                                $obs = $adm->client?->latestAssessment?->observation_status ?? 'routine';
                            @endphp
                            <a href="{{ route('clinical.doctor', ['centre_id' => $centreQueryParam, 'tab' => 'residents', 'admission_id' => $adm->id]) }}"
                               class="block px-4 py-3 transition {{ $isSelectedAdm ? 'bg-teal-50/70 border-l-4 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#0F172A]">{{ $adm->client?->displayName() }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $obs === 'routine' ? 'bg-slate-100 text-slate-600' : 'bg-amber-50 text-[#D97706] border border-amber-200' }}">{{ strtoupper(str_replace('_', ' ', $obs)) }}</span>
                                </div>
                                <div class="font-mono text-[11px] text-slate-500 mt-0.5">
                                    {{ $adm->admission_code }} &bull; Bed {{ $adm->bed?->displayLabel() ?? '—' }} &bull; Admitted {{ $adm->admitted_at?->format('d M Y') }}
                                </div>
                            </a>
                        @empty
                            <div class="p-6 text-center text-slate-500">No active residents match the selected filters.</div>
                        @endforelse
                    </div>
                    <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/50">
                        {{ $activeAdmissionsPaginated->links() }}
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-4 text-xs">
                    @if($selectedClient && $selectedAdmission)
                        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                                <div>
                                    <h2 class="text-base font-bold text-[#0F172A]">{{ $selectedClient->displayName() }}</h2>
                                    <div class="font-mono text-[11px] text-slate-500">
                                        Episode: {{ $selectedAdmission->admission_code }} ({{ strtoupper($selectedAdmission->admission_status) }}) &bull; Bed {{ $selectedAdmission->bed?->displayLabel() ?? '—' }}
                                    </div>
                                </div>
                                @if($selectedClient->admissions->count() > 1)
                                    <form method="GET" action="{{ route('clinical.doctor') }}" class="flex items-center gap-1.5">
                                        <input type="hidden" name="centre_id" value="{{ $centreQueryParam }}">
                                        <input type="hidden" name="tab" value="residents">
                                        <select name="admission_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2 py-1 bg-white font-mono text-[11px]">
                                            @foreach($selectedClient->admissions as $ep)
                                                <option value="{{ $ep->id }}" @selected($ep->id === $selectedAdmission->id)>{{ $ep->admission_code }} ({{ $ep->admitted_at?->format('d M Y') }})</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('clinical.doctor.consultations.store') }}" class="space-y-3">
                                @csrf
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                                <div class="grid sm:grid-cols-3 gap-2.5">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Review Date</label>
                                        <input type="date" name="review_date" value="{{ old('review_date', today()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Review Type</label>
                                        <select name="review_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            <option value="routine_review">Routine Medical Review</option>
                                            <option value="urgent_review">Urgent Review</option>
                                            <option value="return_assessment">Hospital Return Reassessment</option>
                                            <option value="discharge_review">Pre-Discharge Review</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Observation Status</label>
                                        <select name="observation_status" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                            <option value="">Keep Current</option>
                                            <option value="routine">Routine</option>
                                            <option value="detox_supervision">Detox Supervision</option>
                                            <option value="special_observation">Special Observation</option>
                                            <option value="high_watch">High Watch</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="grid sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Presenting Complaint / Review Focus *</label>
                                        <textarea name="chief_complaint" rows="2" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">{{ old('chief_complaint') }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Clinical Findings</label>
                                        <textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">{{ old('clinical_findings') }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Assessment / Diagnosis</label>
                                        <input type="text" name="diagnosis" value="{{ old('diagnosis') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Next Follow-Up Date</label>
                                        <input type="date" name="follow_up_date" value="{{ old('follow_up_date') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Medical Plan</label>
                                    <textarea name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">{{ old('treatment_plan') }}</textarea>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <button type="submit" name="review_status" value="draft" class="px-3.5 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold cursor-pointer">Save Draft</button>
                                    <button type="submit" name="review_status" value="finalized" class="px-4 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Record Medical Review</button>
                                </div>
                            </form>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-2">
                            <h3 class="font-bold text-[#0F172A]">Episode Medical Reviews ({{ $episodeConsults->count() }})</h3>
                            @forelse($episodeConsults->take(10) as $mc)
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                                    <div class="flex flex-wrap justify-between gap-2">
                                        <span class="font-bold text-[#0F172A]">{{ $mc->diagnosis ?: ucfirst(str_replace('_', ' ', (string) $mc->review_type)) }}</span>
                                        <span class="font-mono text-[11px] text-slate-500">{{ $mc->consulted_at?->format('d M Y H:i') }} &bull; Dr. {{ $mc->doctor?->name }}</span>
                                    </div>
                                    <div class="text-slate-700">{{ $mc->chief_complaint }}</div>
                                    @if($mc->treatment_plan)<div class="text-slate-600"><strong>Plan:</strong> {{ $mc->treatment_plan }}</div>@endif
                                    @if($mc->follow_up_date)<div class="text-[11px] font-mono text-[#0D9488]">Follow-up: {{ $mc->follow_up_date->format('d M Y') }}</div>@endif
                                </div>
                            @empty
                                <div class="text-slate-500">No medical reviews recorded for this episode yet.</div>
                            @endforelse
                        </div>

                        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <h3 class="font-bold text-[#0F172A]">Emergency Break-Glass (Confidential Psychology Notes)</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $breakGlassEnabled ? 'bg-amber-50 text-[#D97706] border border-amber-200' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $breakGlassEnabled ? 'GOVERNED ACTIVE' : 'POLICY DISABLED' }}
                                </span>
                            </div>
                            @if(! $breakGlassEnabled)
                                <p class="text-[11px] text-slate-500">Break-Glass emergency activation is currently disabled pending formal institutional policy activation. Confidential psychotherapy notes remain restricted to Psychology.</p>
                            @else
                                @if($activeBreakGlassGrants->isNotEmpty())
                                    @foreach($activeBreakGlassGrants as $grant)
                                        <form method="POST" action="{{ route('clinical.doctor.break-glass.revoke', $grant) }}" class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-2">
                                            @csrf
                                            <div>
                                                <div class="font-bold text-amber-900">Active Grant — Expires {{ $grant->expires_at->format('H:i') }}</div>
                                                <div class="text-[11px] text-amber-800">{{ $grant->reason }}</div>
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <input type="text" name="revocation_reason" required placeholder="Revocation reason..." class="rounded border border-amber-300 px-2 py-1 bg-white">
                                                <button type="submit" class="px-2.5 py-1 rounded bg-[#DC2626] text-white font-bold cursor-pointer">Revoke</button>
                                            </div>
                                        </form>
                                    @endforeach
                                @else
                                    <form method="POST" action="{{ route('clinical.doctor.break-glass.activate', $selectedClient) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="text" name="reason" required minlength="10" placeholder="Mandatory emergency clinical justification..." class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-2.5 py-1.5">
                                        <select name="duration_minutes" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                            <option value="15">15 min</option>
                                            <option value="30" selected>30 min</option>
                                            <option value="60">60 min</option>
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#D97706] text-white font-bold cursor-pointer">Activate Break-Glass</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @else
                        <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-slate-500">Select an active resident to view their clinical episode and record medical reviews.</div>
                    @endif
                </div>
            </div>
        </div>

    {{-- TAB 3: PRESCRIPTIONS, LABORATORY & INVESTIGATIONS --}}
    @elseif($activeTab === 'orders')
        <div class="grid lg:grid-cols-12 gap-4 items-start text-xs">
            <div class="lg:col-span-6 space-y-4">
                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                    <h2 class="text-sm font-bold text-[#0F172A]">New Prescription (Flexible Schedule &amp; MAR Link)</h2>
                    @if($selectedAdmission || $selectedIntake)
                        <form method="POST" action="{{ route('clinical.doctor.prescriptions.store') }}" class="space-y-3">
                            @csrf
                            @if($selectedAdmission)
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                            @elseif($selectedIntake)
                                <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                            @endif
                            <div class="text-[11px] text-slate-500">
                                Resident: <strong class="text-[#0F172A]">{{ $selectedClient?->displayName() }}</strong>
                                ({{ $selectedAdmission?->admission_code ?? $selectedIntake?->intake_ref }})
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Medication *</label>
                                    <input type="text" name="drug_name" required value="{{ old('drug_name') }}" placeholder="e.g. Thiamine, Diazepam" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Strength</label>
                                    <input type="text" name="strength" value="{{ old('strength') }}" placeholder="e.g. 100mg, 5mg/ml" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Dose *</label>
                                    <input type="text" name="dosage" required value="{{ old('dosage') }}" placeholder="e.g. 1 tablet, 10mg" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Route *</label>
                                    <select name="route" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                        @foreach(['Oral', 'IM', 'IV', 'Sublingual', 'Topical', 'Inhalation'] as $rt)
                                            <option value="{{ $rt }}" @selected(old('route', 'Oral') === $rt)>{{ $rt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Flexible Frequency *</label>
                                    <input type="text" name="frequency_text" value="{{ old('frequency_text') }}" placeholder="e.g. OD, BD, TDS, PRN, STAT, Every 6h" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Duration (Days)</label>
                                    <input type="number" name="duration_days" min="1" max="365" value="{{ old('duration_days') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Start Date *</label>
                                    <input type="date" name="start_date" required value="{{ old('start_date', today()->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">End Date *</label>
                                    <input type="date" name="end_date" required value="{{ old('end_date', today()->addDays(7)->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <span class="font-semibold text-slate-600">Optional MAR Slots:</span>
                                @foreach(['freq_morning' => 'Morning', 'freq_noon' => 'Noon', 'freq_evening' => 'Evening', 'freq_night' => 'Night'] as $fk => $fl)
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="{{ $fk }}" value="1" @checked(old($fk)) class="rounded border-slate-300 text-[#0D9488]">
                                        <span>{{ $fl }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Pharmacy Stock Item (Optional)</label>
                                    <select name="inventory_item_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                        <option value="">No direct stock link</option>
                                        @foreach($pharmacyItems as $pi)
                                            <option value="{{ $pi->id }}">{{ $pi->item_name }} ({{ $pi->current_stock }} {{ $pi->unit }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Instructions</label>
                                    <input type="text" name="instructions" value="{{ old('instructions') }}" placeholder="Take after meals..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                            </div>
                            <label class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 cursor-pointer">
                                <input type="checkbox" name="interaction_acknowledge" value="1" class="rounded border-slate-300 text-[#D97706]">
                                <span>Acknowledge allergy/interaction warnings if clinically justified</span>
                            </label>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Issue Prescription</button>
                            </div>
                        </form>
                    @else
                        <div class="text-slate-500">Select a resident or arrival episode first to issue prescriptions.</div>
                    @endif
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-2">
                    <h3 class="font-bold text-[#0F172A]">Episode Prescriptions ({{ $episodePrescriptions->count() }})</h3>
                    @forelse($episodePrescriptions as $rx)
                        <div class="p-3 rounded-lg border {{ $rx->status === 'active' ? 'border-teal-200 bg-teal-50/30' : 'border-slate-200 bg-slate-50' }} space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="font-bold text-[#0F172A]">
                                    {{ $rx->drug_name }} {{ $rx->strength ? '('.$rx->strength.')' : '' }} — {{ $rx->dosage }} ({{ $rx->route }})
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $rx->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $rx->status }}</span>
                            </div>
                            <div class="text-[11px] text-slate-600">
                                Frequency: <strong>{{ $rx->frequencySummary() }}</strong> &bull; {{ $rx->start_date?->format('d M') }} – {{ $rx->end_date?->format('d M Y') }} &bull; Dr. {{ $rx->doctor?->name }}
                            </div>
                            @if($rx->status === 'active')
                                <form method="POST" action="{{ route('clinical.doctor.prescriptions.discontinue', $rx) }}" class="flex items-center gap-2 pt-1">
                                    @csrf
                                    <input type="text" name="discontinue_reason" required placeholder="Reason to discontinue..." class="flex-1 rounded border border-slate-300 px-2 py-1 bg-white">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-[#DC2626] text-white font-bold cursor-pointer">Discontinue</button>
                                </form>
                            @elseif($rx->discontinue_reason)
                                <div class="text-[11px] text-slate-500">Stopped: {{ $rx->discontinue_reason }}</div>
                            @endif
                        </div>
                    @empty
                        <div class="text-slate-500">No prescriptions recorded for this episode.</div>
                    @endforelse
                </div>
            </div>

            <div class="lg:col-span-6 space-y-4">
                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                    <h2 class="text-sm font-bold text-[#0F172A]">Order Investigation / Upload Result</h2>
                    @if($selectedAdmission || $selectedIntake)
                        <form method="POST" action="{{ route('clinical.doctor.labs.store') }}" enctype="multipart/form-data" class="space-y-2.5">
                            @csrf
                            @if($selectedAdmission)
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                            @elseif($selectedIntake)
                                <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                            @endif
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Investigation / Test Type *</label>
                                    <input type="text" name="test_type" required list="labTestList" placeholder="e.g. LFT, CBC, Malaria, HIV..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                    <datalist id="labTestList">
                                        @foreach($labTests as $lt)<option value="{{ $lt->code }}">{{ $lt->label_en }}</option>@endforeach
                                    </datalist>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Collection Status</label>
                                    <select name="collection_status" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                        <option value="ordered">Ordered (Pending Collection)</option>
                                        <option value="collected">Sample Collected</option>
                                        <option value="result_received">Result Received (Needs Doctor Review)</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold text-slate-700 mb-1">Clinical Indication</label>
                                    <input type="text" name="clinical_indication" placeholder="Clinical reason for investigation..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Facility / Lab Name</label>
                                    <input type="text" name="facility_name" placeholder="Partner Hospital / Lab" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Test Date</label>
                                    <input type="date" name="tested_at" value="{{ today()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold text-slate-700 mb-1">Result Summary (Optional if ordering)</label>
                                    <input type="text" name="result_summary" placeholder="Leave blank if pending..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold text-slate-700 mb-1">Result Attachment (PDF / Image)</label>
                                    <input type="file" name="attachment" accept=".pdf,image/*" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-slate-50">
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Save Investigation</button>
                            </div>
                        </form>
                    @else
                        <div class="text-slate-500">Select a resident or arrival episode first.</div>
                    @endif
                </div>

                <div class="bg-white border border-amber-200 rounded-xl p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#0F172A]">Pending Laboratory Results Review Queue ({{ $pendingLabReviews->count() }})</h3>
                        <span class="text-[11px] font-semibold text-[#D97706]">Explicit Doctor Sign-Off Required</span>
                    </div>
                    @forelse($pendingLabReviews as $plab)
                        <form method="POST" action="{{ route('clinical.doctor.labs.review', $plab) }}" class="p-3 rounded-lg bg-amber-50/40 border border-amber-200 space-y-2">
                            @csrf
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold text-[#0F172A]">{{ $plab->client?->displayName() }}</span>
                                    <span class="font-mono text-[#0D9488] font-bold ml-1">{{ strtoupper($plab->test_type) }}</span>
                                    <span class="text-[11px] text-slate-500 ml-1">{{ $plab->tested_at?->format('d M Y') }}</span>
                                </div>
                                @if($plab->attachment_path)
                                    <a href="{{ route('files.lab', $plab) }}" target="_blank" class="px-2 py-0.5 rounded border border-slate-300 bg-white text-[11px] font-semibold text-[#0F172A]">View File</a>
                                @endif
                            </div>
                            @if($plab->clinical_indication)<div class="text-[11px] text-slate-600">Indication: {{ $plab->clinical_indication }}</div>@endif
                            <div class="grid sm:grid-cols-2 gap-2">
                                <select name="result_status" required class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white font-semibold">
                                    <option value="normal">Normal</option>
                                    <option value="abnormal">Abnormal</option>
                                    <option value="critical">Critical</option>
                                </select>
                                <input type="text" name="result_summary" value="{{ $plab->result_summary }}" placeholder="Result value/summary..." class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                <input type="text" name="review_interpretation" required placeholder="Doctor clinical interpretation *" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                <input type="text" name="follow_up_action" placeholder="Follow-up action..." class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Mark Clinically Reviewed</button>
                            </div>
                        </form>
                    @empty
                        <div class="text-slate-500">All laboratory results in this centre have been clinically reviewed.</div>
                    @endforelse
                </div>
            </div>
        </div>

    {{-- TAB 4: REFERRALS, REVIEWS & MEDICAL DISCHARGE / AMA CLOSURE --}}
    @elseif($activeTab === 'referrals')
        <div class="grid lg:grid-cols-12 gap-4 items-start text-xs">
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                    <h2 class="text-sm font-bold text-[#0F172A]">New External Hospital Referral</h2>
                    @if($selectedAdmission || $selectedIntake)
                        <form method="POST" action="{{ route('clinical.doctor.referrals.store') }}" class="space-y-2.5">
                            @csrf
                            @if($selectedAdmission)
                                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                            @elseif($selectedIntake)
                                <input type="hidden" name="admission_intake_id" value="{{ $selectedIntake->id }}">
                            @endif
                            <div class="grid sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Destination Hospital *</label>
                                    <input type="text" name="destination_hospital" required placeholder="e.g. Muhimbili National Hospital" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Referral Date *</label>
                                    <input type="date" name="referral_date" required value="{{ today()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Referral Reason *</label>
                                    <input type="text" name="referral_reason" required placeholder="Acute medical complication..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Accompanying Staff</label>
                                    <input type="text" name="accompanying_staff" placeholder="Nurse / Supervisor name" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold text-slate-700 mb-1">Clinical Indication *</label>
                                    <textarea name="clinical_indication" rows="2" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5"></textarea>
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Create Referral</button>
                            </div>
                        </form>
                    @else
                        <div class="text-slate-500">Select a resident or arrival episode to create an external hospital referral.</div>
                    @endif
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                    <h3 class="text-sm font-bold text-[#0F172A]">External Hospital Referrals ({{ $referrals->total() }})</h3>
                    @forelse($referrals as $ref)
                        <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/50 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-mono font-bold text-[#0D9488]">{{ $ref->referral_no }}</span>
                                    <strong class="text-[#0F172A] ml-1">{{ $ref->client?->displayName() }}</strong>
                                    <span class="text-slate-500 ml-1">&rarr; {{ $ref->destination_hospital }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded font-bold uppercase text-[10px] {{ in_array($ref->status, ['closed', 'cancelled'], true) ? 'bg-slate-200 text-slate-700' : 'bg-amber-50 text-[#D97706] border border-amber-200' }}">
                                    {{ str_replace('_', ' ', $ref->status) }}
                                </span>
                            </div>
                            <div class="text-slate-600">{{ $ref->referral_reason }} &bull; {{ $ref->referral_date?->format('d M Y') }}</div>
                            @if($ref->return_assessment)
                                <div class="text-[11px] text-emerald-800 bg-emerald-50 border border-emerald-200 rounded p-2">
                                    <strong>Return Assessment:</strong> {{ $ref->return_assessment }}
                                </div>
                            @endif
                            @if(! in_array($ref->status, ['closed', 'cancelled'], true))
                                <form method="POST" action="{{ route('clinical.doctor.referrals.status', $ref) }}" class="grid sm:grid-cols-3 gap-2 pt-1">
                                    @csrf
                                    <select name="status" required class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white font-semibold">
                                        @foreach(['approved_arranged' => 'Approved / Arranged', 'sent_to_hospital' => 'Sent to Hospital', 'admitted_elsewhere' => 'Admitted Elsewhere', 'returned_to_centre' => 'Returned to Centre', 'reassessed' => 'Reassessed on Return', 'cancelled' => 'Cancelled', 'closed' => 'Closed'] as $sk => $sl)
                                            <option value="{{ $sk }}" @selected($ref->status === $sk)>{{ $sl }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="return_assessment" placeholder="Return assessment (required before close)..." class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                    <div class="flex gap-1.5">
                                        <input type="text" name="cancellation_reason" placeholder="Cancel reason..." class="w-full rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer shrink-0">Update</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="text-slate-500">No external hospital referrals recorded for this centre.</div>
                    @endforelse
                    <div class="pt-2">{{ $referrals->links() }}</div>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                    <h2 class="text-sm font-bold text-[#0F172A]">Medical Discharge &amp; AMA / Absconded Clinical Closure</h2>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
                        Records clinical closure and automatically reconciles active prescriptions &amp; MAR. Administrative/financial discharge and bed release remain separate governed workflows (DEC-03).
                    </div>
                    @if($selectedAdmission)
                        <form method="POST" action="{{ route('clinical.doctor.medical-closure.store', $selectedAdmission) }}" class="space-y-2.5">
                            @csrf
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Closure Type *</label>
                                <select name="closure_type" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-semibold">
                                    <option value="medical_discharge">Planned Medical Discharge Clearance</option>
                                    <option value="ama">Against Medical Advice (AMA)</option>
                                    <option value="absconded">Absconded Resident — Clinical Closure</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Medical Condition at Closure *</label>
                                <input type="text" name="condition_at_closure" required placeholder="Stable / medically cleared / departed AMA..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Clinical Assessment *</label>
                                <textarea name="clinical_assessment" rows="2" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5"></textarea>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Medication Instructions &amp; MAR Closure Notes</label>
                                <textarea name="medication_instructions" rows="2" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5"></textarea>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Follow-Up / Referral Recommendations</label>
                                <input type="text" name="follow_up_recommendations" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Incident Reference (if AMA/Absconded)</label>
                                    <input type="text" name="incident_reference" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Financial Handover Status</label>
                                    <select name="financial_handover_status" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                                        <option value="pending_cashier">Pending Cashier Review</option>
                                        <option value="notified">Cashier Notified</option>
                                        <option value="cleared">Financially Cleared</option>
                                        <option value="unsettled_departed">Unsettled — Adult Departed</option>
                                    </select>
                                </div>
                            </div>
                            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="guardian_notified" value="1" class="rounded border-slate-300 text-[#0D9488]">
                                <span>Guardian notification recorded (per applicable consent/policy)</span>
                            </label>
                            <input type="text" name="guardian_notification_notes" placeholder="Guardian notification notes (optional)..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Record Medical Closure</button>
                            </div>
                        </form>
                    @else
                        <div class="text-slate-500">Select an active resident episode to record medical closure.</div>
                    @endif
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-2">
                    <h3 class="font-bold text-[#0F172A]">Recent Medical Closures ({{ $medicalClosures->count() }})</h3>
                    @forelse($medicalClosures as $mc)
                        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-0.5">
                            <div class="flex justify-between gap-2">
                                <strong class="text-[#0F172A]">{{ $mc->client?->displayName() }}</strong>
                                <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 font-bold uppercase text-[10px]">{{ str_replace('_', ' ', $mc->closure_type) }}</span>
                            </div>
                            <div class="text-[11px] text-slate-600">{{ $mc->condition_at_closure }} &bull; MAR closed {{ $mc->mar_closed_at?->format('d M Y H:i') }}</div>
                        </div>
                    @empty
                        <div class="text-slate-500">No medical closures recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
