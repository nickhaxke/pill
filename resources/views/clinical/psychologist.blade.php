@extends('layouts.app')

@section('title', ($isCounsellor ? __('shms.nav_counsellor') : __('shms.nav_psychologist')) . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canConfidential = $canConfidential ?? false;
    $isCounsellor = $isCounsellor ?? (! $canConfidential);
    $lockIcon = '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>';
    $riskLabels = ['low' => __('shms.risk_low'), 'medium' => __('shms.risk_medium'), 'high' => __('shms.risk_high')];
    $riskTones = [
        'low' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'medium' => 'bg-amber-50 text-amber-800 border-amber-200',
        'high' => 'bg-red-50 text-[#DC2626] border-red-200',
    ];
    $modeLabels = ['individual' => __('shms.mode_individual'), 'group' => __('shms.mode_group'), 'family' => __('shms.mode_family')];
    $currentCentreName = $accessibleCentres->firstWhere('id', $centreId)?->name ?? 'Assigned Centre';

    $effectiveView = $viewMode ?? 'attention';
    $tableAdmissions = match ($effectiveView) {
        'risk' => $highRiskAdmissions,
        'all' => $activeAdmissionsPaginated,
        default => $attentionAdmissions->take(30),
    };
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    {{-- Page Header: Clean, Enterprise, Zero Split-Pane --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-xl font-bold text-[#0F172A]">{{ $isCounsellor ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-semibold">
                {{ $currentCentreName }}
            </span>
            @if($highRiskAdmissions->isNotEmpty())
                <span class="px-2.5 py-0.5 rounded-full bg-red-50 border border-red-200 text-[#DC2626] text-[11px] font-bold">
                    {{ $highRiskAdmissions->count() }} {{ __('shms.psych_high_risk') }}
                </span>
            @endif
        </div>

        <form method="GET" action="{{ route('clinical.psychologist') }}" class="flex flex-wrap items-center gap-2 text-xs">
            @if($effectiveView !== 'attention')<input type="hidden" name="view" value="{{ $effectiveView }}">@endif
            @if($accessibleCentres->count() > 1)
                <select name="centre_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
            @else
                <input type="hidden" name="centre_id" value="{{ $centreId }}">
            @endif
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ $sw ? 'Tafuta jina au namba...' : 'Search resident or ID...' }}"
                   class="w-56 sm:w-64 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs focus:border-[#0D9488] outline-none">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                {{ $sw ? 'Tafuta' : 'Search' }}
            </button>
            @if($search !== '')
                <a href="{{ route('clinical.psychologist', array_filter(['centre_id' => $centreId, 'view' => $effectiveView === 'attention' ? null : $effectiveView])) }}"
                   class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-600 font-semibold">
                    {{ $sw ? 'Futa' : 'Reset' }}
                </a>
            @endif
        </form>
    </div>

    {{-- Focused Single-Client Session Card (Rendered ONLY when explicitly opened via ?client_id= deep link) --}}
    @if(($explicitClientSelected ?? false) && $selectedClient && $selectedAdmission)
        <div class="bg-white border border-teal-200 rounded-2xl shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 bg-teal-50/50 border-b border-teal-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-bold text-[#0F172A]">{{ $selectedClient->displayName() }}</h2>
                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">{{ $selectedClient->client_code }}</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $selectedClient->substancesSummary() ?: 'Therapy & Recovery Session History' }}</p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <button type="button" onclick="openPsychLogDrawer({{ $selectedAdmission->id }}, @js($selectedClient->displayName()))"
                            class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                        + {{ __('shms.log_session') }}
                    </button>
                    <a href="{{ route('clients.show', ['client' => $selectedClient->id, 'tab' => 'psychology']) }}"
                       class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold">
                        Open Full Patient Chart &rarr;
                    </a>
                </div>
            </div>
            <div class="p-4 space-y-2.5 text-xs">
                @forelse($selectedClient->therapySessions as $ts)
                    <div class="p-3 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $ts->session_date->format('d M Y') }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10.5px]">{{ $modeLabels[$ts->mode] ?? ucfirst((string) $ts->mode) }}</span>
                                <span class="px-2 py-0.5 rounded border font-bold text-[10.5px] {{ $riskTones[$ts->relapse_risk] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ __('shms.relapse_risk') }}: {{ $riskLabels[$ts->relapse_risk] ?? ucfirst((string) $ts->relapse_risk) }}
                                </span>
                            </div>
                            <span class="font-mono font-semibold text-[#0F766E]">{{ __('shms.progress_score') }} {{ $ts->progress_score }}/5 &middot; {{ $ts->psychologist?->name }}</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200 text-emerald-900">
                            <strong>{{ __('shms.parent_safe_summary') }}:</strong> {{ $ts->parent_safe_summary }}
                        </div>
                        @if($canConfidential && trim((string) $ts->confidential_clinical_notes) !== '')
                            <div class="p-2.5 rounded-lg bg-slate-100 border border-slate-300 text-slate-800 flex items-start gap-2">
                                {!! $lockIcon !!}
                                <div>
                                    <strong>{{ __('shms.confidential_note') }}:</strong> {{ $ts->confidential_clinical_notes }}
                                </div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-4 text-center text-slate-500">{{ __('shms.therapy_no_sessions') }}</div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Clean 3-View Navigation Strip (Same Enterprise Architecture as Doctor & Nurse!) --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        @php
            $views = [
                'attention' => ['label' => $sw ? 'Wanaohitaji Ufuatiliaji' : 'Needs Attention', 'count' => $attentionAdmissions->count(), 'tone' => 'teal'],
                'risk' => ['label' => $sw ? 'Hatari ya Juu' : 'High Risk Watchlist', 'count' => $highRiskAdmissions->count(), 'tone' => 'red'],
                'all' => ['label' => $sw ? 'Wakazi Wote' : 'All Residents', 'count' => $activeAdmissionsPaginated->total(), 'tone' => 'slate'],
            ];
        @endphp
        @foreach($views as $vKey => $vMeta)
            @php $isActive = $effectiveView === $vKey; @endphp
            <a href="{{ route('clinical.psychologist', array_filter(['centre_id' => $centreId, 'view' => $vKey === 'attention' ? null : $vKey, 'q' => $search ?: null])) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $isActive ? 'bg-[#0F172A] text-white shadow-2xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                <span>{{ $vMeta['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md font-mono text-[10.5px] font-bold {{ $isActive ? 'bg-white/15 text-white' : ($vMeta['tone'] === 'red' && $vMeta['count'] > 0 ? 'bg-red-100 text-[#DC2626]' : 'bg-slate-100 text-slate-600') }}">
                    {{ $vMeta['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- SINGLE FULL-WIDTH RESIDENTS & THERAPY TABLE --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ $sw ? 'Mkazi' : 'Resident' }}</th>
                        <th scope="col" class="px-3 py-3">{{ $sw ? 'Hatua / Kitanda' : 'Stay / Bed' }}</th>
                        <th scope="col" class="px-3 py-3">{{ $sw ? 'Hatari & ITP' : 'Risk & ITP Status' }}</th>
                        <th scope="col" class="px-3 py-3">{{ $sw ? 'Kipindi cha Mwisho' : 'Latest Session' }}</th>
                        <th scope="col" class="px-4 py-3 text-right">{{ $sw ? 'Hatua' : 'Action' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tableAdmissions as $adm)
                        @php
                            $c = $adm->client;
                            $assess = $c?->latestAssessment;
                            $itp = $c?->latestTreatmentPlan;
                            $lastSess = $c?->therapySessions?->first();
                            $isSuicideHigh = $assess && $assess->isHighSuicideRisk();
                            $isWdHigh = $assess && $assess->isHighWithdrawalRisk();
                            $isRelapseHigh = $lastSess && strtolower((string) $lastSess->relapse_risk) === 'high';
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('clients.show', ['client' => $adm->client_id, 'tab' => 'psychology']) }}" class="flex items-center gap-3 group">
                                    <div class="w-9 h-9 rounded-xl {{ $isSuicideHigh ? 'bg-red-50 text-[#DC2626] border border-red-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }} font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $c?->initials() ?? 'RS' }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#0F172A] group-hover:text-[#0D9488] transition">{{ $c?->displayName() }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">
                                            {{ $c?->client_code }}@if($c?->primary_substance) &middot; {{ $c->primary_substance }}@endif
                                        </div>
                                    </div>
                                </a>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="font-semibold text-slate-700">{{ $adm->bed?->displayLabel() ?? $adm->admission_code }}</div>
                                <div class="font-mono text-[11px] {{ $adm->isInProbation() ? 'text-[#D97706] font-semibold' : 'text-slate-500' }}">
                                    {{ $adm->isInProbation() ? 'Probation ' . $adm->stayDayCount() . '/90d' : 'Day ' . $adm->stayDayCount() }}
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($isSuicideHigh)
                                        <span class="px-2 py-0.5 rounded-md bg-[#DC2626] text-white text-[10px] font-bold">HIGH SUICIDE RISK</span>
                                    @elseif($isRelapseHigh)
                                        <span class="px-2 py-0.5 rounded-md bg-red-50 text-[#DC2626] border border-red-200 text-[10px] font-bold">High Relapse Risk</span>
                                    @elseif($isWdHigh)
                                        <span class="px-2 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[10px] font-bold">High Withdrawal</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Stable</span>
                                    @endif

                                    @if($itp)
                                        <span class="px-2 py-0.5 rounded-md bg-teal-50 text-[#0F766E] border border-teal-200 text-[10px] font-semibold">ITP Active</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-[#D97706] border border-amber-200 text-[10px] font-semibold">No ITP</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                @if($lastSess)
                                    <div class="font-semibold text-slate-800">
                                        {{ $lastSess->session_date?->format('d M Y') }} &middot; <span class="font-mono text-[#0F766E]">{{ $lastSess->progress_score }}/5</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 line-clamp-1 max-w-xs">{{ $lastSess->parent_safe_summary }}</div>
                                @else
                                    <span class="text-slate-400">No session logged yet</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" onclick="openPsychLogDrawer({{ $adm->id }}, @js($c?->displayName() ?? ''))"
                                            class="px-2.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                                        + Log Session
                                    </button>
                                    <a href="{{ route('clients.show', ['client' => $adm->client_id, 'tab' => 'psychology']) }}"
                                       class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-800 font-semibold">
                                        Open Patient &rarr;
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="text-sm font-bold text-[#0F172A]">{{ $sw ? 'Hakuna mkazi aliyepatikana' : 'All Clear' }}</div>
                                <p class="text-xs text-slate-500 mt-1">{{ $sw ? 'Hakuna mkazi kwenye kichupo hiki hivi sasa.' : 'No residents matching this filter right now.' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($effectiveView === 'all' && $activeAdmissionsPaginated->hasPages())
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $activeAdmissionsPaginated->links() }}</div>
        @endif
    </div>
</div>

{{-- Focused Single-Task Drawer: Log Therapy / Counselling Session --}}
<div id="logTherapyDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="logTherapyDrawer-title">
    <div onclick="closeShmsDrawer('logTherapyDrawer')" class="fixed inset-0 bg-slate-900/50"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 id="logTherapyDrawer-title" class="text-sm font-bold text-[#0F172A]">+ {{ __('shms.log_session') }}</h2>
                <p id="psychDrawerResidentName" class="text-[11px] text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeShmsDrawer('logTherapyDrawer')" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">&times;</button>
        </div>
        <form id="therapyForm" method="POST" action="{{ route('clinical.psychologist.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" id="psychDrawerAdmissionId" name="admission_id" value="{{ old('admission_id', $selectedAdmission?->id) }}">
            <div id="therapyDraftBanner" class="hidden p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 flex items-center justify-between gap-2">
                <span class="font-semibold">{{ __('shms.draft_restored') }}</span>
                <button type="button" id="therapyDraftDiscard" class="px-2 py-0.5 rounded border border-amber-300 bg-white text-amber-900 font-semibold cursor-pointer">{{ __('shms.discard_draft') }}</button>
            </div>
            @include('clients.partials.form-errors')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.date') }} *</label>
                    <input type="date" name="session_date" value="{{ old('session_date', now()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_mode') }} *</label>
                    <select name="mode" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                        <option value="individual">{{ __('shms.mode_individual') }}</option>
                        <option value="group">{{ __('shms.mode_group') }}</option>
                        <option value="family">{{ __('shms.mode_family') }}</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.mood_state') }} *</label>
                    <input type="text" name="mood_state" value="{{ old('mood_state', 'Calm') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.relapse_risk') }} *</label>
                    <select name="relapse_risk" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                        <option value="low">{{ __('shms.risk_low') }}</option>
                        <option value="medium">{{ __('shms.risk_medium') }}</option>
                        <option value="high">{{ __('shms.risk_high') }}</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.psych_score_1_5') }}</label>
                    <select name="progress_score" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                        <option value="5">5 - {{ __('shms.psych_strong') }}</option>
                        <option value="4">4 - {{ __('shms.psych_good') }}</option>
                        <option value="3" selected>3 - {{ __('shms.psych_steady') }}</option>
                        <option value="2">2 - {{ __('shms.psych_at_risk') }}</option>
                        <option value="1">1 - {{ __('shms.psych_critical') }}</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.triggers_noted') }}</label>
                <input type="text" name="triggers_noted" placeholder="Triggers or stressors identified..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
            </div>
            @if($canConfidential)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-300 space-y-1.5">
                    <label class="flex items-center gap-1.5 font-bold text-slate-800">{!! $lockIcon !!} {{ __('shms.confidential_note') }} *</label>
                    <textarea name="confidential_clinical_notes" rows="3" required placeholder="Strict Psychologist-only confidential notes..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                    <p class="text-[10.5px] text-slate-500">{{ __('shms.access_note') }}</p>
                </div>
            @endif
            <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-1.5">
                <label class="block font-bold text-emerald-800">{{ __('shms.parent_safe_summary') }} *</label>
                <textarea name="parent_safe_summary" rows="2" required placeholder="Non-confidential recovery progress summary..." class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.next_goal') }}</label>
                <input type="text" name="next_goal" placeholder="Next session goal..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logTherapyDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPsychLogDrawer(admissionId, clientName) {
    document.getElementById('psychDrawerAdmissionId').value = admissionId;
    document.getElementById('psychDrawerResidentName').textContent = clientName || '';
    openShmsDrawer('logTherapyDrawer');
}
(function () {
    const form = document.getElementById('therapyForm');
    if (!form) return;
    const key = 'therapy-draft-{{ $selectedAdmission?->id ?? 0 }}';
    const banner = document.getElementById('therapyDraftBanner');
    const discard = document.getElementById('therapyDraftDiscard');
    // Confidentiality shield: never persist confidential_clinical_notes to browser localStorage
    const fields = ['session_date', 'mode', 'mood_state', 'relapse_risk', 'progress_score', 'triggers_noted', 'parent_safe_summary', 'next_goal'];
    let timer = null;
    function saveDraft() {
        try {
            const data = {};
            fields.forEach(n => { if (form.elements[n]) data[n] = form.elements[n].value; });
            sessionStorage.setItem(key, JSON.stringify({ data, savedAt: new Date().toISOString() }));
        } catch (e) {}
    }
    function clearDraft() {
        try { sessionStorage.removeItem(key); localStorage.removeItem(key); } catch (e) {}
        if (banner) banner.classList.add('hidden');
    }
    try {
        localStorage.removeItem(key);
        const raw = sessionStorage.getItem(key);
        if (raw) {
            const parsed = JSON.parse(raw);
            if (parsed && parsed.data) {
                let restored = false;
                fields.forEach(n => {
                    const el = form.elements[n];
                    if (el && parsed.data[n] !== undefined && el.value !== parsed.data[n]) { el.value = parsed.data[n]; restored = true; }
                });
                if (restored && banner) banner.classList.remove('hidden');
            }
        }
    } catch (e) {}
    form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(saveDraft, 600); });
    form.addEventListener('change', saveDraft);
    form.addEventListener('submit', clearDraft);
    if (discard) discard.addEventListener('click', () => { clearDraft(); form.reset(); });
})();
</script>
@endsection
