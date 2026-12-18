@extends('layouts.app')

@section('title', __('shms.nav_doctor') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $pendingOpdCount = $pushedOpdVisits->whereNull('doctor_reviewed_at')->count();
    $warnIcon = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_doctor') }}</h1>
            <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-mono text-xs font-bold">
                {{ __('shms.doc_opd') }} {{ $pendingOpdCount }}
            </span>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                {{ __('shms.doc_residents') }} {{ $activeAdmissions->count() }}
            </span>
        </div>

        <form method="GET" action="{{ route('clinical.doctor') }}" class="flex items-center gap-2 text-xs">
            <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                @foreach($accessibleCentres as $c)
                    <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                @endforeach
            </select>
            @if($selectedClient)
                <a href="{{ route('clients.show', $selectedClient) }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold">
                    {{ __('shms.client_360') }} &rarr;
                </a>
            @endif
        </form>
    </div>

    {{-- 2-Column Queue-First Clinical Layout --}}
    <div class="grid lg:grid-cols-12 gap-4 items-start">
        {{-- Left Column: OPD + Resident Queues --}}
        <div class="lg:col-span-4 xl:col-span-3 space-y-3">
            {{-- OPD Queue --}}
            <div class="relative bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-900">{{ __('shms.doc_opd_queue') }}</span>
                    <span class="font-mono text-[11px] font-bold text-amber-700">{{ $pendingOpdCount }} {{ __('shms.doc_pending') }}</span>
                </div>
                <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @forelse($pushedOpdVisits as $ov)
                        @php $isActiveOpd = $selectedOpdVisit && $selectedOpdVisit->id === $ov->id; @endphp
                        <a href="{{ route('clinical.doctor', ['centre_id' => $centreId, 'opd_id' => $ov->id]) }}"
                           class="block px-3.5 py-2.5 text-xs transition {{ $isActiveOpd ? 'bg-teal-50/70 border-l-3 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                            @php $ovAssess = $ov->client->latestAssessment; @endphp
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $ov->client->full_name }}</span>
                                @if($ov->doctor_reviewed_at)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">{{ __('shms.doc_cleared') }}</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">{{ __('shms.doc_pending_2') }}</span>
                                @endif
                            </div>
                            <div class="font-mono text-[11px] text-slate-500 mt-0.5">{{ $ov->visit_no }} &bull; {{ $ov->client->gender === 'Female' ? __('shms.female') : __('shms.male') }}{{ $ov->client->ageYears() !== null ? ', '.$ov->client->ageYears() : '' }}</div>
                            @if($ovAssess && ($ovAssess->isHighSuicideRisk() || $ovAssess->isHighWithdrawalRisk()))
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if($ovAssess->isHighSuicideRisk())
                                        <span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[10px] font-bold inline-flex items-center gap-1">{!! $warnIcon !!} {{ __('shms.suicide_risk_high') }}</span>
                                    @endif
                                    @if($ovAssess->isHighWithdrawalRisk())
                                        <span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[10px] font-bold inline-flex items-center gap-1">{!! $warnIcon !!} {{ __('shms.withdrawal_risk_label') }}</span>
                                    @endif
                                </div>
                            @endif
                        </a>
                    @empty
                        <div class="p-4 text-center text-xs text-slate-400">{{ __('shms.doc_no_pushed_opd_visits') }}</div>
                    @endforelse
                </div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-7 bg-gradient-to-t from-white via-white/70 to-transparent rounded-b-xl"></div>
            </div>

            {{-- Active Residents Queue --}}
            <div class="relative bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="p-2.5 bg-slate-50 border-b border-slate-200 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">{{ __('shms.doc_active_residents') }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $activeAdmissions->count() }}</span>
                    </div>
                    <input type="text" id="doc-res-filter" placeholder="{{ __('shms.doc_filter_resident') }}"
                           class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs">
                </div>
                <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                    @forelse($activeAdmissions as $adm)
                        @php $isActiveRes = !$selectedOpdVisit && $selectedClient && $selectedClient->id === $adm->client_id; @endphp
                        <a href="{{ route('clinical.doctor', ['centre_id' => $centreId, 'client_id' => $adm->client_id]) }}"
                           data-search="{{ strtolower($adm->client->client_code . ' ' . $adm->client->full_name . ' ' . ($adm->bed?->displayLabel() ?? '')) }}"
                           class="doc-res-row block px-3.5 py-2.5 text-xs transition {{ $isActiveRes ? 'bg-teal-50/70 border-l-3 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                            @php $admAssess = $adm->client->latestAssessment; @endphp
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $adm->client->full_name }}</span>
                                <span class="font-mono text-[10px] text-slate-500 shrink-0">{{ $adm->bed?->displayLabel() ?? '—' }}</span>
                            </div>
                            <div class="font-mono text-[11px] text-slate-500 mt-0.5">{{ $adm->client->client_code }} &bull; {{ $adm->client->gender === 'Female' ? __('shms.female') : __('shms.male') }}{{ $adm->client->ageYears() !== null ? ', '.$adm->client->ageYears() : '' }}</div>
                            @if($admAssess && ($admAssess->isHighSuicideRisk() || $admAssess->isHighWithdrawalRisk()))
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if($admAssess->isHighSuicideRisk())
                                        <span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[10px] font-bold inline-flex items-center gap-1">{!! $warnIcon !!} {{ __('shms.suicide_risk_high') }}</span>
                                    @endif
                                    @if($admAssess->isHighWithdrawalRisk())
                                        <span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[10px] font-bold inline-flex items-center gap-1">{!! $warnIcon !!} {{ __('shms.withdrawal_risk_label') }}</span>
                                    @endif
                                </div>
                            @endif
                        </a>
                    @empty
                        <div class="p-4 text-center text-xs text-slate-400">{{ __('shms.doc_no_active_residents') }}</div>
                    @endforelse
                </div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-7 bg-gradient-to-t from-white via-white/70 to-transparent rounded-b-xl"></div>
            </div>
        </div>

        {{-- Right Column: Selected Patient Clinical Chart & Actions --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-4">
            @if(!$selectedClient)
                <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-slate-400 text-xs">
                    {{ __('shms.doc_select_an_opd_or_admitted_client_fro') }}
                </div>
            @else
                {{-- Compact White EMR Patient Header --}}
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">{{ $selectedClient->full_name }}</h2>
                                <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">{{ $selectedClient->client_code }}</span>
                                <span class="text-xs text-slate-500">{{ $selectedClient->gender }}</span>
                                @if($selectedAdmission?->bed)
                                    <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] text-[11px] font-semibold">
                                        {{ $selectedAdmission->bed->displayLabel() }}
                                    </span>
                                @endif
                                @if($selectedOpdVisit)
                                    <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-700 font-semibold">
                                        {{ $selectedOpdVisit->visit_no }}
                                    </span>
                                @endif
                            </div>

                            <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">{{ $selectedClient->gender === 'Female' ? __('shms.female') : __('shms.male') }}{{ $selectedClient->ageYears() !== null ? ', '.$selectedClient->ageYears() : '' }}</span>
                                <span class="font-semibold text-slate-800">{{ $selectedClient->substancesSummary() }}</span>
                                @if($selectedClient->region)<span>&bull; {{ $selectedClient->region }}</span>@endif
                                @if($selectedClient->tribe)<span>&bull; {{ $selectedClient->tribe }}</span>@endif
                                @if($selectedClient->chronic_conditions)<span class="text-rose-700">&bull; {{ __('shms.doc_chronic') }}: {{ $selectedClient->chronic_conditions }}</span>@endif
                            </div>

                            <div class="pt-1 max-w-xl">
                                <x-safety-banner :client="$selectedClient" :assessment="$selectedClient->latestAssessment" :canClinical="true" />
                            </div>

                            @if(!empty($selectedClient->substance_profile))
                                <div class="flex flex-wrap gap-1.5 pt-0.5">
                                    @foreach($selectedClient->substance_profile as $sp)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px] font-mono text-slate-700">
                                            {{ $sp['name'] ?? '' }}{{ !empty($sp['route']) ? ' (' . $sp['route'] . ')' : '' }}{{ !empty($sp['duration']) ? ' • ' . $sp['duration'] : '' }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Latest Vitals Strip --}}
                        @php $latestVital = $selectedClient->nursingVitals->first(); @endphp
                        @if($latestVital)
                            <div class="flex flex-wrap gap-1.5 text-[11px] font-mono">
                                <div class="px-2 py-1 rounded bg-slate-50 border border-slate-200 text-slate-700">BP {{ $latestVital->bp_systolic ?? '-' }}/{{ $latestVital->bp_diastolic ?? '-' }}</div>
                                <div class="px-2 py-1 rounded bg-slate-50 border border-slate-200 text-slate-700">P {{ $latestVital->pulse ?? '-' }}</div>
                                <div class="px-2 py-1 rounded bg-slate-50 border border-slate-200 text-slate-700">{{ $latestVital->temp_c ?? '-' }}°C</div>
                                @if($latestVital->withdrawal_score !== null)
                                    <div class="px-2 py-1 rounded {{ $latestVital->withdrawal_score >= 15 ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-amber-50 border-amber-200 text-amber-800' }} border font-bold">
                                        CIWA {{ $latestVital->withdrawal_score }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if($selectedOpdVisit && ($selectedOpdVisit->doctor_push_reason || !empty($selectedOpdVisit->same_day_tests)))
                        <div class="pt-2 border-t border-slate-100 text-xs flex flex-wrap gap-2 items-center text-slate-600">
                            @if($selectedOpdVisit->doctor_push_reason)
                                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 font-medium">
                                    {{ __('shms.doc_intake_note') }}: {{ $selectedOpdVisit->doctor_push_reason }}
                                </span>
                            @endif
                            @if(!empty($selectedOpdVisit->same_day_tests))
                                <span class="font-mono text-[11px]">
                                    @foreach($selectedOpdVisit->same_day_tests as $k => $v)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">{{ $k }}: {{ $v }}</span>
                                    @endforeach
                                </span>
                            @endif
                        </div>
                    @endif

                    @if($pendingOrderedLabs->isNotEmpty())
                        <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="font-semibold text-amber-800">{{ __('shms.doc_ordered_labs_pending') }}</span>
                            @foreach($pendingOrderedLabs as $pCode)
                                @php $pLookup = $labTests->firstWhere('code', $pCode); @endphp
                                <button type="button" onclick="openDocLabFor('{{ $pCode }}')" class="px-2 py-0.5 rounded bg-amber-50 border border-amber-300 text-amber-900 text-[11px] font-semibold hover:bg-amber-100 cursor-pointer">
                                    + {{ $pLookup ? $pLookup->label(app()->getLocale()) : strtoupper($pCode) }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Action Toolbar (All Forms Inside Slide-Over Drawers) --}}
                    <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        @if($selectedOpdVisit && !$selectedOpdVisit->doctor_reviewed_at && !$selectedAdmission)
                            <button type="button" onclick="openShmsDrawer('docOpdClearanceDrawer')" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">
                                + {{ __('shms.doc_review_clear_opd') }}
                            </button>
                        @endif
                        @if($selectedAdmission || $selectedOpdVisit)
                            <button type="button" onclick="openShmsDrawer('docConsultDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                                + {{ __('shms.doc_consultation') }}
                            </button>
                        @endif
                        @if($selectedAdmission)
                            <button type="button" onclick="openShmsDrawer('docRxDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                                + {{ __('shms.doc_prescribe_mar') }}
                            </button>
                        @endif
                        @if($selectedAdmission || $selectedOpdVisit)
                            <button type="button" onclick="openShmsDrawer('docLabDrawer')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                                + {{ __('shms.doc_lab_result') }}
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Table 1: Prescriptions (MAR) --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ __('shms.doc_prescriptions_mar_schedule') }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->prescriptions->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <caption class="sr-only">{{ __('shms.prescriptions') }}</caption>
                            <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.medication') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.doc_dosage_route') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.doc_slots') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.status') }}</th>
                                    <th scope="col" class="py-2 px-3 text-right">{{ __('shms.doc_action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($selectedClient->prescriptions as $rx)
                                    <tr>
                                        <td class="py-2 px-3 font-semibold text-slate-900">{{ $rx->drug_name }}</td>
                                        <td class="py-2 px-3 text-slate-600">{{ $rx->dosage }} ({{ $rx->route }})</td>
                                        <td class="py-2 px-3 font-mono text-[11px] text-slate-600">
                                            {{ collect([$rx->freq_morning?'08:00':null,$rx->freq_noon?'13:00':null,$rx->freq_evening?'18:00':null,$rx->freq_night?'21:00':null])->filter()->implode(' • ') }}
                                        </td>
                                        <td class="py-2 px-3">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $rx->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                                {{ ucfirst((string) $rx->status) }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-right">
                                            @if($rx->status === 'active')
                                                <form method="POST" action="{{ route('clinical.doctor.prescriptions.discontinue', $rx) }}" class="inline"
                                                      data-confirm="{{ __('shms.confirm_stop_medication_message') }}"
                                                      data-confirm-title="{{ __('shms.confirm_stop_medication_title') }}"
                                                      data-confirm-label="{{ __('shms.stop') }}"
                                                      data-confirm-variant="danger">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 min-h-[32px] rounded border border-rose-300 text-rose-700 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer">
                                                        {{ __('shms.stop') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 px-3 text-center text-slate-500">
                                            <p class="text-xs font-medium mb-2">{{ __('shms.no_prescriptions') }}</p>
                                            @if($selectedAdmission)
                                                <button type="button" onclick="openShmsDrawer('docRxDrawer')" class="inline-flex px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.write_first_prescription') }}</button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Table 2: Consultations --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ __('shms.doc_medical_consultations') }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->medicalConsultations->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <caption class="sr-only">{{ __('shms.doc_medical_consultations') }}</caption>
                            <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.date') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.nav_doctor') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.doc_complaint_diagnosis') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.doc_plan_safe_note') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($selectedClient->medicalConsultations as $mc)
                                    <tr>
                                        <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $mc->consulted_at->format('Y-m-d') }}</td>
                                        <td class="py-2 px-3 font-medium text-slate-800 whitespace-nowrap">{{ $mc->doctor?->name ?? '—' }}</td>
                                        <td class="py-2 px-3">
                                            <div class="font-semibold text-slate-900">{{ $mc->diagnosis ?: (__('shms.doc_clinical_review')) }}</div>
                                            <div class="text-slate-600">{{ $mc->chief_complaint }}</div>
                                        </td>
                                        <td class="py-2 px-3 text-slate-600">
                                            @if($mc->treatment_plan)<div>{{ $mc->treatment_plan }}</div>@endif
                                            @if($mc->parent_safe_note)<div class="text-emerald-700 font-medium">{{ $mc->parent_safe_note }}</div>@endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-4 px-3 text-center text-slate-400">{{ __('shms.doc_no_consultations_recorded') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Table 3: Lab Records --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ __('shms.doc_lab_screening_records') }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->labRecords->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <caption class="sr-only">{{ __('shms.doc_lab_screening_records') }}</caption>
                            <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.date') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.doc_test') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.doc_result') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.doc_facility') }}</th>
                                    <th scope="col" class="py-2 px-3 text-right">{{ __('shms.doc_attachment') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($selectedClient->labRecords as $lab)
                                    <tr>
                                        <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $lab->tested_at->format('Y-m-d') }}</td>
                                        <td class="py-2 px-3 font-bold uppercase text-slate-900">{{ $lab->test_type }}</td>
                                        <td class="py-2 px-3 text-slate-700">{{ $lab->result_summary }}</td>
                                        <td class="py-2 px-3 text-slate-500">{{ $lab->facility_name ?? '—' }}</td>
                                        <td class="py-2 px-3 text-right">
                                            @if($lab->attachment_path)
                                                <a href="{{ asset('storage/' . $lab->attachment_path) }}" target="_blank" class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] font-semibold">{{ __('shms.doc_file') }}</a>
                                            @else
                                                <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 px-3 text-center text-slate-500">
                                            <p class="text-xs font-medium mb-2">{{ __('shms.no_lab_records') }}</p>
                                            <button type="button" onclick="openShmsDrawer('docLabDrawer')" class="inline-flex px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-800 font-semibold cursor-pointer">{{ __('shms.doc_record_lab_result') }}</button>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@if($selectedClient)
    {{-- Drawer 1: OPD Clearance --}}
    @if($selectedOpdVisit && !$selectedAdmission)
        <div id="docOpdClearanceDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="docOpdClearanceDrawer-title" aria-hidden="true">
            <div onclick="closeShmsDrawer('docOpdClearanceDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h2 id="docOpdClearanceDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.doc_opd_doctor_assessment_clearance') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docOpdClearanceDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.opd.review', $selectedOpdVisit) }}" class="flex-1 min-h-0 flex flex-col text-xs">
                    @csrf
                    <div class="flex-1 overflow-y-auto p-5 space-y-3">
                        <div>
                            <label for="opd_cc" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_chief_complaint') }}</label>
                            <textarea id="opd_cc" name="chief_complaint" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </div>
                        <div>
                            <label for="opd_findings" class="block font-semibold text-slate-700 mb-1">{{ __('shms.clinical_findings') }}</label>
                            <textarea id="opd_findings" name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="opd_dx" class="block font-semibold text-slate-700 mb-1">{{ __('shms.diagnosis') }}</label>
                                <input id="opd_dx" type="text" name="diagnosis" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label for="opd_outcome" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_outcome') }}</label>
                                <select id="opd_outcome" name="outcome" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                    <option value="ready_to_admit">{{ __('shms.doc_clear_for_admission') }}</option>
                                    <option value="outpatient_done">{{ __('shms.doc_outpatient_only') }}</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="opd_plan" class="block font-semibold text-slate-700 mb-1">{{ __('shms.treatment_plan') }}</label>
                            <textarea id="opd_plan" name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </div>
                        <div>
                            <label for="opd_clearance" class="block font-semibold text-emerald-700 mb-1">{{ __('shms.doc_doctor_clearance_note') }}</label>
                            <input id="opd_clearance" type="text" name="doctor_clearance_notes" required placeholder="{{ __('shms.doc_fit_for_residential_intake') }}" class="w-full rounded-lg border border-emerald-300 bg-emerald-50/40 px-3 py-2">
                        </div>
                    </div>
                    <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docOpdClearanceDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.doc_save_notify_intake') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Drawer 2: Medical Consultation --}}
    @if($selectedAdmission || $selectedOpdVisit)
        <div id="docConsultDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="docConsultDrawer-title" aria-hidden="true">
            <div onclick="closeShmsDrawer('docConsultDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h2 id="docConsultDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.doc_record_consultation') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docConsultDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.consultations.store') }}" class="flex-1 min-h-0 flex flex-col text-xs">
                    @csrf
                    @if($selectedAdmission)
                        <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                    @else
                        <input type="hidden" name="opd_consultation_id" value="{{ $selectedOpdVisit->id }}">
                    @endif
                    <div class="flex-1 overflow-y-auto p-5 space-y-3">
                        <div>
                            <label for="consult_cc" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_chief_complaint_2') }}</label>
                            <textarea id="consult_cc" name="chief_complaint" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </div>
                        <div>
                            <label for="consult_findings" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_clinical_findings') }}</label>
                            <textarea id="consult_findings" name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="consult_dx" class="block font-semibold text-slate-700 mb-1">{{ __('shms.diagnosis') }}</label>
                                <input id="consult_dx" type="text" name="diagnosis" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label for="consult_referral" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_hospital_referral') }}</label>
                                <input id="consult_referral" type="text" name="hospital_referral_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                        </div>
                        <div>
                            <label for="consult_plan" class="block font-semibold text-slate-700 mb-1">{{ __('shms.treatment_plan') }}</label>
                            <textarea id="consult_plan" name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </div>
                        <div>
                            <label for="consult_parent_safe" class="block font-semibold text-emerald-700 mb-1">{{ __('shms.doc_guardian_safe_summary') }}</label>
                            <textarea id="consult_parent_safe" name="parent_safe_note" rows="2" class="w-full rounded-lg border border-emerald-300 bg-emerald-50/40 px-3 py-2"></textarea>
                        </div>
                    </div>
                    <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docConsultDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Drawer 3: Prescription (e-Rx -> MAR) --}}
    @if($selectedAdmission)
        <div id="docRxDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="docRxDrawer-title" aria-hidden="true">
            <div onclick="closeShmsDrawer('docRxDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h2 id="docRxDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.doc_prescribe_to_nurse_mar') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docRxDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.prescriptions.store') }}" class="flex-1 min-h-0 flex flex-col text-xs">
                    @csrf
                    <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                    <div class="flex-1 overflow-y-auto p-5 space-y-3">
                        @if($selectedClient->allergies)
                            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-start gap-2" role="alert">
                                {!! $warnIcon !!}
                                <span><strong>{{ __('shms.allergy_label') }}:</strong> {{ $selectedClient->allergies }}</span>
                            </div>
                        @endif
                        <div>
                            <label for="rx_drug_name" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_medication_name') }}</label>
                            <input id="rx_drug_name" type="text" name="drug_name" value="{{ old('drug_name') }}" required autocomplete="off" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div id="rxSafetyBox" class="p-3 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-900 text-xs space-y-1.5">
                            <div class="font-bold">{{ __('shms.drug_interaction_check') }}</div>
                            <p id="rxSafetyText">{{ __('shms.interaction_known_none') }}</p>
                            <label class="flex items-start gap-2 font-semibold cursor-pointer">
                                <input id="rxAck" type="checkbox" name="interaction_acknowledge" value="1" class="mt-0.5 rounded border-slate-300 text-[#0D9488]">
                                <span>{{ __('shms.interaction_acknowledge') }}</span>
                            </label>
                            @error('interaction_acknowledge')
                                <p class="text-red-700 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label for="rx_inventory_item" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_pharmacy_stock_link') }}</label>
                                <select id="rx_inventory_item" name="inventory_item_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                    <option value="">-- {{ __('shms.doc_optional') }} --</option>
                                    @foreach($pharmacyItems as $pi)
                                        <option value="{{ $pi->id }}">{{ $pi->item_name }} ({{ number_format($pi->current_stock) }} {{ $pi->unit }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="rx_qty" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_qty_dose') }}</label>
                                <input id="rx_qty" type="number" name="qty_per_dose" value="1" min="0.1" step="0.5" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="rx_dosage" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_dosage') }}</label>
                                <input id="rx_dosage" type="text" name="dosage" required placeholder="{{ __('shms.ph_dosage') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label for="rx_route" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_route') }}</label>
                                <select id="rx_route" name="route" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                    <option value="Oral">{{ __('shms.route_oral') }}</option>
                                    <option value="IM">{{ __('shms.route_im') }}</option>
                                    <option value="IV">{{ __('shms.route_iv') }}</option>
                                    <option value="Topical">{{ __('shms.route_topical') }}</option>
                                </select>
                            </div>
                        </div>
                        <fieldset>
                            <legend class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_administration_slots') }}</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_morning" value="1" checked> {{ __('shms.morning_shift') }}</label>
                                <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_noon" value="1"> {{ __('shms.doc_noon') }}</label>
                                <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_evening" value="1" checked> {{ __('shms.evening_shift') }}</label>
                                <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_night" value="1"> {{ __('shms.doc_night') }}</label>
                            </div>
                        </fieldset>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="rx_start" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_start_date') }}</label>
                                <input id="rx_start" type="date" name="start_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div>
                                <label for="rx_end" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_end_date') }}</label>
                                <input id="rx_end" type="date" name="end_date" value="{{ now()->addDays(7)->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                        </div>
                        <div>
                            <label for="rx_instructions" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_instructions') }}</label>
                            <input id="rx_instructions" type="text" name="instructions" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label for="rx_charge" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_optional_charge') }}</label>
                            <select id="rx_charge" name="post_charge_tariff_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                <option value="">-- {{ __('shms.doc_no_extra_charge') }} --</option>
                                @foreach($chargeableTariffs as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }} (TZS {{ number_format($t->default_price) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docRxDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.doc_send_to_mar') }}</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            window.SHMS_RX_SAFETY = {
                allergies: @json((string) $selectedClient->allergies),
                active: @json($selectedClient->prescriptions->where('status', 'active')->pluck('drug_name')->values()->all()),
                labels: {
                    title: @json(__('shms.interaction_warning_title')),
                    none: @json(__('shms.interaction_known_none')),
                    allergy: @json(__('shms.allergy_conflict', ['drug' => ':drug', 'allergy' => ':allergy'])),
                    interaction: @json(__('shms.interaction_warning_body', ['new' => ':new', 'existing' => ':existing'])),
                }
            };
        </script>
    @endif

    {{-- Drawer 4: Lab Record --}}
    @if($selectedAdmission || $selectedOpdVisit)
        <div id="docLabDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="docLabDrawer-title" aria-hidden="true">
            <div onclick="closeShmsDrawer('docLabDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h2 id="docLabDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.doc_record_lab_result_2') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docLabDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.labs.store') }}" enctype="multipart/form-data" class="flex-1 min-h-0 flex flex-col text-xs">
                    @csrf
                    @if($selectedAdmission)
                        <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                    @else
                        <input type="hidden" name="opd_consultation_id" value="{{ $selectedOpdVisit->id }}">
                    @endif
                    <div class="flex-1 overflow-y-auto p-5 space-y-3">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="docLabTestSelect" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_test_type') }}</label>
                                <select id="docLabTestSelect" name="test_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                    @foreach($labTests as $lt)
                                        <option value="{{ $lt->code }}">{{ $lt->label(app()->getLocale()) }}</option>
                                    @endforeach
                                    <option value="other">{{ __('shms.doc_other') }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="docLabDate" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_tested_date') }}</label>
                                <input id="docLabDate" type="date" name="tested_at" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                        </div>
                        <div>
                            <label for="docLabFacility" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_lab_facility') }}</label>
                            <input id="docLabFacility" type="text" name="facility_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label for="docLabSummary" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_result_summary') }}</label>
                            <input id="docLabSummary" type="text" name="result_summary" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label for="docLabAttachment" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_attachment_2') }}</label>
                            <input id="docLabAttachment" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-slate-600">
                        </div>
                        <div>
                            <label for="docLabCharge" class="block font-semibold text-slate-700 mb-1">{{ __('shms.doc_optional_charge_2') }}</label>
                            <select id="docLabCharge" name="post_charge_tariff_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                <option value="">-- {{ __('shms.doc_no_extra_charge_2') }} --</option>
                                @foreach($chargeableTariffs as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }} (TZS {{ number_format($t->default_price) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docLabDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endif

<script>
function openDocLabFor(code) {
    const sel = document.getElementById('docLabTestSelect');
    if (sel) sel.value = code;
    openShmsDrawer('docLabDrawer');
}

(function () {
    const f = document.getElementById('doc-res-filter');
    if (f) {
        f.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.doc-res-row').forEach(el => {
                el.classList.toggle('hidden', !!q && !(el.dataset.search || '').includes(q));
            });
        });
    }
})();

(function () {
    const cfg = window.SHMS_RX_SAFETY;
    const drugInput = document.getElementById('rx_drug_name');
    const box = document.getElementById('rxSafetyBox');
    const text = document.getElementById('rxSafetyText');
    const ack = document.getElementById('rxAck');
    if (!cfg || !drugInput || !box || !text || !ack) return;
    const pairs = [
        [['tramadol', 'morphine', 'codeine', 'pethidine', 'fentanyl', 'oxycodone', 'methadone'], ['diazepam', 'lorazepam', 'clonazepam', 'alprazolam', 'phenobarbital', 'carbamazepine', 'zolpidem'], 'opioid + sedative (CNS depression)'],
        [['naltrexone'], ['tramadol', 'morphine', 'codeine', 'pethidine', 'fentanyl', 'oxycodone', 'methadone'], 'naltrexone + opioid (precipitated withdrawal)'],
        [['phenelzine', 'tranylcypromine', 'selegiline', 'isocarboxazid'], ['fluoxetine', 'sertraline', 'paroxetine', 'citalopram', 'escitalopram', 'fluvoxamine'], 'MAOI + SSRI (serotonin syndrome)'],
        [['warfarin'], ['ibuprofen', 'diclofenac', 'aspirin', 'naproxen'], 'warfarin + NSAID (bleeding risk)'],
    ];
    function evaluate() {
        const drug = (drugInput.value || '').trim().toLowerCase();
        const warnings = [];
        if (drug.length >= 2) {
            (cfg.allergies || '').split(/[,;\/]+/).map(s => s.trim().toLowerCase()).forEach(a => {
                if (a.length >= 3 && drug.includes(a)) {
                    warnings.push(cfg.labels.allergy.replaceAll(':drug', drugInput.value.trim()).replaceAll(':allergy', a));
                }
            });
            pairs.forEach(([a, b, label]) => {
                const inA = a.some(k => drug.includes(k));
                const inB = b.some(k => drug.includes(k));
                if (!inA && !inB) return;
                (cfg.active || []).forEach(existing => {
                    const ex = existing.toLowerCase();
                    if ((inA && b.some(k => ex.includes(k))) || (inB && a.some(k => ex.includes(k)))) {
                        warnings.push(cfg.labels.interaction.replaceAll(':new', drugInput.value.trim()).replaceAll(':existing', existing.toUpperCase()) + ' (' + label + ')');
                    }
                });
            });
        }
        if (warnings.length) {
            box.className = 'p-3 rounded-lg border border-red-200 bg-red-50 text-red-900 text-xs space-y-1.5';
            text.textContent = cfg.labels.title + ': ' + warnings.join(' ');
            ack.required = true;
        } else {
            box.className = 'p-3 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-900 text-xs space-y-1.5';
            text.textContent = cfg.labels.none;
            ack.required = false;
        }
    }
    drugInput.addEventListener('input', evaluate);
    evaluate();
})();
</script>
@endsection
