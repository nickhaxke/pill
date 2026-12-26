@php
    $plan = $client->latestTreatmentPlan;
    $canEditItp = $canEditItp ?? false;
    $myApprovalSlot = $myItpApprovalSlot ?? null;
    $isPureDoctor = ($canAccessDoctorWorkspace ?? false)
        && ! ($canAccessPsychOrCounselling ?? false)
        && ! ($canManageAdmissions ?? false);
    $isPureNurse = ($canAccessNurseWorkspace ?? false)
        && ! ($canAccessPsychOrCounselling ?? false)
        && ! ($canManageAdmissions ?? false);
    $canAuthorItp = $canEditItp && ! $isPureDoctor && ! $isPureNurse;
    $domainGoals = $plan?->domain_goals ?? [];
    $outcomes = $plan?->outcome_measurements ?? [];
    $discharge = $plan?->discharge_plan ?? [];
    $approvals = $plan?->approvals ?? [];
    $serviceLabels = [
        'Medical Assessment' => __('shms.srv_medical_assessment'),
        'Detoxification' => __('shms.srv_detoxification'),
        'Motivational Interviewing' => __('shms.srv_motivational'),
        'Individual Counselling' => __('shms.srv_individual_counselling'),
        'CBT' => __('shms.srv_cbt'),
        'Group Therapy' => __('shms.srv_group_therapy'),
        'Family Therapy' => __('shms.srv_family_therapy'),
        'NA/AA 12 Steps' => __('shms.srv_naaa'),
        'Relapse Prevention' => __('shms.srv_relapse_prevention'),
        'Life Skills' => __('shms.srv_life_skills'),
        'Psychiatric Care' => __('shms.srv_psychiatric_care'),
        'Aftercare' => __('shms.srv_aftercare'),
    ];
    $domainLabels = [];
    foreach (\App\Models\TreatmentPlan::DOMAINS as $dKey => $dLabel) {
        $domainLabels[$dKey] = __('shms.domain_' . $dKey);
    }
    $outcomeLabels = [];
    foreach (\App\Models\TreatmentPlan::OUTCOME_DOMAINS as $oKey => $oLabel) {
        $outcomeLabels[$oKey] = __('shms.outcome_' . $oKey);
    }
    $approvalLabels = [];
    foreach (\App\Models\TreatmentPlan::APPROVAL_SLOTS as $slotKey => $slotLabel) {
        $approvalLabels[$slotKey] = __('shms.approval_' . $slotKey);
    }
    $departureLabels = [
        'Completed Program' => __('shms.dep_completed'),
        'Referred to Facility' => __('shms.dep_referred'),
        'Left Against Advice' => __('shms.dep_against_advice'),
        'Other' => __('shms.dep_other'),
    ];
    $dischargeFields = [
        'exit_condition' => __('shms.itp_f_exit_condition'),
        'goals_achieved' => __('shms.itp_f_goals_achieved'),
        'remaining_challenges' => __('shms.itp_f_remaining'),
        'na_aa_plan' => __('shms.itp_f_naaa_plan'),
        'followup_schedule' => __('shms.itp_f_followup'),
        'support_network' => __('shms.itp_f_support'),
        'relapse_prevention_plan' => __('shms.itp_f_relapse'),
    ];
@endphp

<div class="space-y-4">
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="text-sm font-bold text-slate-900">{{ __('shms.itp_title') }}</div>
        @if($canAuthorItp || $myApprovalSlot)
            <div class="flex flex-wrap gap-1.5">
                @if($canAuthorItp)
                    <button type="button" onclick="openShmsDrawer('itpPlanDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ __('shms.itp_edit') }}
                    </button>
                    <button type="button" onclick="openShmsDrawer('itpOutcomesDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ __('shms.itp_outcomes_btn') }}
                    </button>
                    <button type="button" onclick="openShmsDrawer('itpDischargeDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ __('shms.itp_discharge_btn') }}
                    </button>
                @endif
                @if($myApprovalSlot)
                    <form method="POST" action="{{ route('clients.pimifo.approve', $client) }}" class="inline">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                            &#10003; {{ __('shms.itp_sign_approval') }}
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    {{-- Section W: 5-Role Multi-Disciplinary Sign-Off Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
        @foreach(\App\Models\TreatmentPlan::APPROVAL_SLOTS as $slotKey => $slotLabel)
            @php $sig = $approvals[$slotKey] ?? null; @endphp
            <div class="p-2.5 rounded-xl border {{ $sig ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/60' }}">
                <div class="text-[10.5px] font-bold uppercase {{ $sig ? 'text-emerald-700' : 'text-slate-400' }}">{{ $approvalLabels[$slotKey] ?? $slotLabel }}</div>
                @if($sig)
                    <div class="font-semibold text-slate-900 truncate mt-0.5">&#10003; {{ $sig['name'] }}</div>
                    <div class="font-mono text-[10px] text-slate-500">{{ $sig['signed_at'] }}</div>
                @else
                    <div class="text-[11px] text-slate-400 mt-1">{{ __('shms.itp_pending_signoff') }}</div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Section S: 6-Domain Individual Treatment Plan Table --}}
    <div class="border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-slate-800">{{ __('shms.itp_section_s') }}</span>
            <span class="font-mono text-[11px] text-slate-500">
                {{ __('shms.itp_duration') }}: {{ $plan?->recommended_duration ?? '—' }}
                @if($plan?->review_date) &bull; {{ __('shms.itp_review') }}: {{ $plan->review_date->format('d M Y') }} @endif
            </span>
        </div>
        @if(!empty($plan?->services_selected))
            <div class="px-4 py-2 bg-white border-b border-slate-100 flex flex-wrap gap-1.5">
                @foreach($plan->services_selected as $srv)
                    <span class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] border border-teal-200 text-[11px] font-semibold">{{ $serviceLabels[$srv] ?? $srv }}</span>
                @endforeach
            </div>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.itp_section_s') }}</caption>
                <thead class="bg-white border-b border-slate-100 uppercase text-[10.5px] text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-2 w-48">{{ __('shms.itp_col_domain') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('shms.itp_col_goal') }}</th>
                        <th scope="col" class="px-4 py-2">{{ __('shms.itp_col_interventions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach(\App\Models\TreatmentPlan::DOMAINS as $dKey => $dLabel)
                        <tr>
                            <td class="px-4 py-2 font-semibold text-slate-900">{{ $domainLabels[$dKey] ?? $dLabel }}</td>
                            <td class="px-3 py-2 text-slate-700">{{ $domainGoals[$dKey]['goal'] ?? '—' }}</td>
                            <td class="px-4 py-2 text-slate-600">{{ $domainGoals[$dKey]['strategy'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Section T: Baseline -> Review -> Discharge Outcome Measurement --}}
    <div class="border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-800">{{ __('shms.itp_progress_title') }}</span>
            @if($plan?->outcome_clinician_notes)
                <span class="text-slate-500 truncate max-w-xs">{{ $plan->outcome_clinician_notes }}</span>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.itp_progress_title') }}</caption>
                <thead class="bg-white border-b border-slate-100 uppercase text-[10.5px] text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-2">{{ __('shms.itp_col_indicator') }}</th>
                        <th scope="col" class="px-3 py-2 text-center">{{ __('shms.itp_col_baseline') }}</th>
                        <th scope="col" class="px-3 py-2 text-center">{{ __('shms.itp_col_review') }}</th>
                        <th scope="col" class="px-4 py-2 text-center">{{ __('shms.itp_col_discharge') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach(\App\Models\TreatmentPlan::OUTCOME_DOMAINS as $oKey => $oLabel)
                        <tr>
                            <td class="px-4 py-2 font-medium text-slate-800">{{ $outcomeLabels[$oKey] ?? $oLabel }}</td>
                            <td class="px-3 py-2 text-center font-mono font-semibold text-slate-600">{{ $outcomes[$oKey]['baseline'] ?? '—' }}</td>
                            <td class="px-3 py-2 text-center font-mono font-semibold text-teal-700">{{ $outcomes[$oKey]['review'] ?? '—' }}</td>
                            <td class="px-4 py-2 text-center font-mono font-bold text-emerald-700">{{ $outcomes[$oKey]['discharge'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Section U: Discharge & Aftercare Plan --}}
    <div class="p-4 rounded-xl border border-slate-200 text-xs space-y-2">
        <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
            <span class="font-bold text-slate-900">{{ __('shms.itp_discharge_title') }}</span>
            @if(!empty($discharge['departure_reason']))
                <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700">{{ $departureLabels[$discharge['departure_reason']] ?? $discharge['departure_reason'] }}</span>
            @endif
        </div>
        <div class="grid sm:grid-cols-2 gap-x-6 gap-y-1.5 text-slate-700">
            <div><span class="text-slate-400">{{ __('shms.itp_planned_exit') }}:</span> <span class="font-mono font-semibold">{{ $discharge['planned_exit_date'] ?? '—' }}</span></div>
            <div><span class="text-slate-400">{{ __('shms.itp_condition_exit') }}:</span> <span class="font-medium">{{ $discharge['exit_condition'] ?? '—' }}</span></div>
            <div><span class="text-slate-400">{{ __('shms.itp_goals_achieved') }}:</span> <span class="font-medium">{{ $discharge['goals_achieved'] ?? '—' }}</span></div>
            <div><span class="text-slate-400">{{ __('shms.itp_remaining_challenges') }}:</span> <span class="font-medium">{{ $discharge['remaining_challenges'] ?? '—' }}</span></div>
            <div><span class="text-slate-400">{{ __('shms.itp_naaa_continuity') }}:</span> <span class="font-medium">{{ $discharge['na_aa_plan'] ?? '—' }}</span></div>
            <div><span class="text-slate-400">{{ __('shms.itp_followup_schedule') }}:</span> <span class="font-medium">{{ $discharge['followup_schedule'] ?? '—' }}</span></div>
            <div><span class="text-slate-400">{{ __('shms.itp_support_contacts') }}:</span> <span class="font-medium">{{ $discharge['support_network'] ?? '—' }}</span></div>
            <div><span class="text-slate-400">{{ __('shms.itp_relapse_prevention') }}:</span> <span class="font-medium">{{ $discharge['relapse_prevention_plan'] ?? '—' }}</span></div>
        </div>
    </div>
</div>

@if($canAuthorItp)
    {{-- DRAWER 1: 6-DOMAIN ITP (Section S) --}}
    <div id="itpPlanDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="itpPlanDrawer-title">
        <div onclick="closeShmsDrawer('itpPlanDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="itpPlanDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.itp_plan_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('itpPlanDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.itp.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="plan_section" value="itp">
                <input type="hidden" name="services_present" value="1">

                <div class="grid sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.itp_recommended_duration') }}</label>
                        <input type="text" name="recommended_duration" value="{{ $plan?->recommended_duration ?? '6 Months' }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.itp_start_date') }}</label>
                        <input type="date" name="start_date" value="{{ $plan?->start_date?->format('Y-m-d') ?? today()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.itp_next_review') }}</label>
                        <input type="date" name="review_date" value="{{ $plan?->review_date?->format('Y-m-d') ?? today()->addDays(30)->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.itp_selected_services') }}</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                        @foreach($serviceLabels as $srv => $srvLabel)
                            <label class="flex items-center gap-1.5 p-1.5 rounded border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="services_selected[]" value="{{ $srv }}" @checked(in_array($srv, $plan?->services_selected ?? [], true)) class="rounded text-[#0D9488]">
                                <span class="truncate">{{ $srvLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-2.5">
                    @foreach(\App\Models\TreatmentPlan::DOMAINS as $dKey => $dLabel)
                        <div class="p-2.5 rounded-lg border border-slate-200 bg-slate-50/60 space-y-1.5">
                            <div class="font-bold text-slate-800">{{ $domainLabels[$dKey] ?? $dLabel }}</div>
                            <div class="grid sm:grid-cols-2 gap-2">
                                <input type="text" name="domain_goals[{{ $dKey }}][goal]" value="{{ $domainGoals[$dKey]['goal'] ?? '' }}" placeholder="{{ __('shms.itp_goal_ph') }}" class="rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                                <input type="text" name="domain_goals[{{ $dKey }}][strategy]" value="{{ $domainGoals[$dKey]['strategy'] ?? '' }}" placeholder="{{ __('shms.itp_strategy_ph') }}" class="rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('itpPlanDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.itp_save') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 2: OUTCOME MEASUREMENTS (Section T) --}}
    <div id="itpOutcomesDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="itpOutcomesDrawer-title">
        <div onclick="closeShmsDrawer('itpOutcomesDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="itpOutcomesDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.itp_outcomes_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('itpOutcomesDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.itp.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                @csrf
                <input type="hidden" name="plan_section" value="outcomes">

                @foreach(\App\Models\TreatmentPlan::OUTCOME_DOMAINS as $oKey => $oLabel)
                    <div class="grid grid-cols-12 gap-2 items-center border-b border-slate-100 pb-2">
                        <span class="col-span-6 font-semibold text-slate-800">{{ $outcomeLabels[$oKey] ?? $oLabel }}</span>
                        <input type="text" name="outcome_measurements[{{ $oKey }}][baseline]" value="{{ $outcomes[$oKey]['baseline'] ?? '' }}" placeholder="{{ __('shms.itp_base_ph') }}" class="col-span-2 rounded border border-slate-300 px-2 py-1 text-center font-mono">
                        <input type="text" name="outcome_measurements[{{ $oKey }}][review]" value="{{ $outcomes[$oKey]['review'] ?? '' }}" placeholder="{{ __('shms.itp_rev_ph') }}" class="col-span-2 rounded border border-slate-300 px-2 py-1 text-center font-mono">
                        <input type="text" name="outcome_measurements[{{ $oKey }}][discharge]" value="{{ $outcomes[$oKey]['discharge'] ?? '' }}" placeholder="{{ __('shms.itp_exit_ph') }}" class="col-span-2 rounded border border-slate-300 px-2 py-1 text-center font-mono">
                    </div>
                @endforeach

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.itp_clinician_summary') }}</label>
                    <input type="text" name="outcome_clinician_notes" value="{{ $plan?->outcome_clinician_notes }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('itpOutcomesDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.itp_save_outcomes') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- DRAWER 3: DISCHARGE & AFTERCARE PLAN (Section U) --}}
    <div id="itpDischargeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="itpDischargeDrawer-title">
        <div onclick="closeShmsDrawer('itpDischargeDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="itpDischargeDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.itp_discharge_drawer_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('itpDischargeDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('clients.pimifo.itp.save', $client) }}" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                @csrf
                <input type="hidden" name="plan_section" value="discharge">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.itp_planned_exit') }}</label>
                        <input type="date" name="discharge_plan[planned_exit_date]" value="{{ $discharge['planned_exit_date'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.itp_reason_departure') }}</label>
                        <select name="discharge_plan[departure_reason]" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                            @foreach($departureLabels as $drOpt => $drLabel)
                                <option value="{{ $drOpt }}" @selected(($discharge['departure_reason'] ?? '') === $drOpt)>{{ $drLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @foreach($dischargeFields as $fKey => $fLbl)
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $fLbl }}</label>
                        <input type="text" name="discharge_plan[{{ $fKey }}]" value="{{ $discharge[$fKey] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
                    </div>
                @endforeach

                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('itpDischargeDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.itp_save_discharge') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif
