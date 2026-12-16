@php
    $assessment = $client->latestAssessment;
    $canAssess = $role->canViewClinicalLabAndDoctorTab();
    $canClear = $role->canAccessDoctorWorkspace();
    $mseFields = [
        'appearance' => 'Appearance',
        'behaviour' => 'Behaviour',
        'speech' => 'Speech',
        'mood' => 'Mood',
        'affect' => 'Affect',
        'thought_process' => 'Thought Process',
        'thought_content' => 'Thought Content',
        'perception' => 'Perception',
        'orientation' => 'Orientation',
        'attention' => 'Attention',
        'memory' => 'Memory',
        'insight' => 'Insight',
        'judgment' => 'Judgment',
    ];
    $safety = $assessment?->safety_plan ?? [];
    $mse = $assessment?->mse_profile ?? [];
@endphp

<div class="space-y-4">
    {{-- Action Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-sm font-bold text-slate-900">PIMIFO Screening &amp; Comprehensive Assessment</div>
        @if($canAssess)
            <div class="flex flex-wrap gap-1.5">
                <button type="button" onclick="openShmsDrawer('pimifoTriageDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                    {{ $sw ? 'Triage & Clearance' : 'Triage & Clearance' }}
                </button>
                <button type="button" onclick="openShmsDrawer('pimifoSafetyMseDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                    MSE &amp; Safety Plan
                </button>
                <button type="button" onclick="openShmsDrawer('pimifoPsychosocialDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                    {{ $sw ? 'Tathmini ya Uraibu' : 'Psychosocial' }}
                </button>
                <button type="button" onclick="openShmsDrawer('pimifoScoreDrawer')" class="px-2.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                    + {{ $sw ? 'Kipimo' : 'Log Score' }}
                </button>
            </div>
        @endif
    </div>

    {{-- 4 Compact Clinical Status Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Medical Clearance</div>
            <div class="mt-1 font-bold text-slate-900">{{ $assessment ? $assessment->clearanceLabel($locale) : 'Pending' }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $assessment?->clearer?->name ?? 'Awaiting MO' }}</div>
        </div>

        <div class="p-3 rounded-xl border {{ $assessment?->isHighWithdrawalRisk() ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-slate-50/70' }}">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Withdrawal &amp; BMI</div>
            <div class="mt-1 font-bold {{ $assessment?->isHighWithdrawalRisk() ? 'text-amber-800' : 'text-slate-900' }}">
                {{ strtoupper($assessment?->withdrawal_risk_level ?? 'LOW') }} RISK
            </div>
            <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                BMI: {{ $assessment?->bmi ?? '—' }} &bull; SpO2: {{ $assessment?->spo2 ? $assessment->spo2.'%' : '—' }}
            </div>
        </div>

        <div class="p-3 rounded-xl border {{ $assessment?->isHighSuicideRisk() ? 'border-red-300 bg-red-50/80' : 'border-slate-200 bg-slate-50/70' }}">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Suicide &amp; Safety</div>
            <div class="mt-1 font-bold {{ $assessment?->isHighSuicideRisk() ? 'text-red-700' : 'text-slate-900' }}">
                {{ strtoupper(str_replace('_', ' ', $assessment?->suicide_risk_level ?? 'NONE')) }}
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">
                {{ !empty($safety) ? 'Safety Plan Active' : 'No safety plan' }}
            </div>
        </div>

        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Readiness &amp; Referral</div>
            <div class="mt-1 font-bold text-slate-900">{{ ucfirst(str_replace('_', ' ', $assessment?->readiness_stage ?? 'Not assessed')) }}</div>
            <div class="text-[11px] text-teal-700 font-medium mt-0.5">
                Ref: {{ ucfirst(str_replace('_', ' ', $assessment?->specialist_referral ?? 'None')) }}
            </div>
        </div>
    </div>

    {{-- Urgent Safety Plan Box (Section I) --}}
    @if(!empty($safety) || $assessment?->isHighSuicideRisk())
        <div class="p-3.5 rounded-xl border {{ $assessment?->isHighSuicideRisk() ? 'border-red-300 bg-red-50/60' : 'border-amber-200 bg-amber-50/40' }} text-xs space-y-2">
            <div class="font-bold {{ $assessment?->isHighSuicideRisk() ? 'text-red-800' : 'text-amber-900' }}">
                &#9888; Suicide &amp; Safety Protection Plan
            </div>
            <div class="grid sm:grid-cols-3 gap-2.5 text-slate-700">
                <div><span class="font-semibold">Warning Signs:</span> {{ $safety['warning_signs'] ?? '—' }}</div>
                <div><span class="font-semibold">Coping / Support:</span> {{ $safety['coping_strategies'] ?? '—' }} {{ !empty($safety['support_contacts']) ? '('.$safety['support_contacts'].')' : '' }}</div>
                <div><span class="font-semibold">Safety &amp; Emergency:</span> {{ $safety['safety_actions'] ?? '—' }} {{ !empty($safety['emergency_referral']) ? '• '.$safety['emergency_referral'] : '' }}</div>
            </div>
        </div>
    @endif

    {{-- Section O: Standardized Screening Tools Table --}}
    <div class="border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-800">Standardized Screening Scores (AUDIT, ASSIST, PHQ-9, GAD-7, CIWA-Ar, COWS)</span>
            <span class="font-mono text-[11px] text-slate-400">{{ $client->screeningScores->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-white border-b border-slate-100 uppercase text-[10.5px] text-slate-500">
                    <tr>
                        <th class="px-4 py-2">Tool</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Score</th>
                        <th class="px-3 py-2">Interpretation</th>
                        <th class="px-3 py-2">Action</th>
                        <th class="px-4 py-2 text-right">Clinician</th>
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
                        <tr><td colspan="6" class="px-4 py-5 text-center text-slate-400">No screening tool scores logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2-Column Clinical Snapshot: MSE vs Psychosocial / Triggers --}}
    <div class="grid lg:grid-cols-2 gap-4 text-xs">
        <div class="p-4 rounded-xl border border-slate-200 space-y-2.5">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-1.5">Mental Status Examination (MSE) &amp; Mental Health</div>
            @if(!empty($assessment?->mental_health_flags))
                <div class="flex flex-wrap gap-1">
                    @foreach($assessment->mental_health_flags as $mFlag)
                        <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-800 border border-purple-200 text-[11px] font-semibold">{{ ucfirst(str_replace('_', ' ', $mFlag)) }}</span>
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
                <div class="pt-1 text-slate-600"><strong>Notes:</strong> {{ $assessment->mse_clinician_notes }}</div>
            @endif
        </div>

        <div class="p-4 rounded-xl border border-slate-200 space-y-3">
            <div class="font-bold text-slate-900 border-b border-slate-100 pb-1.5">Addiction Drivers, Trauma, Social &amp; Impression</div>
            <div class="space-y-1.5 text-slate-700">
                <div><span class="text-slate-400">Presenting Problem:</span> <span class="font-medium">{{ $assessment?->presenting_problem ?: '—' }}</span></div>
                <div><span class="text-slate-400">Behavioural Addictions:</span> <span class="font-medium">{{ !empty($assessment?->behavioural_addictions) ? implode(', ', $assessment->behavioural_addictions) : 'None flagged' }}</span></div>
                <div><span class="text-slate-400">Withdrawal Symptoms:</span> <span class="font-medium">{{ !empty($assessment?->withdrawal_symptoms) ? implode(', ', $assessment->withdrawal_symptoms) : 'None flagged' }}</span></div>
                <div><span class="text-slate-400">Trauma Flags:</span> <span class="font-medium">{{ !empty($assessment?->trauma_flags) ? implode(', ', $assessment->trauma_flags) : 'None flagged' }}</span></div>
                <div><span class="text-slate-400">Relapse Triggers:</span> <span class="font-medium">{{ !empty($assessment?->relapse_triggers) ? implode(', ', $assessment->relapse_triggers) : '—' }}</span></div>
                <div><span class="text-slate-400">Family Therapy Contact:</span> <span class="font-medium">{{ $assessment?->family_therapy_contact ?: '—' }}</span></div>
                <div><span class="text-slate-400">Social / Rehab Needs:</span> <span class="font-medium">{{ !empty($assessment?->social_needs) ? implode(', ', $assessment->social_needs) : '—' }}</span></div>
            </div>
            @if($assessment?->clinical_impression || $assessment?->medical_officer_comments)
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                    @if($assessment->clinical_impression)<div><strong>Clinical Impression:</strong> {{ $assessment->clinical_impression }}</div>@endif
                    @if($assessment->medical_officer_comments)<div><strong>MO Notes:</strong> {{ $assessment->medical_officer_comments }}</div>@endif
                </div>
            @endif
        </div>
    </div>
</div>

@if($canAssess)
    {{-- DRAWER 1: MEDICAL TRIAGE, WITHDRAWAL & CLEARANCE (Sections E, F, R) --}}
    <div id="pimifoTriageDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('pimifoTriageDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Medical Triage, Withdrawal &amp; Clearance</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoTriageDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.assessment.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="section_group" value="triage">
                <input type="hidden" name="withdrawal_symptoms_present" value="1">

                <div class="grid grid-cols-4 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Height (cm)</label>
                        <input type="number" step="0.1" name="height_cm" value="{{ $assessment?->height_cm }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Weight (kg)</label>
                        <input type="number" step="0.1" name="weight_kg" value="{{ $assessment?->weight_kg }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">SpO2 (%)</label>
                        <input type="number" name="spo2" value="{{ $assessment?->spo2 }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Resp Rate</label>
                        <input type="number" name="respiratory_rate" value="{{ $assessment?->respiratory_rate }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Withdrawal Symptoms (PIMIFO Section E)</label>
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach(['Tremors', 'Sweating', 'Insomnia', 'Anxiety', 'Anger', 'Nausea', 'Vomiting', 'Body Pain', 'Seizures', 'Confusion', 'Hallucinations', 'Severe Cravings'] as $ws)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="withdrawal_symptoms[]" value="{{ $ws }}" @checked(in_array($ws, $assessment?->withdrawal_symptoms ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $ws }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Withdrawal Risk Level</label>
                        <select name="withdrawal_risk_level" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-semibold">
                            @foreach(['low' => 'Low', 'moderate' => 'Moderate', 'high' => 'High (Monitor Detox)', 'severe' => 'Severe (Medical Detox)'] as $wKey => $wLbl)
                                <option value="{{ $wKey }}" @selected(($assessment?->withdrawal_risk_level ?? 'low') === $wKey)>{{ $wLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5 pt-4">
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="severe_withdrawal_history" value="1" @checked($assessment?->severe_withdrawal_history)> Prior Severe Withdrawal</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="overdose_history" value="1" @checked($assessment?->overdose_history)> Prior Overdose History</label>
                        <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="needle_sharing_history" value="1" @checked($assessment?->needle_sharing_history)> Needle Sharing History</label>
                    </div>
                </div>

                @if($canClear)
                    <div class="pt-3 border-t border-slate-200 space-y-2.5">
                        <label class="block font-bold text-slate-900">Medical Officer Clearance Decision (Section R)</label>
                        <select name="medical_clearance_decision" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                            <option value="pending" @selected(($assessment?->medical_clearance_decision ?? 'pending') === 'pending')>Pending Clearance</option>
                            <option value="cleared" @selected($assessment?->medical_clearance_decision === 'cleared')>Cleared for Planned Program</option>
                            <option value="detox_supervision" @selected($assessment?->medical_clearance_decision === 'detox_supervision')>Requires Supervised Medical Detox</option>
                            <option value="special_observation" @selected($assessment?->medical_clearance_decision === 'special_observation')>Special Observation Before Admission</option>
                            <option value="hospital_referral" @selected($assessment?->medical_clearance_decision === 'hospital_referral')>Urgent Hospital Referral</option>
                            <option value="further_assessment" @selected($assessment?->medical_clearance_decision === 'further_assessment')>Further Assessment Needed</option>
                        </select>
                        <textarea name="medical_officer_comments" rows="2" placeholder="Medical Officer clinical remarks..." class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ $assessment?->medical_officer_comments }}</textarea>
                    </div>
                @endif

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoTriageDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save Triage</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 2: MSE & SUICIDE SAFETY PLAN (Sections G, H, I) --}}
    <div id="pimifoSafetyMseDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('pimifoSafetyMseDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Mental Health, MSE &amp; Suicide Safety Plan</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoSafetyMseDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.assessment.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="section_group" value="mental_safety">
                <input type="hidden" name="mental_section" value="1">

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Mental Health Flags (Section G)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                        @foreach(['Depression', 'Anxiety', 'Stress', 'Trauma', 'Insomnia', 'Uncontrolled Anger', 'Hallucinations', 'Self-Harm Thoughts', 'Suicidal Ideation', 'Psychiatric History'] as $mf)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="mental_health_flags[]" value="{{ $mf }}" @checked(in_array($mf, $assessment?->mental_health_flags ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $mf }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-3">
                    <label class="block font-semibold text-slate-700 mb-1.5">Mental Status Examination — MSE (Section H)</label>
                    <div class="grid sm:grid-cols-3 gap-2">
                        @foreach($mseFields as $mKey => $mLbl)
                            <div>
                                <label class="block text-[11px] text-slate-500 mb-0.5">{{ $mLbl }}</label>
                                <input type="text" name="mse_profile[{{ $mKey }}]" value="{{ $mse[$mKey] ?? '' }}" placeholder="Normal / Intact" class="w-full rounded border border-slate-300 px-2 py-1.5">
                            </div>
                        @endforeach
                    </div>
                    <input type="text" name="mse_clinician_notes" value="{{ $assessment?->mse_clinician_notes }}" placeholder="MSE clinician remarks..." class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>

                <div class="border-t border-slate-200 pt-3 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-red-800">Suicide &amp; Safety Risk (Section I)</label>
                        <select name="suicide_risk_level" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white font-bold">
                            <option value="none" @selected(($assessment?->suicide_risk_level ?? 'none') === 'none')>No Risk Identified</option>
                            <option value="monitor" @selected($assessment?->suicide_risk_level === 'monitor')>Moderate — Monitor Closely</option>
                            <option value="high_urgent" @selected($assessment?->suicide_risk_level === 'high_urgent')>HIGH RISK — Urgent Safety Action</option>
                            <option value="incomplete" @selected($assessment?->suicide_risk_level === 'incomplete')>Assessment Incomplete</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-4">
                        <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="suicide_ideation_now" value="1" @checked($assessment?->suicide_ideation_now)> Active Ideation</label>
                        <label class="flex items-center gap-1.5 cursor-pointer font-semibold text-red-700"><input type="checkbox" name="suicide_plan_now" value="1" @checked($assessment?->suicide_plan_now)> Specific Plan</label>
                        <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="past_suicide_attempt" value="1" @checked($assessment?->past_suicide_attempt)> Prior Attempt</label>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-2">
                        <input type="text" name="safety_plan[warning_signs]" value="{{ $safety['warning_signs'] ?? '' }}" placeholder="1. Warning signs..." class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[coping_strategies]" value="{{ $safety['coping_strategies'] ?? '' }}" placeholder="2. Coping / calming strategies..." class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[support_contacts]" value="{{ $safety['support_contacts'] ?? '' }}" placeholder="3. Key support contacts..." class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[safety_actions]" value="{{ $safety['safety_actions'] ?? '' }}" placeholder="4. Environmental safety steps..." class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="safety_plan[emergency_referral]" value="{{ $safety['emergency_referral'] ?? '' }}" placeholder="5. Emergency referral protocol..." class="sm:col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoSafetyMseDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save MSE &amp; Safety</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 3: PSYCHOSOCIAL, BEHAVIOURAL ADDICTION, TRAUMA & TRIGGERS (Sections B, D, J-M, P, Q, V) --}}
    <div id="pimifoPsychosocialDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('pimifoPsychosocialDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Psychosocial, Behavioural, Trauma &amp; Triggers</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoPsychosocialDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.assessment.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="section_group" value="psychosocial">
                <input type="hidden" name="behavioural_section" value="1">
                <input type="hidden" name="psychosocial_section" value="1">

                <div class="grid sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Referred By</label>
                        <select name="referred_by" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach(['Self', 'Family', 'Employer', 'Friend', 'Institution'] as $rb)
                                <option value="{{ $rb }}" @selected($assessment?->referred_by === $rb)>{{ $rb }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Addiction Insight</label>
                        <select name="insight_level" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            <option value="yes" @selected($assessment?->insight_level === 'yes')>Yes — Full Insight</option>
                            <option value="partial" @selected($assessment?->insight_level === 'partial')>Partial</option>
                            <option value="no" @selected($assessment?->insight_level === 'no')>Denial / None</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Readiness Stage</label>
                        <select name="readiness_stage" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach(['no_readiness' => 'Pre-Contemplation', 'acknowledges' => 'Acknowledges Issue', 'contemplation' => 'Considering Change', 'ready' => 'Ready to Start', 'action_started' => 'Action Started'] as $rk => $rl)
                                <option value="{{ $rk }}" @selected($assessment?->readiness_stage === $rk)>{{ $rl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Main Presenting Problem</label>
                    <input type="text" name="presenting_problem" value="{{ $assessment?->presenting_problem }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Behavioural Addictions (Section D)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        @foreach(['Gambling / Betting', 'Gaming', 'Social Media', 'Pornography', 'Compulsive Sex', 'Overspending', 'Binge Eating'] as $ba)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="behavioural_addictions[]" value="{{ $ba }}" @checked(in_array($ba, $assessment?->behavioural_addictions ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $ba }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Trauma History (Section J)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                        @foreach(['Physical Abuse', 'Emotional Abuse', 'Sexual Abuse', 'Major Bereavement', 'Family Conflict', 'Unresolved Trauma'] as $tf)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="trauma_flags[]" value="{{ $tf }}" @checked(in_array($tf, $assessment?->trauma_flags ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $tf }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Relapse Triggers (Section M)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-1.5">
                        @foreach(['Stress', 'Sadness', 'Anger', 'Loneliness', 'Peers', 'Family Conflict', 'Cash', 'Old Environment', 'Joblessness', 'Insomnia'] as $rt)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="relapse_triggers[]" value="{{ $rt }}" @checked(in_array($rt, $assessment?->relapse_triggers ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $rt }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Family Therapy Participant</label>
                        <input type="text" name="family_therapy_contact" value="{{ $assessment?->family_therapy_contact }}" placeholder="Name & relation" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Specialist Referral (Section Q)</label>
                        <select name="specialist_referral" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach(['none' => 'None Currently', 'medical_officer' => 'Medical Officer', 'clinical_psychologist' => 'Clinical Psychologist', 'psychiatrist' => 'Psychiatrist', 'hospital' => 'External Hospital'] as $sk => $sl)
                                <option value="{{ $sk }}" @selected($assessment?->specialist_referral === $sk)>{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Social &amp; Rehab Needs (Section L)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        @foreach(['Job Counselling', 'Social Support', 'Family Counselling', 'Life Skills'] as $sn)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="social_needs[]" value="{{ $sn }}" @checked(in_array($sn, $assessment?->social_needs ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $sn }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Clinical Impression &amp; Professional Summary (Section Q)</label>
                    <textarea name="clinical_impression" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">{{ $assessment?->clinical_impression }}</textarea>
                </div>

                <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                    <input type="checkbox" name="consent_confirmed" value="1" @checked($assessment?->consent_confirmed) class="rounded text-[#0D9488]">
                    <span>Client Assessment Declaration &amp; Confidentiality Limits Confirmed (Section V)</span>
                </label>

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoPsychosocialDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save Assessment</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 4: LOG STANDARDIZED SCREENING SCORE (Section O) --}}
    <div id="pimifoScoreDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('pimifoScoreDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Log Standardized Screening Tool</h2>
                <button type="button" onclick="closeShmsDrawer('pimifoScoreDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.scores.store', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tool *</label>
                    <select name="tool_code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                        @foreach(\App\Models\ClientScreeningScore::TOOLS as $tCode => $tName)
                            <option value="{{ $tCode }}">{{ $tName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Date *</label>
                        <input type="date" name="screened_at" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Score / Result *</label>
                        <input type="text" name="score" required placeholder="e.g. 22 / 40" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Clinical Interpretation</label>
                    <input type="text" name="interpretation" placeholder="e.g. High alcohol dependence" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Recommended Action</label>
                    <input type="text" name="action_plan" placeholder="e.g. Initiate CIWA-Ar monitoring q4h" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('pimifoScoreDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save Score</button>
                </div>
            </form>
        </div>
    </div>
@endif
