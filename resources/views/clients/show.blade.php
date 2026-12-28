@extends('layouts.app')

@section('title', $client->displayName() . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $locale = app()->getLocale();
    $user = auth()->user();
    $canClinical = $canViewClinicalChart ?? false;
    $canOps = ($canViewHouseOps ?? false) || $canClinical;
    $canItp = $canViewProgramItp ?? $canClinical;
    $canDoctorTab = $canViewDoctorLabTab ?? $canClinical;
    $canConfidentialPsych = $canViewConfidentialPsych ?? false;
    $canDoctorWorkspace = $canAccessDoctorWorkspace ?? false;
    $canNurseWorkspace = $canAccessNurseWorkspace ?? false;
    $canPsychWorkspace = $canAccessPsychOrCounselling ?? false;
    $canWriteOps = $canWriteDailyOps ?? false;
    $canOverrideOps = $canOverrideDailyLock ?? false;
    $canBilling = $canViewBillingTab ?? false;
    $canManageAdm = $canManageAdmissions ?? false;
    $canApproveAdm = $canApproveAdmissions ?? false;
    $canParentReport = $canDispatchParentReports ?? false;
    $assessment = $canClinical ? $client->latestAssessment : null;
    $itp = $canItp ? $client->latestTreatmentPlan : null;
    $isActiveStay = $activeAdmission && $activeAdmission->admission_status === 'active';
    $inProbation = $isActiveStay && $activeAdmission->isInProbation();
    $aaCount = $isActiveStay ? $activeAdmission->aaNaAttendedCount() : 0;

    $tabs = [
        'timeline' => __('shms.tab_overview'),
        'assessment' => __('shms.tab_assessment'),
        'itp' => __('shms.tab_itp'),
        'doctor' => __('shms.tab_medical_labs'),
        'vitals' => __('shms.tab_vitals_mar'),
        'psychology' => __('shms.tab_therapy'),
        'sessions' => __('shms.tab_aana_roll'),
        'behavior' => __('shms.tab_behavior'),
        'billing' => __('shms.tab_billing'),
        'belongings' => __('shms.tab_contract_stays'),
    ];
    $statusLabels = [
        'active' => __('shms.status_active'),
        'admitted' => __('shms.status_admitted'),
        'prospect' => __('shms.status_prospect'),
        'opd_intake' => __('shms.status_opd_intake'),
        'aftercare' => __('shms.status_aftercare'),
        'discharged' => __('shms.status_discharged'),
    ];
    $statusLabel = $statusLabels[$client->status] ?? ucfirst(str_replace('_', ' ', (string) $client->status));
    $isPureClinicalRole = $canClinical && ! $canWriteOps && ! $canManageAdm && ! $canApproveAdm;
    $isPurePsychRole = $canPsychWorkspace && ! $canDoctorWorkspace && ! $canNurseWorkspace && ! $canManageAdm && ! $canApproveAdm && ! $canOverrideOps;
    $hasAnyAdmission = $isActiveStay || $client->admissions->isNotEmpty();
    $visibleTabs = [];
    foreach ($tabs as $key => $label) {
        if (! $canClinical && in_array($key, ['assessment', 'vitals', 'doctor', 'psychology'], true)) {
            continue;
        }
        if ($key === 'itp' && ! $canItp) {
            continue;
        }
        if (! $canOps && in_array($key, ['sessions', 'behavior'], true)) {
            continue;
        }
        if ($key === 'billing' && ! $canBilling) {
            continue;
        }
        // Unadmitted Prospect clients do not have residential stay records yet
        if (! $hasAnyAdmission && in_array($key, ['itp', 'psychology', 'sessions', 'behavior', 'belongings'], true)) {
            continue;
        }
        if (! $hasAnyAdmission && $key === 'vitals' && $client->nursingVitals->isEmpty()) {
            continue;
        }
        // Pure clinical staff (e.g. Doctor / Nurse) see clinical chart tabs only — hide House Operations & Admin contract tabs
        if ($isPureClinicalRole && in_array($key, ['sessions', 'behavior', 'belongings'], true)) {
            continue;
        }
        // Pure Psychologist / Counsellor hide Behavior & Contract/Stays admin tabs (keep AA/NA Sessions + clinical tabs)
        if ($isPurePsychRole && in_array($key, ['behavior', 'belongings'], true)) {
            continue;
        }
        $visibleTabs[$key] = $label;
    }
@endphp

<div class="space-y-4">
    {{-- Sticky Patient Banner: identity, dedicated safety banner, snapshot, tabs --}}
    <div class="lg:sticky lg:top-0 lg:z-30 bg-white border border-slate-200 rounded-xl p-4 shadow-2xs lg:shadow-md">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3.5 min-w-0">
                @if($client->photoUrl())
                    <img src="{{ $client->photoUrl() }}" alt="{{ $client->full_name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                @else
                    <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 font-extrabold text-base flex items-center justify-center shrink-0">
                        {{ $client->initials() }}
                    </div>
                @endif

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900">{{ $client->displayName() }}</h1>
                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $client->client_code }}</span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ in_array($client->status, ['active', 'admitted'], true) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (in_array($client->status, ['prospect', 'opd_intake'], true) ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600') }}">
                            {{ $statusLabel }}
                        </span>
                    </div>

                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-600">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">{{ $client->gender === 'Female' ? (__('shms.clishow_female')) : (__('shms.clishow_male')) }}</span>
                        @if($client->ageYears() !== null)
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">{{ $client->ageYears() }} {{ __('shms.years') }}</span>
                        @endif
                        @if($canClinical && $client->substancesSummary())
                            <span class="text-slate-600 truncate max-w-[260px]" title="{{ $client->substancesSummary() }}">{{ $client->substancesSummary() }}</span>
                        @endif
                    </div>

                    {{-- Dedicated sticky safety banner row (P0) --}}
                    <div class="mt-2">
                        <x-safety-banner :client="$client" :assessment="$assessment" :canClinical="$canClinical" />
                    </div>
                </div>
            </div>

            {{-- Compact Top-Right Actions: ONE clean unified Patient Page (focused single-task drawers for Doctor!) --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @if($canDoctorWorkspace)
                    @php
                        $isArrivalPendingClearance = isset($latestIntake) && $latestIntake
                            && $latestIntake->doctor_cleared_at === null
                            && in_array($latestIntake->intake_stage, [\App\Models\AdmissionIntake::STAGE_EMERGENCY_HOLD, \App\Models\AdmissionIntake::STAGE_AWAITING_CLINICAL, \App\Models\AdmissionIntake::STAGE_PENDING_ASSESSMENT], true);
                        $canDoctorOrder = $isActiveStay || (isset($latestIntake) && $latestIntake);
                    @endphp
                    @if($isArrivalPendingClearance)
                        <button type="button" onclick="openShmsDrawer('doctorSectionRDrawer')" class="px-3.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                            Day-1 Assessment &amp; Clearance
                        </button>
                        <a href="{{ route('reception.intakes.show', $latestIntake) }}" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                            Intake Sheet
                        </a>
                    @elseif($canDoctorOrder)
                        <button type="button" onclick="openShmsDrawer('doctorReviewDrawer')" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                            + Medical Review
                        </button>
                        <button type="button" onclick="openShmsDrawer('doctorRxDrawer')" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                            + Prescription
                        </button>
                        <button type="button" onclick="openShmsDrawer('doctorLabDrawer')" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                            + Order Lab
                        </button>
                        <details class="relative">
                            <summary class="list-none px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer select-none">
                                More &#9662;
                            </summary>
                            <div class="absolute right-0 mt-1.5 w-48 rounded-xl bg-white border border-slate-200 shadow-lg py-1.5 z-40 text-xs">
                                <button type="button" onclick="this.closest('details').removeAttribute('open'); openShmsDrawer('doctorReferralDrawer')" class="w-full text-left px-3.5 py-2 hover:bg-slate-50 text-slate-800 font-medium cursor-pointer">
                                    External Referral
                                </button>
                                @if($isActiveStay)
                                    <button type="button" onclick="this.closest('details').removeAttribute('open'); openShmsDrawer('doctorDischargeDrawer')" class="w-full text-left px-3.5 py-2 hover:bg-red-50 text-[#DC2626] font-medium cursor-pointer">
                                        Medical Discharge / AMA
                                    </button>
                                @endif
                                @if(isset($latestIntake) && $latestIntake)
                                    <a href="{{ route('reception.intakes.show', $latestIntake) }}" class="block px-3.5 py-2 hover:bg-slate-50 text-slate-700 font-medium">
                                        Reception Intake Sheet
                                    </a>
                                @endif
                            </div>
                        </details>
                    @endif
                @endif
                @if($canNurseWorkspace && ($isActiveStay || (isset($latestIntake) && $latestIntake)))
                    <button type="button" onclick="openShmsDrawer('nursePatientVitalsDrawer')" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                        + {{ __('shms.record_vitals') }}
                    </button>
                    @if(! $canDoctorWorkspace && isset($latestIntake) && $latestIntake)
                        <a href="{{ route('reception.intakes.show', $latestIntake) }}" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                            Intake Sheet
                        </a>
                    @endif
                @endif
                @if($canPsychWorkspace && $isActiveStay)
                    <button type="button" onclick="openShmsDrawer('psychPatientSessionDrawer')" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                        + {{ __('shms.log_session') }}
                    </button>
                @endif
                @if($canManageAdm && !$isActiveStay)
                    <a href="{{ route('admissions.create', isset($latestIntake) && $latestIntake && $latestIntake->intake_stage === 'ready_for_bed' ? ['intake_id' => $latestIntake->id] : ($latestOpd ? ['opd_id' => $latestOpd->id] : [])) }}" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        + {{ __('shms.admit_to_bed') }}
                    </a>
                @elseif($isActiveStay && $canApproveAdm)
                    <button type="button" onclick="openShmsDrawer('transferDischargeDrawer')" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                        {{ __('shms.transfer') }} / {{ __('shms.discharge') }}
                    </button>
                @endif
                @if($canManageAdm)
                    <button type="button" onclick="openShmsDrawer('editClientDrawer')" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ __('shms.edit') }}
                    </button>
                @endif
                @if($canBilling)
                    <a href="{{ route('cashier.payments.create', isset($latestIntake) && $latestIntake ? ['intake_id' => $latestIntake->id] : ['q' => $client->client_code]) }}" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                        {{ __('shms.open_cashier') }}
                    </a>
                @endif
                @if($canParentReport)
                    <a href="{{ route('reports.parent', $client) }}" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-teal-300 bg-teal-50 hover:bg-teal-100 text-[#0F766E] text-xs font-semibold">
                        {{ __('shms.parent_report') }}
                    </a>
                @endif
            </div>
        </div>

        {{-- Structured Clinical & Account Snapshot --}}
        <div class="mt-3 grid grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
            <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80">
                <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.centre') }} &amp; {{ __('shms.bed') }}</div>
                <div class="font-bold text-slate-900 mt-0.5 truncate">{{ $activeAdmission?->centre?->code ?? ($latestIntake?->centre?->code ?? ($latestOpd?->centre?->code ?? '—')) }} &bull; {{ $activeAdmission?->bed?->displayLabel() ?? ($latestIntake?->intake_ref ?? '—') }}</div>
            </div>
            <div class="px-3 py-2 rounded-lg border {{ $inProbation ? 'bg-amber-50/60 border-amber-200' : 'bg-slate-50 border-slate-200/80' }}">
                <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500">
                    <span>{{ __('shms.stage') }}</span>
                    @if($isActiveStay)
                        @php $recoveryPct = min(100, (int) round(($activeAdmission->stayDayCount() / 90) * 100)); @endphp
                        <span class="font-mono text-[10px] {{ $inProbation ? 'text-amber-800' : 'text-[#0D9488]' }}">{{ $recoveryPct }}%</span>
                    @endif
                </div>
                <div class="font-bold mt-0.5 {{ $inProbation ? 'text-amber-800' : 'text-slate-800' }}">
                    @if($isActiveStay)
                        {{ $inProbation ? __('shms.probation').' '.$activeAdmission->stayDayCount().'/90d' : __('shms.days').' '.$activeAdmission->stayDayCount() }}
                    @else
                        {{ $statusLabel }}
                    @endif
                </div>
                @if($isActiveStay)
                    <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-200/80 overflow-hidden" role="progressbar" aria-valuenow="{{ $recoveryPct }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full {{ $inProbation ? 'bg-[#D97706]' : 'bg-[#0D9488]' }}" style="width: {{ $recoveryPct }}%"></div>
                    </div>
                @endif
            </div>
            @if($canClinical)
                <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80">
                    <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.clishow_aana_itp') }}</div>
                    <div class="font-mono font-bold text-slate-800 mt-0.5">
                        {{ __('shms.clishow_aana') }}: {{ $aaCount }}/90
                        @if($itp) &bull; <span class="text-teal-700">{{ __('shms.clishow_itp') }} {{ $itp->signedCount() }}/5</span> @endif
                    </div>
                </div>
            @endif
            @if($canBilling)
                <div class="px-3 py-2 rounded-lg border {{ $balanceDue > 0 ? 'bg-red-50/50 border-red-200' : 'bg-emerald-50/40 border-emerald-200' }}">
                    <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.balance') }}</div>
                    <div class="font-mono font-bold mt-0.5 {{ $balanceDue > 0 ? 'text-red-700' : 'text-emerald-700' }}">
                        {{ $balanceDue > 0 ? 'TZS '.number_format($balanceDue) : __('shms.clear') }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Mobile tab selector --}}
        <div class="mt-3.5 pt-2.5 border-t border-slate-100 lg:hidden">
            <label for="clientTabMobile" class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.clishow_chart_section') }}</label>
            <select id="clientTabMobile" onchange="if (this.value) window.location.href = this.value;"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                @foreach($visibleTabs as $key => $label)
                    <option value="{{ route('clients.show', ['client' => $client->id, 'tab' => $key]) }}" @selected($activeTab === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Desktop horizontal chart tabs with active scroll-into-view --}}
        <div class="hidden lg:block mt-3.5 pt-2.5 border-t border-slate-100 relative">
            <div id="clientTabsScroll" class="flex items-center gap-1 overflow-x-auto pb-0.5" role="tablist" aria-label="{{ __('shms.navigation') }}">
                @foreach($visibleTabs as $key => $label)
                    <a href="{{ route('clients.show', ['client' => $client->id, 'tab' => $key]) }}"
                       role="tab" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                       @if($activeTab === $key) data-client-tab-active @endif
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition border {{ $activeTab === $key ? 'bg-white text-[#0F766E] border-[#0D9488] shadow-2xs' : 'border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Context-Aware Doctor Action Strips (Only shown when pending actions exist for this patient!) --}}
    @include('clients.partials.doctor-alerts')

    {{-- Tab Workspace --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-2xs">
        @if($activeTab === 'assessment')
            @include('clients.partials.tab-assessment')

        @elseif($activeTab === 'itp')
            @include('clients.partials.tab-itp')

        @elseif($activeTab === 'timeline')
            <div class="grid lg:grid-cols-3 gap-5">
                {{-- Left 2/3: Chronological Timeline --}}
                <div class="lg:col-span-2 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('shms.activity_timeline') }}</h2>
                        <div class="flex gap-1 text-[11px]">
                            @foreach(['all' => __('shms.filter_all'), 'ops' => __('shms.timeline_ops'), 'clinical' => __('shms.timeline_clinical'), 'billing' => __('shms.timeline_billing')] as $tfKey => $tfLbl)
                                @if($tfKey === 'billing' && !$canBilling) @continue @endif
                                @if($tfKey === 'clinical' && !$canClinical) @continue @endif
                                <a href="{{ route('clients.show', ['client' => $client->id, 'tab' => 'timeline', 'tfilter' => $tfKey]) }}"
                                   class="px-2.5 py-1 rounded-md font-semibold border {{ $timelineFilter === $tfKey ? 'bg-teal-50 text-[#0F766E] border-teal-300' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                                    {{ $tfLbl }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2">
                        @forelse($timeline as $item)
                            @php
                                $badgeStyle = match($item['color']) {
                                    'red' => 'bg-red-50 text-red-700 border-red-200',
                                    'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'amber' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'teal' => 'bg-teal-50 text-teal-800 border-teal-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <div class="p-3 rounded-xl border border-slate-200 text-xs grid sm:grid-cols-[92px_1fr] gap-2">
                                <div class="text-[11px] text-slate-500 font-medium">{{ $item['date']->format('d M Y') }}<span class="block text-slate-400">{{ $item['date']->format('H:i') }}</span></div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[11px] font-bold border {{ $badgeStyle }}">{{ $item['badge'] }}</span>
                                        <span class="font-bold text-slate-900">{{ $item['title'] }}</span>
                                    </div>
                                    <div class="text-[11px] text-teal-700 font-medium mt-0.5">{{ $item['meta'] }}</div>
                                    <p class="text-slate-600 mt-0.5">{{ $item['body'] }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-slate-500">
                                <svg class="w-8 h-8 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <p class="text-xs font-medium">{{ __('shms.no_data') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Right 1/3: Compact Demographics & Kin/Sponsor Summary (Zero Inline Forms!) --}}
                <div class="space-y-4 text-xs">
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                            <span class="font-bold text-slate-900">{{ __('shms.profile_snapshot') }}</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $client->consent_signed ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $client->consent_signed ? __('shms.consent_signed') : __('shms.no_consent') }}
                            </span>
                        </div>
                        <div class="space-y-1.5 text-slate-800">
                            <div class="flex justify-between gap-2"><span class="text-slate-500 font-semibold">{{ __('shms.nida_id') }}:</span><span class="font-mono font-semibold text-right">{{ $client->national_id ?: __('shms.not_recorded') }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500 font-semibold">{{ __('shms.mobile') }}:</span><span class="font-mono font-semibold text-right">{{ $client->phone ?: __('shms.not_recorded') }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500 font-semibold">{{ __('shms.location') }}:</span><span class="font-medium text-right">{{ collect([$client->district_ward, $client->region])->filter()->implode(', ') ?: __('shms.not_recorded') }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500 font-semibold">{{ __('shms.marital_kids') }}:</span><span class="font-medium text-right">{{ $client->marital_status ?: __('shms.not_recorded') }}{{ $client->children_count !== null ? ' ('.$client->children_count.')' : '' }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-slate-500 font-semibold">{{ __('shms.work') }}:</span><span class="font-medium text-right">{{ collect([$client->profession, $client->occupation])->filter()->unique()->implode(' / ') ?: __('shms.not_recorded') }}</span></div>
                            @if($canClinical && $client->criminal_record_flag)
                                <div class="pt-1 text-amber-800 font-semibold">{{ __('shms.legal_flag') }}: {{ $client->criminal_record_notes ?: (__('shms.clishow_disclosed')) }}</div>
                            @endif
                        </div>
                        <div class="pt-1.5 border-t border-slate-200 text-[11px] text-slate-500">
                            {{ __('shms.last_updated') }}: {{ $client->updated_at?->format('d M Y, H:i') ?? '—' }}
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                            <span class="font-bold text-slate-900">{{ __('shms.next_of_kin_sponsor') }}</span>
                            @if($canManageAdm)
                                <button type="button" onclick="openShmsDrawer('addGuardianDrawer')" class="px-2.5 py-1 rounded-lg border border-teal-300 bg-teal-50 text-teal-800 text-[11px] font-bold hover:bg-teal-100 cursor-pointer">+ {{ __('shms.add_kin') }}</button>
                            @endif
                        </div>
                        @forelse($client->guardians as $g)
                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-bold text-slate-900">{{ $g->full_name }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-800 text-[11px] font-bold">{{ $g->roleLabel($locale) }}</span>
                                </div>
                                <div class="text-[11px] text-slate-600">{{ $g->relationship }} &bull; <span class="font-mono">{{ $g->phone }}</span></div>
                                @if($g->formattedAddress())
                                    <div class="text-[11px] text-slate-500">{{ $g->formattedAddress() }}</div>
                                @endif
                                @if($canManageAdm || $canParentReport)
                                    <div class="flex items-center justify-between pt-1">
                                        <span class="text-[11px] font-semibold {{ $g->can_receive_reports ? 'text-emerald-700' : 'text-amber-700' }}">
                                            {{ $g->can_receive_reports ? __('shms.reports_enabled') : __('shms.reports_restricted') }}
                                        </span>
                                        <form method="POST" action="{{ route('guardians.toggle-reports', $g) }}"
                                              data-confirm="{{ $g->can_receive_reports ? __('shms.confirm_guardian_restrict_message', ['name' => $g->full_name]) : __('shms.confirm_guardian_allow_message', ['name' => $g->full_name]) }}"
                                              data-confirm-title="{{ $g->can_receive_reports ? __('shms.confirm_guardian_restrict_title') : __('shms.confirm_guardian_allow_title') }}"
                                              data-confirm-label="{{ $g->can_receive_reports ? __('shms.restrict') : __('shms.allow') }}"
                                              data-confirm-variant="{{ $g->can_receive_reports ? 'danger' : 'primary' }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 min-h-[32px] rounded-md border border-slate-300 bg-white text-[11px] font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                                {{ $g->can_receive_reports ? __('shms.restrict') : __('shms.allow') }}
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-slate-500">{{ __('shms.no_data') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

        @elseif($activeTab === 'sessions')
            <div class="space-y-4 text-xs">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500 font-semibold">{{ __('shms.clishow_90in90_aana') }}</div><div class="font-mono font-bold text-base text-[#0F766E]">{{ $aaCount }} / 90</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500 font-semibold">{{ __('shms.clishow_roll_rate') }}</div><div class="font-mono font-bold text-base text-emerald-700">{{ $attendanceRate }}%</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500 font-semibold">{{ __('shms.clishow_present_rolls') }}</div><div class="font-mono font-bold text-base text-slate-900">{{ $rollCalls->where('status', 'present')->count() }}</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500 font-semibold">{{ __('shms.clishow_pass_sick') }}</div><div class="font-mono font-bold text-base text-amber-700">{{ $rollCalls->whereIn('status', ['sick', 'hospital', 'authorized_leave'])->count() }}</div></div>
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-800">{{ __('shms.clishow_12step_sessions') }}</span>
                        @if($canWriteOps)
                            <a href="{{ route('operations.roll-call') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">{{ __('shms.clishow_view_roll_call') }} &rarr;</a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <caption class="sr-only">{{ __('shms.clishow_12step_sessions') }}</caption>
                            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-2">{{ __('shms.date') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.topic') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.clishow_facilitator') }}</th>
                                    <th scope="col" class="px-4 py-2 text-right">{{ __('shms.status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($sessionAttendances as $att)
                                    <tr>
                                        <td class="px-4 py-2 font-mono text-slate-500">{{ $att->session?->session_date?->format('d M Y') }}</td>
                                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $att->session?->topic }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $att->session?->facilitator_name }}</td>
                                        <td class="px-4 py-2 text-right">
                                            <span class="px-2 py-0.5 rounded font-semibold {{ $att->attended ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                                {{ $att->attended ? ucfirst($att->participation_level) : (__('shms.clishow_absent')) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">{{ __('shms.no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        @elseif($activeTab === 'behavior')
            <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.behavior_incidents') }}</h2>
                    @if($activeAdmission && $canWriteOps)
                        <button type="button" onclick="openShmsDrawer('logIncidentDrawer')" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                            + {{ __('shms.log_incident') }}
                        </button>
                    @endif
                </div>

                @forelse($incidents as $inc)
                    @php
                        $sevClass = match($inc->severity) {
                            'critical' => 'bg-red-600 text-white',
                            'high' => 'bg-orange-100 text-orange-800 border border-orange-200',
                            'medium' => 'bg-amber-100 text-amber-800 border border-amber-200',
                            'low' => 'bg-slate-100 text-slate-700 border border-slate-200',
                            default => 'bg-slate-100 text-slate-700',
                        };
                        $sevLabel = match($inc->severity) {
                            'critical' => __('shms.severity_critical'),
                            'high' => __('shms.severity_high'),
                            'medium' => __('shms.severity_medium'),
                            'low' => __('shms.severity_low'),
                            default => ucfirst((string) $inc->severity),
                        };
                    @endphp
                    <div class="p-3.5 rounded-xl border {{ $inc->severity === 'critical' && ! $inc->reviewed_at ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} space-y-1.5">
                        <div class="flex flex-wrap justify-between items-start gap-2">
                            <span class="font-bold text-slate-900">{{ $inc->title }} <span class="text-slate-400 font-normal">({{ $inc->category }})</span></span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $sevClass }}">{{ $sevLabel }}</span>
                                @if($inc->reviewed_at)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[11px] font-semibold">{{ __('shms.reviewed') }}</span>
                                @elseif($canOverrideOps)
                                    <form method="POST" action="{{ route('operations.incidents.review', $inc) }}"
                                          data-confirm="{{ __('shms.confirm_acknowledge_message') }}"
                                          data-confirm-title="{{ __('shms.confirm_acknowledge_title') }}"
                                          data-confirm-label="{{ __('shms.acknowledge') }}"
                                          data-confirm-variant="primary">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 min-h-[32px] rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold cursor-pointer">{{ __('shms.acknowledge') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <p class="text-slate-600">{{ $inc->description }}</p>
                        @if($inc->action_taken)<div class="text-teal-800"><strong>{{ __('shms.action_taken') }}:</strong> {{ $inc->action_taken }}</div>@endif
                        <div class="text-[11px] text-slate-500">{{ $inc->occurred_at->format('d M Y, H:i') }} &bull; {{ $inc->reporter?->name }}</div>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-500">
                        <p class="text-xs font-medium">{{ __('shms.no_incidents') }}</p>
                    </div>
                @endforelse
            </div>

        @elseif($activeTab === 'vitals')
            @php
                $latestVital = $client->nursingVitals->sortByDesc('recorded_at')->first();
                $marLabels = [
                    'given' => [__('shms.mar_given'), 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    'missed' => [__('shms.mar_missed'), 'bg-red-50 text-red-700 border-red-200'],
                    'refused' => [__('shms.mar_refused'), 'bg-slate-100 text-slate-600 border-slate-200'],
                    'held' => [__('shms.mar_held'), 'bg-amber-50 text-amber-800 border-amber-200'],
                    'due' => [__('shms.mar_due'), 'bg-amber-50 text-amber-800 border-amber-200'],
                ];
            @endphp
            <div class="space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.tab_vitals_mar') }}</h2>
                </div>

                @if($latestVital)
                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2.5">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.blood_pressure') }}</div>
                            <div class="font-mono font-bold text-sm text-slate-900 mt-0.5">{{ $latestVital->bp_systolic ?? '—' }}/{{ $latestVital->bp_diastolic ?? '—' }} <span class="text-[11px] font-normal text-slate-500">mmHg</span></div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.pulse') }}</div>
                            <div class="font-mono font-bold text-sm text-slate-900 mt-0.5">{{ $latestVital->pulse ?? '—' }} <span class="text-[11px] font-normal text-slate-500">bpm</span></div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.temperature') }}</div>
                            <div class="font-mono font-bold text-sm text-slate-900 mt-0.5">{{ $latestVital->temp_c ?? '—' }}°C</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.weight') }}</div>
                            <div class="font-mono font-bold text-sm text-slate-900 mt-0.5">{{ $latestVital->weight_kg ?? '—' }} kg</div>
                        </div>
                        @php $ciwa = $latestVital->withdrawal_score; @endphp
                        <div class="p-3 rounded-xl border {{ $ciwa !== null && $ciwa >= 8 ? 'bg-red-50 border-red-200' : ($ciwa !== null && $ciwa >= 4 ? 'bg-amber-50 border-amber-200' : 'bg-slate-50 border-slate-200') }}">
                            <div class="text-[11px] font-semibold text-slate-500">{{ __('shms.withdrawal_score') }}</div>
                            <div class="font-mono font-bold text-sm mt-0.5 {{ $ciwa !== null && $ciwa >= 8 ? 'text-red-700' : ($ciwa !== null && $ciwa >= 4 ? 'text-amber-800' : 'text-slate-900') }}">{{ $ciwa ?? '—' }}</div>
                        </div>
                    </div>
                    <div class="text-[11px] text-slate-500">{{ __('shms.vitals_latest') }}: {{ $latestVital->recorded_at->format('d M Y, H:i') }} @if($latestVital->nurse) &bull; {{ $latestVital->nurse->name }} @endif</div>
                @endif

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <caption class="sr-only">{{ __('shms.clishow_vitals_log') }}</caption>
                            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 sticky top-0">
                                <tr>
                                    <th scope="col" class="px-4 py-2">{{ __('shms.recorded') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.blood_pressure') }} / {{ __('shms.pulse') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.temperature') }} / {{ __('shms.weight') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.withdrawal_score') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.clishow_note') }}</th>
                                    <th scope="col" class="px-4 py-2 text-right">{{ __('shms.nav_nurse') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($client->nursingVitals as $v)
                                    @php $vScore = $v->withdrawal_score; @endphp
                                    <tr>
                                        <td class="px-4 py-2 font-mono text-slate-500">{{ $v->recorded_at->format('d M Y H:i') }}</td>
                                        <td class="px-3 py-2 font-mono font-bold text-slate-900">{{ $v->bp_systolic ?? '—' }}/{{ $v->bp_diastolic ?? '—' }} &bull; {{ $v->pulse ?? '—' }}</td>
                                        <td class="px-3 py-2 font-mono">{{ $v->temp_c ?? '—' }}°C &bull; {{ $v->weight_kg ?? '—' }}kg</td>
                                        <td class="px-3 py-2 font-mono font-semibold {{ $vScore !== null && $vScore >= 8 ? 'text-red-700' : ($vScore !== null && $vScore >= 4 ? 'text-amber-700' : 'text-slate-700') }}">{{ $vScore ?? '—' }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $v->nursing_note ?: '—' }}</td>
                                        <td class="px-4 py-2 text-right text-slate-500">{{ $v->nurse?->name }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">{{ __('shms.no_vitals_recorded') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">{{ __('shms.mar_history') }}</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <caption class="sr-only">{{ __('shms.mar_history') }}</caption>
                            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 sticky top-0">
                                <tr>
                                    <th scope="col" class="px-4 py-2">{{ __('shms.col_date_slot') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.medication') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.nav_nurse') }}</th>
                                    <th scope="col" class="px-4 py-2 text-right">{{ __('shms.status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($client->medicationAdministrations as $mar)
                                    @php [$marLabel, $marClass] = $marLabels[$mar->status] ?? [ucfirst((string) $mar->status), 'bg-slate-100 text-slate-700 border-slate-200']; @endphp
                                    <tr>
                                        <td class="px-4 py-2 font-mono text-slate-500">{{ $mar->scheduled_date->format('d M Y') }} ({{ ucfirst($mar->slot) }})</td>
                                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $mar->prescription?->drug_name }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $mar->nurse?->name }}</td>
                                        <td class="px-4 py-2 text-right"><span class="px-2 py-0.5 rounded border text-[11px] font-bold {{ $marClass }}">{{ $marLabel }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('shms.no_mar_recorded') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        @elseif($activeTab === 'doctor')
            <div class="space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.tab_medical_labs') }}</h2>
                </div>

                @forelse($client->medicalConsultations as $mc)
                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-1">
                        <div class="flex justify-between font-bold text-slate-900">
                            <span>{{ $mc->diagnosis ?: __('shms.medical_consultations') }}</span>
                            <span class="font-mono text-slate-500">{{ $mc->consulted_at->format('d M Y') }}</span>
                        </div>
                        <div class="text-teal-700 font-medium">{{ __('shms.doctor') }}: {{ $mc->doctor?->name }}</div>
                        <dl class="grid sm:grid-cols-2 gap-1.5 text-slate-700">
                            <div><dt class="font-semibold text-slate-500">{{ __('shms.clinical_findings') }}:</dt><dd>{{ $mc->clinical_findings ?: '—' }}</dd></div>
                            <div><dt class="font-semibold text-slate-500">{{ __('shms.treatment_plan') }}:</dt><dd>{{ $mc->treatment_plan ?: '—' }}</dd></div>
                        </dl>
                    </div>
                @empty
                    @if($client->prescriptions->isEmpty() && $client->labRecords->isEmpty())
                        <div class="py-10 text-center text-slate-500">
                            <p class="text-xs font-medium">{{ __('shms.no_consultations') }}</p>
                            @if($canDoctorWorkspace && ($isActiveStay || (isset($latestIntake) && $latestIntake)))
                                <button type="button" onclick="openShmsDrawer('doctorReviewDrawer')" class="mt-2 inline-flex px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">+ Medical Review</button>
                            @endif
                        </div>
                    @endif
                @endforelse

                @if($client->prescriptions->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">{{ __('shms.prescriptions') }}</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <caption class="sr-only">{{ __('shms.prescriptions') }}</caption>
                                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 sticky top-0">
                                    <tr>
                                        <th scope="col" class="px-4 py-2">{{ __('shms.medication') }}</th>
                                        <th scope="col" class="px-3 py-2">{{ __('shms.clishow_dosage') }}</th>
                                        <th scope="col" class="px-3 py-2">{{ __('shms.report_period') }}</th>
                                        <th scope="col" class="px-4 py-2 text-right">{{ __('shms.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($client->prescriptions as $rx)
                                        <tr>
                                            <td class="px-4 py-2 font-bold text-slate-900">{{ $rx->drug_name }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $rx->dosage }} ({{ $rx->route }})</td>
                                            <td class="px-3 py-2 font-mono text-slate-500">{{ $rx->start_date->format('d M Y') }} – {{ $rx->end_date->format('d M Y') }}</td>
                                            <td class="px-4 py-2 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $rx->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst((string) $rx->status) }}</span>
                                                    @if($canDoctorWorkspace && $rx->status === 'active')
                                                        <form method="POST" action="{{ route('clinical.doctor.prescriptions.discontinue', $rx) }}" class="inline">
                                                            @csrf
                                                            <button type="submit" class="px-2 py-0.5 rounded border border-red-200 text-[#DC2626] hover:bg-red-50 text-[10.5px] font-semibold cursor-pointer">Stop</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @foreach($client->labRecords as $lab)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900">
                                {{ ucwords(str_replace('_', ' ', strtolower((string) $lab->test_type))) }}
                                @if($lab->facility_name) ({{ $lab->facility_name }}) @endif
                                &mdash; {{ $lab->tested_at->format('d M Y') }}
                            </div>
                            <p class="text-slate-600 mt-0.5">{{ $lab->result_summary ?: 'Pending result' }}</p>
                            @if($lab->review_interpretation)
                                <p class="text-teal-800 mt-1"><strong>Doctor Interpretation:</strong> {{ $lab->review_interpretation }} ({{ $lab->reviewer?->name }})</p>
                            @endif
                            @if($lab->attachment_path)
                                <a href="{{ route('files.lab', $lab) }}" target="_blank" class="text-[#0D9488] font-semibold underline mt-1 inline-block">{{ __('shms.attachment') }}</a>
                            @endif
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $lab->reviewed_at ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                            {{ $lab->reviewed_at ? 'Reviewed' : 'Pending Review' }}
                        </span>
                    </div>
                @endforeach

                @if(($doctorReferrals ?? collect())->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">External Hospital Referrals</div>
                        <div class="divide-y divide-slate-100">
                            @foreach($doctorReferrals as $ref)
                                <div class="px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $ref->destination_hospital }} <span class="font-mono text-[10.5px] text-slate-500">({{ $ref->referral_no }})</span></div>
                                        <div class="text-slate-600">{{ $ref->referral_reason }} &middot; {{ $ref->referral_date?->format('d M Y') }}</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10.5px] font-bold">{{ ucwords(str_replace('_', ' ', (string) $ref->status)) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

        @elseif($activeTab === 'psychology')
            @php
                $lockIcon = '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>';
                $riskTones = [
                    'low' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'medium' => 'bg-amber-50 text-amber-800 border-amber-200',
                    'high' => 'bg-red-50 text-red-700 border-red-200',
                ];
                $riskLabels = ['low' => __('shms.risk_low'), 'medium' => __('shms.risk_medium'), 'high' => __('shms.risk_high')];
            @endphp
            <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.psychotherapy_sessions') }}</h2>
                </div>

                @forelse($client->therapySessions as $ts)
                    @php
                        $riskKey = strtolower((string) $ts->relapse_risk);
                        $riskClass = $riskTones[$riskKey] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                        $riskLabel = $riskLabels[$riskKey] ?? strtoupper((string) $ts->relapse_risk);
                    @endphp
                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex flex-wrap justify-between items-center gap-2 font-bold text-slate-900">
                            <span>{{ $ts->session_date->format('d M Y') }} &bull; {{ ucfirst($ts->mode) }} ({{ $ts->mood_state }})</span>
                            <span class="flex items-center gap-2">
                                <span class="font-mono text-slate-600">{{ __('shms.progress_score') }}: {{ $ts->progress_score }}/5</span>
                                <span class="px-2 py-0.5 rounded border text-[11px] font-bold {{ $riskClass }}">{{ $riskLabel }}</span>
                            </span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200 text-emerald-900">
                            <strong>{{ __('shms.parent_safe_summary') }}:</strong> {{ $ts->parent_safe_summary }}
                        </div>
                        @if($canConfidentialPsych && trim((string) $ts->confidential_clinical_notes) !== '')
                            <div class="p-2.5 rounded-lg bg-purple-50 border border-purple-200 text-purple-900">
                                <strong class="inline-flex items-center gap-1.5">{!! $lockIcon !!} {{ __('shms.confidential_note') }}:</strong>
                                <p class="mt-1">{{ $ts->confidential_clinical_notes }}</p>
                            </div>
                        @else
                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 flex items-start gap-2">
                                <span class="text-slate-400 mt-0.5">{!! $lockIcon !!}</span>
                                <span class="text-[11px]">{{ __('shms.confidential_restricted') }}</span>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-500">
                        <p class="text-xs font-medium">{{ __('shms.no_data') }}</p>
                        @if($canPsychWorkspace && $isActiveStay)
                            <button type="button" onclick="openShmsDrawer('psychPatientSessionDrawer')" class="mt-2 inline-flex px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.therapy_empty_cta') }}</button>
                        @endif
                    </div>
                @endforelse
            </div>

        @elseif($activeTab === 'billing')
            <div class="space-y-4 text-xs">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('shms.invoices_caution_receipts') }}</h2>
                        @if($activeAdmission && $activeAdmission->caution_money_amount > 0)
                            @php
                                $cautionStatus = $activeAdmission->caution_money_status;
                                $cautionLabel = match($cautionStatus) {
                                    'held' => __('shms.caution_held'),
                                    'refunded' => __('shms.caution_refunded'),
                                    'forfeited' => __('shms.caution_forfeited'),
                                    default => ucfirst(str_replace('_', ' ', (string) $cautionStatus)),
                                };
                                $cautionClass = match($cautionStatus) {
                                    'held' => 'bg-amber-50 border-amber-200 text-amber-800',
                                    'refunded' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
                                    'forfeited' => 'bg-red-50 border-red-200 text-red-700',
                                    default => 'bg-slate-50 border-slate-200 text-slate-700',
                                };
                            @endphp
                            <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $cautionClass }}">
                                {{ __('shms.caution_deposit') }}: TZS {{ number_format((float) $activeAdmission->caution_money_amount) }} &bull; {{ $cautionLabel }}
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('reports.client.statement', $client) }}" class="px-2.5 py-1.5 min-h-[34px] inline-flex items-center rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50">{{ __('shms.statement_pdf') }}</a>
                        <a href="{{ route('billing.index', ['client_id' => $client->id]) }}" class="px-2.5 py-1.5 min-h-[34px] inline-flex items-center rounded-lg bg-[#0F172A] text-white font-semibold">{{ __('shms.open_cashier') }}</a>
                    </div>
                </div>

                @forelse($client->invoices as $inv)
                    @php $bal = $inv->balanceDue(); $grouped = $inv->items->groupBy('description'); @endphp
                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex flex-wrap justify-between font-bold gap-2">
                            <span class="font-mono text-slate-900">{{ $inv->invoice_no }} ({{ ucfirst($inv->payer_type) }} &bull; {{ $inv->billing_period }})</span>
                            <span class="font-mono text-slate-700">{{ __('shms.invoice_net') }}: TZS {{ number_format((float) $inv->net_total) }} &bull; {{ __('shms.invoice_paid') }}: TZS {{ number_format((float) $inv->amount_paid) }} &bull; {{ __('shms.invoice_balance') }}: <strong class="{{ $bal > 0 ? 'text-red-700' : 'text-emerald-700' }}">TZS {{ number_format($bal) }}</strong></span>
                        </div>
                        @if($inv->items->isNotEmpty())
                            <div class="bg-slate-50 rounded-lg p-2.5 space-y-1">
                                @foreach($grouped as $desc => $lines)
                                    @php $qty = $lines->sum('quantity'); $total = $lines->sum('line_total'); @endphp
                                    <div class="flex justify-between text-[11px] text-slate-700">
                                        <span>{{ $desc }} @if($qty > 1) <span class="text-slate-500">× {{ $qty }}</span> @endif</span>
                                        <span class="font-mono font-semibold">TZS {{ number_format((float) $total) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-500">
                        <p class="text-xs font-medium">{{ __('shms.no_invoices') }}</p>
                    </div>
                @endforelse

                @if($client->payments->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">{{ __('shms.receipts') }}</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <caption class="sr-only">{{ __('shms.receipts') }}</caption>
                                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 sticky top-0">
                                    <tr>
                                        <th scope="col" class="px-4 py-2">{{ __('shms.receipt_no') }}</th>
                                        <th scope="col" class="px-3 py-2">{{ __('shms.date') }}</th>
                                        <th scope="col" class="px-3 py-2">{{ __('shms.col_payer') }}</th>
                                        <th scope="col" class="px-3 py-2 text-right">{{ __('shms.col_amount') }}</th>
                                        <th scope="col" class="px-4 py-2 text-right">{{ __('shms.clishow_action') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($client->payments as $pay)
                                        <tr>
                                            <td class="px-4 py-2 font-mono font-bold text-slate-900">{{ $pay->receipt_no }}</td>
                                            <td class="px-3 py-2 text-slate-500">{{ $pay->paid_at->format('d M Y') }} &bull; {{ strtoupper($pay->payment_method) }}</td>
                                            <td class="px-3 py-2 text-slate-700">{{ $pay->payer_name }}</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700">TZS {{ number_format((float) $pay->amount) }}</td>
                                            <td class="px-4 py-2 text-right"><a href="{{ route('billing.receipt', $pay) }}" class="text-[#0D9488] font-semibold hover:underline">{{ __('shms.receipts') }}</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

        @elseif($activeTab === 'belongings')
            @php
                $custodyLabels = [
                    'held_in_safe' => [__('shms.held_in_safe'), 'bg-amber-50 text-amber-800 border-amber-200'],
                    'with_client' => [__('shms.with_client'), 'bg-slate-100 text-slate-700 border-slate-200'],
                    'returned_at_discharge' => [__('shms.returned_at_discharge'), 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                ];
                $sigList = [
                    'house_manager' => __('shms.house_manager'),
                    'witness' => __('shms.witness'),
                    'resident' => __('shms.resident'),
                    'guardian' => __('shms.guardian_label'),
                ];
            @endphp
            <div class="space-y-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.contract_stays') }}</h2>
                    <div class="flex flex-wrap gap-1.5">
                        @if($activeAdmission && $canManageAdm)
                            <button type="button" onclick="openShmsDrawer('addBelongingDrawer')" class="px-2.5 py-1.5 min-h-[34px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">+ {{ __('shms.add_item') }}</button>
                        @endif
                        @if($activeAdmission)
                            <a href="{{ route('reports.client.intake', $activeAdmission) }}" class="px-2.5 py-1.5 min-h-[34px] inline-flex items-center rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50">{{ __('shms.intake_pdf') }}</a>
                            <a href="{{ route('reports.client.clearance', $activeAdmission) }}" class="px-2.5 py-1.5 min-h-[34px] inline-flex items-center rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50">{{ __('shms.clearance_pdf') }}</a>
                        @endif
                    </div>
                </div>

                @if($activeAdmission && ! empty($activeAdmission->contract_signatures))
                    @php $sigs = $activeAdmission->contract_signatures; @endphp
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 grid sm:grid-cols-4 gap-2">
                        <div class="sm:col-span-4 font-bold text-slate-800">{{ __('shms.contract_signatures') }}</div>
                        @foreach($sigList as $sigKey => $sigLabel)
                            <div>
                                <span class="text-slate-500 block text-[11px] font-semibold">{{ $sigLabel }}</span>
                                <span class="font-semibold text-slate-900 inline-flex items-center gap-1">
                                    @if(! empty($sigs[$sigKey]))
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <span>{{ $sigs[$sigKey] }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">{{ __('shms.belongings') }}</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <caption class="sr-only">{{ __('shms.belongings') }}</caption>
                            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 sticky top-0">
                                <tr>
                                    <th scope="col" class="px-4 py-2">{{ __('shms.clishow_item') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.clishow_condition') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.custody_status') }}</th>
                                    <th scope="col" class="px-4 py-2 text-right">{{ __('shms.clishow_action_2') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($activeAdmission?->belongings ?? [] as $b)
                                    @php [$custLabel, $custClass] = $custodyLabels[$b->custody_status] ?? [ucfirst(str_replace('_', ' ', (string) $b->custody_status)), 'bg-slate-100 text-slate-700 border-slate-200']; @endphp
                                    <tr>
                                        <td class="px-4 py-2 font-semibold text-slate-900">{{ $b->item_name }} (x{{ $b->quantity }})</td>
                                        <td class="px-3 py-2 text-slate-500">{{ $b->condition_notes ?: '—' }}</td>
                                        <td class="px-3 py-2"><span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $custClass }}">{{ $custLabel }}</span></td>
                                        <td class="px-4 py-2 text-right">
                                            @if($canManageAdm)
                                                <form method="POST" action="{{ route('belongings.status', $b) }}" class="inline-flex items-center gap-1.5"
                                                      data-confirm="{{ __('shms.confirm_belonging_message') }}"
                                                      data-confirm-title="{{ __('shms.confirm_belonging_title') }}"
                                                      data-confirm-label="{{ __('shms.save') }}"
                                                      data-confirm-variant="primary">
                                                    @csrf
                                                    <select name="custody_status" aria-label="{{ __('shms.custody_status') }}" class="rounded border border-slate-300 px-2 py-1.5 bg-white text-[11px]">
                                                        <option value="held_in_safe" @selected($b->custody_status === 'held_in_safe')>{{ __('shms.held_in_safe') }}</option>
                                                        <option value="with_client" @selected($b->custody_status === 'with_client')>{{ __('shms.with_client') }}</option>
                                                        <option value="returned_at_discharge" @selected($b->custody_status === 'returned_at_discharge')>{{ __('shms.returned_at_discharge') }}</option>
                                                    </select>
                                                    <button type="submit" class="px-2.5 py-1.5 min-h-[32px] rounded-lg bg-slate-900 text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('shms.no_belongings') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($client->admissions->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">{{ __('shms.residency_episodes') }}</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <caption class="sr-only">{{ __('shms.residency_episodes') }}</caption>
                                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 sticky top-0">
                                    <tr>
                                        <th scope="col" class="px-4 py-2">{{ __('shms.col_code') }}</th>
                                        <th scope="col" class="px-3 py-2">{{ __('shms.centre') }} / {{ __('shms.bed') }}</th>
                                        <th scope="col" class="px-3 py-2">{{ __('shms.probation_until') }}</th>
                                        <th scope="col" class="px-4 py-2 text-right">{{ __('shms.report_period') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($client->admissions as $admRow)
                                        <tr>
                                            <td class="px-4 py-2 font-mono font-bold text-slate-900">{{ $admRow->admission_code }}</td>
                                            <td class="px-3 py-2 text-slate-700">{{ $admRow->centre?->name }} ({{ $admRow->bed?->displayLabel() ?? '—' }})</td>
                                            <td class="px-3 py-2 font-mono text-slate-500">{{ $admRow->probation_ends_at?->format('d M Y') ?? '—' }}</td>
                                            <td class="px-4 py-2 text-right font-mono">{{ $admRow->admitted_at?->format('d M Y') }} &rarr; {{ $admRow->actual_discharge_at?->format('d M Y') ?? __('shms.active_stay') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

@include('clients.partials.drawers-profile')
@include('clients.partials.doctor-drawers')
@include('clients.partials.nurse-drawers')
@include('clients.partials.psych-drawers')

<script>
function filterTransferBeds(centreId) {
    const sel = document.getElementById('transferBedSelect');
    if (!sel) return;
    let firstMatch = null;
    Array.from(sel.options).forEach(opt => {
        const match = opt.getAttribute('data-tcentre') === String(centreId);
        opt.hidden = !match;
        opt.disabled = !match;
        if (match && !firstMatch) firstMatch = opt;
    });
    sel.value = firstMatch ? firstMatch.value : '';
}
document.addEventListener('DOMContentLoaded', () => {
    const cSel = document.querySelector('select[name="to_centre_id"]');
    if (cSel) filterTransferBeds(cSel.value);
    const tabs = document.getElementById('clientTabsScroll');
    const activeTabEl = tabs?.querySelector('[data-client-tab-active]');
    if (tabs && activeTabEl) {
        tabs.scrollLeft = Math.max(0, activeTabEl.offsetLeft - tabs.clientWidth / 2 + activeTabEl.clientWidth / 2);
    }
});
</script>
@endsection
