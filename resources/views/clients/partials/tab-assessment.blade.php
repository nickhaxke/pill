@php
    $assessment = $client->latestAssessment;
    $canAssess = $canViewClinicalChart ?? false;
    $canClear = $canAccessDoctorWorkspace ?? false;
    $isPureDoctor = ($canAccessDoctorWorkspace ?? false)
        && ! ($canAccessPsychOrCounselling ?? false)
        && ! ($canAccessNurseWorkspace ?? false);
    $isPureNurse = ($canAccessNurseWorkspace ?? false)
        && ! ($canAccessPsychOrCounselling ?? false)
        && ! ($canAccessDoctorWorkspace ?? false);
    $showAssessmentWriteTools = $canAssess && ! $isPureDoctor && ! $isPureNurse;
    $canShowTriageBtn = $showAssessmentWriteTools && ($canClear || ($canAccessNurseWorkspace ?? false));
    $canShowMseBtn = $showAssessmentWriteTools && (($canViewConfidentialPsych ?? false) || (auth()->user()?->hasPermission('clinical.psychology') ?? false) || $canClear);
    $mseFields = [
        'appearance' => __('shms.mse_appearance'),
        'behaviour' => __('shms.mse_behaviour'),
        'speech' => __('shms.mse_speech'),
        'mood' => __('shms.mse_mood'),
        'affect' => __('shms.mse_affect'),
        'thought_process' => __('shms.mse_thought_process'),
        'thought_content' => __('shms.mse_thought_content'),
        'perception' => __('shms.mse_perception'),
        'orientation' => __('shms.mse_orientation'),
        'attention' => __('shms.mse_attention'),
        'memory' => __('shms.mse_memory'),
        'insight' => __('shms.mse_insight'),
        'judgment' => __('shms.mse_judgment'),
    ];
    $wsLabels = [
        'Tremors' => __('shms.ws_tremors'),
        'Sweating' => __('shms.ws_sweating'),
        'Insomnia' => __('shms.ws_insomnia'),
        'Anxiety' => __('shms.ws_anxiety'),
        'Anger' => __('shms.ws_anger'),
        'Nausea' => __('shms.ws_nausea'),
        'Vomiting' => __('shms.ws_vomiting'),
        'Body Pain' => __('shms.ws_body_pain'),
        'Seizures' => __('shms.ws_seizures'),
        'Confusion' => __('shms.ws_confusion'),
        'Hallucinations' => __('shms.ws_hallucinations'),
        'Severe Cravings' => __('shms.ws_cravings'),
    ];
    $mhLabels = [
        'Depression' => __('shms.mh_depression'),
        'Anxiety' => __('shms.mh_anxiety'),
        'Stress' => __('shms.mh_stress'),
        'Trauma' => __('shms.mh_trauma'),
        'Insomnia' => __('shms.mh_insomnia'),
        'Uncontrolled Anger' => __('shms.mh_anger'),
        'Hallucinations' => __('shms.mh_hallucinations'),
        'Self-Harm Thoughts' => __('shms.mh_self_harm'),
        'Suicidal Ideation' => __('shms.mh_suicidal_ideation'),
        'Psychiatric History' => __('shms.mh_psych_history'),
    ];
    $baLabels = [
        'Gambling / Betting' => __('shms.ba_gambling'),
        'Gaming' => __('shms.ba_gaming'),
        'Social Media' => __('shms.ba_social_media'),
        'Pornography' => __('shms.ba_pornography'),
        'Compulsive Sex' => __('shms.ba_compulsive_sex'),
        'Overspending' => __('shms.ba_overspending'),
        'Binge Eating' => __('shms.ba_binge_eating'),
    ];
    $tfLabels = [
        'Physical Abuse' => __('shms.tf_physical_abuse'),
        'Emotional Abuse' => __('shms.tf_emotional_abuse'),
        'Sexual Abuse' => __('shms.tf_sexual_abuse'),
        'Major Bereavement' => __('shms.tf_bereavement'),
        'Family Conflict' => __('shms.tf_family_conflict'),
        'Unresolved Trauma' => __('shms.tf_unresolved_trauma'),
    ];
    $trLabels = [
        'Stress' => __('shms.tr_stress'),
        'Sadness' => __('shms.tr_sadness'),
        'Anger' => __('shms.tr_anger'),
        'Loneliness' => __('shms.tr_loneliness'),
        'Peers' => __('shms.tr_peers'),
        'Family Conflict' => __('shms.tr_family_conflict'),
        'Cash' => __('shms.tr_cash'),
        'Old Environment' => __('shms.tr_old_environment'),
        'Joblessness' => __('shms.tr_joblessness'),
        'Insomnia' => __('shms.tr_insomnia'),
    ];
    $snLabels = [
        'Job Counselling' => __('shms.sn_job_counselling'),
        'Social Support' => __('shms.sn_social_support'),
        'Family Counselling' => __('shms.sn_family_counselling'),
        'Life Skills' => __('shms.sn_life_skills'),
    ];
    $readinessLabels = [
        'no_readiness' => __('shms.readiness_no_readiness'),
        'acknowledges' => __('shms.readiness_acknowledges'),
        'contemplation' => __('shms.readiness_contemplation'),
        'ready' => __('shms.readiness_ready'),
        'action_started' => __('shms.readiness_action_started'),
    ];
    $specRefLabels = [
        'none' => __('shms.spec_ref_none'),
        'medical_officer' => __('shms.spec_ref_mo'),
        'clinical_psychologist' => __('shms.spec_ref_psychologist'),
        'psychiatrist' => __('shms.spec_ref_psychiatrist'),
        'hospital' => __('shms.spec_ref_hospital'),
    ];
    $toolLabels = [
        'AUDIT' => __('shms.score_tool_audit'),
        'ASSIST' => __('shms.score_tool_assist'),
        'DAST-10' => __('shms.score_tool_dast'),
        'PHQ-9' => __('shms.score_tool_phq'),
        'GAD-7' => __('shms.score_tool_gad'),
        'PCL-5' => __('shms.score_tool_pcl'),
        'C-SSRS' => __('shms.score_tool_cssrs'),
        'CIWA-Ar' => __('shms.score_tool_ciwa'),
        'COWS' => __('shms.score_tool_cows'),
    ];
    $translateList = function (array $values, array $labels): string {
        return implode(', ', array_map(fn ($value) => $labels[$value] ?? $value, $values));
    };
    $safety = $assessment?->safety_plan ?? [];
    $mse = $assessment?->mse_profile ?? [];
    $wdRiskLabel = match ($assessment?->withdrawal_risk_level ?? 'low') {
        'moderate' => __('shms.assess_risk_moderate'),
        'high' => __('shms.assess_risk_high'),
        'severe' => __('shms.assess_risk_severe'),
        default => __('shms.assess_risk_low'),
    };
    $suicideRiskLabel = match ($assessment?->suicide_risk_level ?? 'none') {
        'monitor' => __('shms.assess_suicide_monitor'),
        'high_urgent' => __('shms.assess_suicide_high_urgent'),
        'incomplete' => __('shms.assess_suicide_incomplete'),
        default => __('shms.assess_suicide_none'),
    };
    $readinessLabel = $assessment?->readiness_stage
        ? ($readinessLabels[$assessment->readiness_stage] ?? ucfirst(str_replace('_', ' ', $assessment->readiness_stage)))
        : __('shms.assess_not_assessed');
    $specRefLabel = $specRefLabels[$assessment?->specialist_referral ?? 'none']
        ?? ucfirst(str_replace('_', ' ', (string) ($assessment?->specialist_referral ?? 'none')));
@endphp

<div class="space-y-4">
    {{-- Action Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-sm font-bold text-slate-900">{{ __('shms.assess_title') }}</div>
        @if($showAssessmentWriteTools)
            <div class="flex flex-wrap gap-1.5">
                @if($canShowTriageBtn)
                    <button type="button" onclick="openShmsDrawer('pimifoTriageDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ __('shms.assess_triage_clearance') }}
                    </button>
                @endif
                @if($canShowMseBtn)
                    <button type="button" onclick="openShmsDrawer('pimifoSafetyMseDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ __('shms.assess_mse_safety_btn') }}
                    </button>
                @endif
                <button type="button" onclick="openShmsDrawer('pimifoPsychosocialDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                    {{ __('shms.assess_psychosocial') }}
                </button>
                <button type="button" onclick="openShmsDrawer('pimifoScoreDrawer')" class="px-2.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                    + {{ __('shms.assess_log_score') }}
                </button>
            </div>
        @endif
    </div>

    {{-- 4 Compact Clinical Status Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.assess_medical_clearance') }}</div>
            <div class="mt-1 font-bold text-slate-900">{{ $assessment ? $assessment->clearanceLabel($locale) : __('shms.screening_pending') }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $assessment?->clearer?->name ?? __('shms.assess_awaiting_mo') }}</div>
        </div>

        <div class="p-3 rounded-xl border {{ $assessment?->isHighWithdrawalRisk() ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-slate-50/70' }}">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.assess_withdrawal_bmi') }}</div>
            <div class="mt-1 font-bold {{ $assessment?->isHighWithdrawalRisk() ? 'text-amber-800' : 'text-slate-900' }}">
                {{ $wdRiskLabel }}
            </div>
            <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                BMI: {{ $assessment?->bmi ?? '—' }} &bull; SpO2: {{ $assessment?->spo2 ? $assessment->spo2.'%' : '—' }}
            </div>
        </div>

        <div class="p-3 rounded-xl border {{ $assessment?->isHighSuicideRisk() ? 'border-red-300 bg-red-50/80' : 'border-slate-200 bg-slate-50/70' }}">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.assess_suicide_safety') }}</div>
            <div class="mt-1 font-bold {{ $assessment?->isHighSuicideRisk() ? 'text-red-700' : 'text-slate-900' }}">
                {{ $suicideRiskLabel }}
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">
                {{ !empty($safety) ? __('shms.assess_safety_active') : __('shms.assess_no_safety_plan') }}
            </div>
        </div>

        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.assess_readiness_referral') }}</div>
            <div class="mt-1 font-bold text-slate-900">{{ $readinessLabel }}</div>
            <div class="text-[11px] text-teal-700 font-medium mt-0.5">
                {{ __('shms.assess_ref_short') }}: {{ $specRefLabel }}
            </div>
        </div>
    </div>

    {{-- Urgent Safety Plan Box (Section I) --}}
    @if(!empty($safety) || $assessment?->isHighSuicideRisk())
        <div class="p-3.5 rounded-xl border {{ $assessment?->isHighSuicideRisk() ? 'border-red-300 bg-red-50/60' : 'border-amber-200 bg-amber-50/40' }} text-xs space-y-2">
            <div class="font-bold {{ $assessment?->isHighSuicideRisk() ? 'text-red-800' : 'text-amber-900' }}">
                &#9888; {{ __('shms.assess_safety_plan_title') }}
            </div>
            <div class="grid sm:grid-cols-3 gap-2.5 text-slate-700">
                <div><span class="font-semibold">{{ __('shms.assess_warning_signs') }}:</span> {{ $safety['warning_signs'] ?? '—' }}</div>
                <div><span class="font-semibold">{{ __('shms.assess_coping_support') }}:</span> {{ $safety['coping_strategies'] ?? '—' }} {{ !empty($safety['support_contacts']) ? '('.$safety['support_contacts'].')' : '' }}</div>
                <div><span class="font-semibold">{{ __('shms.assess_safety_emergency') }}:</span> {{ $safety['safety_actions'] ?? '—' }} {{ !empty($safety['emergency_referral']) ? '• '.$safety['emergency_referral'] : '' }}</div>
            </div>
        </div>
    @endif

    {{-- Section O: Standardized Screening Tools Table --}}
    <div class="border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-800">{{ __('shms.assess_screening_scores_title') }}</span>
            <span class="font-mono text-[11px] text-slate-400">{{ $client->screeningScores->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.assess_screening_scores_title') }}</caption>
                <thead class="bg-white border-b border-slate-100 uppercase text-[10.5px] text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-2">{{ __('shms.assess_col_tool') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('shms.date') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('shms.assess_col_score') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('shms.assess_col_interpretation') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('shms.assess_col_action') }}</th>
                        <th scope="col" class="px-4 py-2 text-right">{{ __('shms.assess_col_clinician') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($client->screeningScores as $sc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-2 font-mono font-bold text-slate-900">{{ $sc->tool_code }}</td>
                            <td class="px-3 py-2 font-mono text-slate-500">{{ $sc->screened_at?->format('d M Y') }}</td>
                            <td class="px-3 py-2 font-mono font-bold text-[#0F766E]">{{ $sc->score }}</td>
                            <td class="px-3 py-2 font-medium text-slate-800">{{ $sc->interpretation ?: '—' }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $sc->action_plan ?: '—' }}</td>
                            <td class="px-4 py-2 text-right text-slate-500">{{ $sc->recorder?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-5 text-center text-slate-400">{{ __('shms.assess_no_scores') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2-Column Clinical Snapshot: MSE vs Psychosocial / Triggers --}}
    <div class="grid lg:grid-cols-2 gap-4 text-xs">
        <div class="p-4 rounded-xl border border-slate-200 space-y-2.5">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-1.5">{{ __('shms.assess_mse_heading') }}</div>
            @if(!empty($assessment?->mental_health_flags))
                <div class="flex flex-wrap gap-1">
                    @foreach($assessment->mental_health_flags as $mFlag)
                        <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-800 border border-purple-200 text-[11px] font-semibold">{{ $mhLabels[$mFlag] ?? ucfirst(str_replace('_', ' ', $mFlag)) }}</span>
                    @endforeach
                </div>
            @endif
            <div class="grid grid-cols-2 gap-x-4 gap-y-1.5 text-slate-700">
                @foreach($mseFields as $mKey => $mLbl)
                    <div class="flex justify-between border-b border-slate-50 pb-0.5">
                        <span class="text-slate-400">{{ $mLbl }}:</span>
                        <span class="font-semibold text-slate-800">{{ $mse[$mKey] ?? '—' }}</span>
                    </div>
                @endforeach
            </div>
            @if($assessment?->mse_clinician_notes)
                <div class="pt-1 text-slate-600"><strong>{{ __('shms.notes') }}:</strong> {{ $assessment->mse_clinician_notes }}</div>
            @endif
        </div>

        <div class="p-4 rounded-xl border border-slate-200 space-y-3">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-1.5">{{ __('shms.assess_drivers_heading') }}</div>
            <div class="space-y-1.5 text-slate-700">
                <div><span class="text-slate-400">{{ __('shms.assess_presenting_problem') }}:</span> <span class="font-medium">{{ $assessment?->presenting_problem ?: '—' }}</span></div>
                <div><span class="text-slate-400">{{ __('shms.assess_behavioural_addictions') }}:</span> <span class="font-medium">{{ !empty($assessment?->behavioural_addictions) ? $translateList($assessment->behavioural_addictions, $baLabels) : __('shms.assess_none_flagged') }}</span></div>
                <div><span class="text-slate-400">{{ __('shms.assess_withdrawal_symptoms') }}:</span> <span class="font-medium">{{ !empty($assessment?->withdrawal_symptoms) ? $translateList($assessment->withdrawal_symptoms, $wsLabels) : __('shms.assess_none_flagged') }}</span></div>
                <div><span class="text-slate-400">{{ __('shms.assess_trauma_flags') }}:</span> <span class="font-medium">{{ !empty($assessment?->trauma_flags) ? $translateList($assessment->trauma_flags, $tfLabels) : __('shms.assess_none_flagged') }}</span></div>
                <div><span class="text-slate-400">{{ __('shms.assess_relapse_triggers') }}:</span> <span class="font-medium">{{ !empty($assessment?->relapse_triggers) ? $translateList($assessment->relapse_triggers, $trLabels) : '—' }}</span></div>
                <div><span class="text-slate-400">{{ __('shms.assess_family_therapy_contact') }}:</span> <span class="font-medium">{{ $assessment?->family_therapy_contact ?: '—' }}</span></div>
                <div><span class="text-slate-400">{{ __('shms.assess_social_needs') }}:</span> <span class="font-medium">{{ !empty($assessment?->social_needs) ? $translateList($assessment->social_needs, $snLabels) : '—' }}</span></div>
            </div>
            @if($assessment?->clinical_impression || $assessment?->medical_officer_comments)
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                    @if($assessment->clinical_impression)<div><strong>{{ __('shms.assess_clinical_impression') }}:</strong> {{ $assessment->clinical_impression }}</div>@endif
                    @if($assessment->medical_officer_comments)<div><strong>{{ __('shms.assess_mo_notes') }}:</strong> {{ $assessment->medical_officer_comments }}</div>@endif
                </div>
            @endif
        </div>
    </div>
</div>

@if($showAssessmentWriteTools)
    {{-- DRAWER 1: MEDICAL TRIAGE, WITHDRAWAL & CLEARANCE (Sections E, F, R) --}}
    <div id="pimifoTriageDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="pimifoTriageDrawer-title">
        <div onclick="closeShmsDrawer('pimifoTriageDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="pimifoTriageDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.assess_triage_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoTriageDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.assessment.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="section_group" value="triage">
                <input type="hidden" name="withdrawal_symptoms_present" value="1">

                <div class="grid grid-cols-4 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_height_cm') }}</label>
                        <input type="number" step="0.1" name="height_cm" value="{{ $assessment?->height_cm }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_weight_kg') }}</label>
                        <input type="number" step="0.1" name="weight_kg" value="{{ $assessment?->weight_kg }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_spo2') }}</label>
                        <input type="number" name="spo2" value="{{ $assessment?->spo2 }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_resp_rate') }}</label>
                        <input type="number" name="respiratory_rate" value="{{ $assessment?->respiratory_rate }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.assess_withdrawal_symptoms_title') }}</label>
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach($wsLabels as $ws => $wsLabel)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="withdrawal_symptoms[]" value="{{ $ws }}" @checked(in_array($ws, $assessment?->withdrawal_symptoms ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $wsLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_withdrawal_risk_level') }}</label>
                        <select name="withdrawal_risk_level" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-semibold">
                            @foreach(['low' => __('shms.assess_wd_low'), 'moderate' => __('shms.assess_wd_moderate'), 'high' => __('shms.assess_wd_high'), 'severe' => __('shms.assess_wd_severe')] as $wKey => $wLbl)
                                <option value="{{ $wKey }}" @selected(($assessment?->withdrawal_risk_level ?? 'low') === $wKey)>{{ $wLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5 pt-4">
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="severe_withdrawal_history" value="1" @checked($assessment?->severe_withdrawal_history)> {{ __('shms.assess_prior_severe_withdrawal') }}</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="overdose_history" value="1" @checked($assessment?->overdose_history)> {{ __('shms.assess_prior_overdose') }}</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needle_sharing_history" value="1" @checked($assessment?->needle_sharing_history)> {{ __('shms.assess_needle_sharing') }}</label>
                    </div>
                </div>

                @if($canClear)
                    <div class="pt-3 border-t border-slate-200 space-y-2.5">
                        <label class="block font-bold text-slate-900">{{ __('shms.assess_mo_decision_title') }}</label>
                        <select name="medical_clearance_decision" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                            <option value="pending" @selected(($assessment?->medical_clearance_decision ?? 'pending') === 'pending')>{{ __('shms.assess_clear_pending') }}</option>
                            <option value="cleared" @selected($assessment?->medical_clearance_decision === 'cleared')>{{ __('shms.assess_clear_cleared') }}</option>
                            <option value="detox_supervision" @selected($assessment?->medical_clearance_decision === 'detox_supervision')>{{ __('shms.assess_clear_detox') }}</option>
                            <option value="special_observation" @selected($assessment?->medical_clearance_decision === 'special_observation')>{{ __('shms.assess_clear_special') }}</option>
                            <option value="hospital_referral" @selected($assessment?->medical_clearance_decision === 'hospital_referral')>{{ __('shms.assess_clear_hospital') }}</option>
                            <option value="further_assessment" @selected($assessment?->medical_clearance_decision === 'further_assessment')>{{ __('shms.assess_clear_further') }}</option>
                        </select>
                        <textarea name="medical_officer_comments" rows="2" placeholder="{{ __('shms.assess_mo_comments_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ $assessment?->medical_officer_comments }}</textarea>
                    </div>
                @endif

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoTriageDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.assess_save_triage') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 2: MSE & SUICIDE SAFETY PLAN (Sections G, H, I) --}}
    <div id="pimifoSafetyMseDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="pimifoSafetyMseDrawer-title">
        <div onclick="closeShmsDrawer('pimifoSafetyMseDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="pimifoSafetyMseDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.assess_mh_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoSafetyMseDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.assessment.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="section_group" value="mental_safety">
                <input type="hidden" name="mental_section" value="1">

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.assess_mh_flags_title') }}</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                        @foreach($mhLabels as $mf => $mfLabel)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="mental_health_flags[]" value="{{ $mf }}" @checked(in_array($mf, $assessment?->mental_health_flags ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $mfLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-3">
                    <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.assess_mse_section_title') }}</label>
                    <div class="grid sm:grid-cols-3 gap-2">
                        @foreach($mseFields as $mKey => $mLbl)
                            <div>
                                <label class="block text-[11px] text-slate-500 mb-0.5">{{ $mLbl }}</label>
                                <input type="text" name="mse_profile[{{ $mKey }}]" value="{{ $mse[$mKey] ?? '' }}" placeholder="{{ __('shms.assess_mse_normal_ph') }}" class="w-full rounded border border-slate-300 px-2 py-1.5">
                            </div>
                        @endforeach
                    </div>
                    <input type="text" name="mse_clinician_notes" value="{{ $assessment?->mse_clinician_notes }}" placeholder="{{ __('shms.assess_mse_notes_ph') }}" class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>

                <div class="border-t border-slate-200 pt-3 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-red-800">{{ __('shms.assess_suicide_risk_title') }}</label>
                        <select name="suicide_risk_level" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-bold">
                            <option value="none" @selected(($assessment?->suicide_risk_level ?? 'none') === 'none')>{{ __('shms.assess_sr_none') }}</option>
                            <option value="monitor" @selected($assessment?->suicide_risk_level === 'monitor')>{{ __('shms.assess_sr_monitor') }}</option>
                            <option value="high_urgent" @selected($assessment?->suicide_risk_level === 'high_urgent')>{{ __('shms.assess_sr_high_urgent') }}</option>
                            <option value="incomplete" @selected($assessment?->suicide_risk_level === 'incomplete')>{{ __('shms.assess_sr_incomplete') }}</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-4">
                        <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="suicide_ideation_now" value="1" @checked($assessment?->suicide_ideation_now)> {{ __('shms.assess_active_ideation') }}</label>
                        <label class="flex items-center gap-1.5 cursor-pointer font-semibold text-red-700"><input type="checkbox" name="suicide_plan_now" value="1" @checked($assessment?->suicide_plan_now)> {{ __('shms.assess_specific_plan') }}</label>
                        <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="past_suicide_attempt" value="1" @checked($assessment?->past_suicide_attempt)> {{ __('shms.assess_prior_attempt') }}</label>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-2">
                        <input type="text" name="safety_plan[warning_signs]" value="{{ $safety['warning_signs'] ?? '' }}" placeholder="{{ __('shms.assess_safety_warning_ph') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[coping_strategies]" value="{{ $safety['coping_strategies'] ?? '' }}" placeholder="{{ __('shms.assess_safety_coping_ph') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[support_contacts]" value="{{ $safety['support_contacts'] ?? '' }}" placeholder="{{ __('shms.assess_safety_contacts_ph') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[safety_actions]" value="{{ $safety['safety_actions'] ?? '' }}" placeholder="{{ __('shms.assess_safety_actions_ph') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[emergency_referral]" value="{{ $safety['emergency_referral'] ?? '' }}" placeholder="{{ __('shms.assess_safety_emergency_ph') }}" class="sm:col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoSafetyMseDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.assess_save_mse') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 3: PSYCHOSOCIAL, BEHAVIOURAL ADDICTION, TRAUMA & TRIGGERS (Sections B, D, J-M, P, Q, V) --}}
    <div id="pimifoPsychosocialDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="pimifoPsychosocialDrawer-title">
        <div onclick="closeShmsDrawer('pimifoPsychosocialDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="pimifoPsychosocialDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.assess_psychosocial_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoPsychosocialDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.assessment.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="section_group" value="psychosocial">
                <input type="hidden" name="behavioural_section" value="1">
                <input type="hidden" name="psychosocial_section" value="1">

                <div class="grid sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_referred_by') }}</label>
                        <select name="referred_by" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach(['Self' => __('shms.assess_ref_self'), 'Family' => __('shms.assess_ref_family'), 'Employer' => __('shms.assess_ref_employer'), 'Friend' => __('shms.assess_ref_friend'), 'Institution' => __('shms.assess_ref_institution')] as $rb => $rbLabel)
                                <option value="{{ $rb }}" @selected($assessment?->referred_by === $rb)>{{ $rbLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_addiction_insight') }}</label>
                        <select name="insight_level" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            <option value="yes" @selected($assessment?->insight_level === 'yes')>{{ __('shms.assess_insight_yes') }}</option>
                            <option value="partial" @selected($assessment?->insight_level === 'partial')>{{ __('shms.assess_insight_partial') }}</option>
                            <option value="no" @selected($assessment?->insight_level === 'no')>{{ __('shms.assess_insight_no') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_readiness_stage') }}</label>
                        <select name="readiness_stage" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach($readinessLabels as $rk => $rl)
                                <option value="{{ $rk }}" @selected($assessment?->readiness_stage === $rk)>{{ $rl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_presenting_problem_label') }}</label>
                    <input type="text" name="presenting_problem" value="{{ $assessment?->presenting_problem }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.assess_behavioural_title') }}</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        @foreach($baLabels as $ba => $baLabel)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="behavioural_addictions[]" value="{{ $ba }}" @checked(in_array($ba, $assessment?->behavioural_addictions ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $baLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.assess_trauma_title') }}</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                        @foreach($tfLabels as $tf => $tfLabel)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="trauma_flags[]" value="{{ $tf }}" @checked(in_array($tf, $assessment?->trauma_flags ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $tfLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.assess_triggers_title') }}</label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                        @foreach($trLabels as $rt => $rtLabel)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="relapse_triggers[]" value="{{ $rt }}" @checked(in_array($rt, $assessment?->relapse_triggers ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $rtLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_family_therapy_participant') }}</label>
                        <input type="text" name="family_therapy_contact" value="{{ $assessment?->family_therapy_contact }}" placeholder="{{ __('shms.assess_family_contact_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_specialist_referral_title') }}</label>
                        <select name="specialist_referral" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach($specRefLabels as $sk => $sl)
                                <option value="{{ $sk }}" @selected($assessment?->specialist_referral === $sk)>{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_social_needs_title') }}</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        @foreach($snLabels as $sn => $snLabel)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="social_needs[]" value="{{ $sn }}" @checked(in_array($sn, $assessment?->social_needs ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $snLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_clinical_impression_title') }}</label>
                    <textarea name="clinical_impression" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">{{ $assessment?->clinical_impression }}</textarea>
                </div>

                <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                    <input type="checkbox" name="consent_confirmed" value="1" @checked($assessment?->consent_confirmed) class="rounded text-[#0D9488]">
                    <span>{{ __('shms.assess_consent_declaration') }}</span>
                </label>

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoPsychosocialDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.assess_save_assessment') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 4: LOG STANDARDIZED SCREENING SCORE (Section O) --}}
    <div id="pimifoScoreDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="pimifoScoreDrawer-title">
        <div onclick="closeShmsDrawer('pimifoScoreDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="pimifoScoreDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.assess_log_tool_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoScoreDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.scores.store', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_tool_label') }}</label>
                    <select name="tool_code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                        @foreach(\App\Models\ClientScreeningScore::TOOLS as $tCode => $tName)
                            <option value="{{ $tCode }}">{{ $toolLabels[$tCode] ?? $tName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_date_label') }}</label>
                        <input type="date" name="screened_at" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_score_result') }}</label>
                        <input type="text" name="score" required placeholder="{{ __('shms.assess_score_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_clinical_interpretation_label') }}</label>
                    <input type="text" name="interpretation" placeholder="{{ __('shms.assess_interpretation_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.assess_recommended_action') }}</label>
                    <input type="text" name="action_plan" placeholder="{{ __('shms.assess_action_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoScoreDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.assess_save_score') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif
