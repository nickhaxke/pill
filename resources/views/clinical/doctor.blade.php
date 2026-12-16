@extends('layouts.app')

@section('title', __('shms.nav_doctor') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $pendingOpdCount = $pushedOpdVisits->whereNull('doctor_reviewed_at')->count();
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_doctor') }}</h1>
            <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-mono text-xs font-bold">
                {{ $sw ? 'OPD' : 'OPD' }} {{ $pendingOpdCount }}
            </span>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                {{ $sw ? 'Waliolazwa' : 'Residents' }} {{ $activeAdmissions->count() }}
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
                    {{ $sw ? 'Faili Kuu 360°' : 'Client 360°' }} &rarr;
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
                    <span class="font-bold text-slate-900">{{ $sw ? 'Foleni ya OPD' : 'OPD Queue' }}</span>
                    <span class="font-mono text-[11px] font-bold text-amber-700">{{ $pendingOpdCount }} {{ $sw ? 'bado' : 'pending' }}</span>
                </div>
                <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
                    @forelse($pushedOpdVisits as $ov)
                        @php $isActiveOpd = $selectedOpdVisit && $selectedOpdVisit->id === $ov->id; @endphp
                        <a href="{{ route('clinical.doctor', ['centre_id' => $centreId, 'opd_id' => $ov->id]) }}"
                           class="block px-3.5 py-2.5 text-xs transition {{ $isActiveOpd ? 'bg-teal-50/70 border-l-3 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $ov->client->full_name }}</span>
                                @if($ov->doctor_reviewed_at)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">{{ $sw ? 'Tayari' : 'Cleared' }}</span>
                                @else
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">{{ $sw ? 'Subiri' : 'Pending' }}</span>
                                @endif
                            </div>
                            <div class="font-mono text-[11px] text-slate-500 mt-0.5">{{ $ov->visit_no }}</div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-xs text-slate-400">{{ $sw ? 'Hakuna wateja wa OPD' : 'No pushed OPD visits' }}</div>
                    @endforelse
                </div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-7 bg-gradient-to-t from-white via-white/70 to-transparent rounded-b-xl"></div>
            </div>

            {{-- Active Residents Queue --}}
            <div class="relative bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="p-2.5 bg-slate-50 border-b border-slate-200 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">{{ $sw ? 'Waliolazwa' : 'Active Residents' }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $activeAdmissions->count() }}</span>
                    </div>
                    <input type="text" id="doc-res-filter" placeholder="{{ $sw ? 'Tafuta mteja...' : 'Filter resident...' }}"
                           class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs">
                </div>
                <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                    @forelse($activeAdmissions as $adm)
                        @php $isActiveRes = !$selectedOpdVisit && $selectedClient && $selectedClient->id === $adm->client_id; @endphp
                        <a href="{{ route('clinical.doctor', ['centre_id' => $centreId, 'client_id' => $adm->client_id]) }}"
                           data-search="{{ strtolower($adm->client->client_code . ' ' . $adm->client->full_name . ' ' . ($adm->bed?->displayLabel() ?? '')) }}"
                           class="doc-res-row block px-3.5 py-2.5 text-xs transition {{ $isActiveRes ? 'bg-teal-50/70 border-l-3 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900 truncate">{{ $adm->client->full_name }}</span>
                                <span class="font-mono text-[10px] text-slate-500 shrink-0">{{ $adm->bed?->displayLabel() ?? '—' }}</span>
                            </div>
                            <div class="font-mono text-[11px] text-slate-500 mt-0.5">{{ $adm->client->client_code }}</div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-xs text-slate-400">{{ $sw ? 'Hakuna waliolazwa' : 'No active residents' }}</div>
                    @endforelse
                </div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-7 bg-gradient-to-t from-white via-white/70 to-transparent rounded-b-xl"></div>
            </div>
        </div>

        {{-- Right Column: Selected Patient Clinical Chart & Actions --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-4">
            @if(!$selectedClient)
                <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-slate-400 text-xs">
                    {{ $sw ? 'Chagua mteja wa OPD au aliyelazwa upande wa kushoto.' : 'Select an OPD or admitted client from the queue on the left.' }}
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
                                <span class="font-semibold text-slate-800">{{ $selectedClient->substancesSummary() }}</span>
                                @if($selectedClient->region)<span>&bull; {{ $selectedClient->region }}</span>@endif
                                @if($selectedClient->tribe)<span>&bull; {{ $selectedClient->tribe }}</span>@endif
                                @if($selectedClient->chronic_conditions)<span class="text-rose-700">&bull; {{ $sw ? 'Magonjwa' : 'Chronic' }}: {{ $selectedClient->chronic_conditions }}</span>@endif
                                @if($selectedClient->allergies)<span class="text-amber-700">&bull; {{ $sw ? 'Mzio' : 'Allergies' }}: {{ $selectedClient->allergies }}</span>@endif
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
                                    {{ $sw ? 'Sababu ya Mapokezi' : 'Intake Note' }}: {{ $selectedOpdVisit->doctor_push_reason }}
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
                            <span class="font-semibold text-amber-800">{{ $sw ? 'Vipimo Vilivyoagizwa:' : 'Ordered Labs Pending:' }}</span>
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
                                + {{ $sw ? 'Kamilisha Ruhusa ya OPD' : 'Review & Clear OPD' }}
                            </button>
                        @endif
                        @if($selectedAdmission || $selectedOpdVisit)
                            <button type="button" onclick="openShmsDrawer('docConsultDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                                + {{ $sw ? 'Ushauri wa Daktari' : 'Consultation' }}
                            </button>
                        @endif
                        @if($selectedAdmission)
                            <button type="button" onclick="openShmsDrawer('docRxDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                                + {{ $sw ? 'Andika Dawa (MAR)' : 'Prescribe (MAR)' }}
                            </button>
                        @endif
                        @if($selectedAdmission || $selectedOpdVisit)
                            <button type="button" onclick="openShmsDrawer('docLabDrawer')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                                + {{ $sw ? 'Matokeo ya Maabara' : 'Lab Result' }}
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Table 1: Prescriptions (MAR) --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ $sw ? 'Dawa na Ratiba ya MAR' : 'Prescriptions & MAR Schedule' }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->prescriptions->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th class="py-2 px-3">{{ $sw ? 'Dawa' : 'Medication' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Kipimo / Njia' : 'Dosage / Route' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Muda' : 'Slots' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Hali' : 'Status' }}</th>
                                    <th class="py-2 px-3 text-right">{{ $sw ? 'Hatua' : 'Action' }}</th>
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
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $rx->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $rx->status }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-right">
                                            @if($rx->status === 'active')
                                                <form method="POST" action="{{ route('clinical.doctor.prescriptions.discontinue', $rx) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-2 py-0.5 rounded border border-rose-300 text-rose-700 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer">
                                                        {{ $sw ? 'Simamisha' : 'Stop' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-4 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna dawa zilizoandikwa.' : 'No prescriptions recorded.' }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Table 2: Consultations --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ $sw ? 'Historia ya Ushauri wa Daktari' : 'Medical Consultations' }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->medicalConsultations->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th class="py-2 px-3">{{ $sw ? 'Tarehe' : 'Date' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Daktari' : 'Doctor' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Malalamiko & Utambuzi' : 'Complaint & Diagnosis' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Mpango' : 'Plan / Safe Note' }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($selectedClient->medicalConsultations as $mc)
                                    <tr>
                                        <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $mc->consulted_at->format('Y-m-d') }}</td>
                                        <td class="py-2 px-3 font-medium text-slate-800 whitespace-nowrap">{{ $mc->doctor?->name ?? '—' }}</td>
                                        <td class="py-2 px-3">
                                            <div class="font-semibold text-slate-900">{{ $mc->diagnosis ?: ($sw ? 'Uchunguzi wa Daktari' : 'Clinical Review') }}</div>
                                            <div class="text-slate-600">{{ $mc->chief_complaint }}</div>
                                        </td>
                                        <td class="py-2 px-3 text-slate-600">
                                            @if($mc->treatment_plan)<div>{{ $mc->treatment_plan }}</div>@endif
                                            @if($mc->parent_safe_note)<div class="text-emerald-700 font-medium">{{ $mc->parent_safe_note }}</div>@endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-4 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna kumbukumbu za ushauri.' : 'No consultations recorded.' }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Table 3: Lab Records --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ $sw ? 'Vipimo vya Maabara' : 'Lab & Screening Records' }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->labRecords->count() }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th class="py-2 px-3">{{ $sw ? 'Tarehe' : 'Date' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Kipimo' : 'Test' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Matokeo' : 'Result' }}</th>
                                    <th class="py-2 px-3">{{ $sw ? 'Kituo' : 'Facility' }}</th>
                                    <th class="py-2 px-3 text-right">{{ $sw ? 'Faili' : 'Attachment' }}</th>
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
                                                <a href="{{ asset('storage/' . $lab->attachment_path) }}" target="_blank" class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] font-semibold">{{ $sw ? 'Fungua' : 'File' }}</a>
                                            @else
                                                <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-4 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna vipimo vya maabara.' : 'No lab records.' }}</td></tr>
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
        <div id="docOpdClearanceDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('docOpdClearanceDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Tathmini ya Daktari & Ruhusa ya Kulazwa' : 'OPD Doctor Assessment & Clearance' }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docOpdClearanceDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.opd.review', $selectedOpdVisit) }}" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Malalamiko Makuu *' : 'Chief Complaint *' }}</label>
                        <textarea name="chief_complaint" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Matokeo ya Uchunguzi' : 'Clinical Findings' }}</label>
                        <textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Utambuzi' : 'Diagnosis' }}</label>
                            <input type="text" name="diagnosis" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Uamuzi *' : 'Outcome *' }}</label>
                            <select name="outcome" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                <option value="ready_to_admit">{{ $sw ? 'Ruhusu Kulazwa' : 'Clear for Admission' }}</option>
                                <option value="outpatient_done">{{ $sw ? 'Huduma ya Nje Tu' : 'Outpatient Only' }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mpango wa Matibabu' : 'Treatment Plan' }}</label>
                        <textarea name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-emerald-700 mb-1">{{ $sw ? 'Ujumbe wa Ruhusa *' : 'Doctor Clearance Note *' }}</label>
                        <input type="text" name="doctor_clearance_notes" required placeholder="{{ $sw ? 'Tayari kwa taratibu za kulazwa...' : 'Fit for residential intake...' }}" class="w-full rounded-lg border border-emerald-300 bg-emerald-50/40 px-3 py-2">
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docOpdClearanceDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ $sw ? 'Kamilisha & Tuma Mapokezi' : 'Save & Notify Intake' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Drawer 2: Medical Consultation --}}
    @if($selectedAdmission || $selectedOpdVisit)
        <div id="docConsultDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('docConsultDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Rekodi Ushauri wa Daktari' : 'Record Consultation' }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docConsultDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.consultations.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                    @csrf
                    @if($selectedAdmission)
                        <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                    @else
                        <input type="hidden" name="opd_consultation_id" value="{{ $selectedOpdVisit->id }}">
                    @endif
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Malalamiko *' : 'Chief Complaint *' }}</label>
                        <textarea name="chief_complaint" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Uchunguzi' : 'Clinical Findings' }}</label>
                        <textarea name="clinical_findings" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Utambuzi' : 'Diagnosis' }}</label>
                            <input type="text" name="diagnosis" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Rufaa' : 'Hospital Referral' }}</label>
                            <input type="text" name="hospital_referral_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mpango wa Matibabu' : 'Treatment Plan' }}</label>
                        <textarea name="treatment_plan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-emerald-700 mb-1">{{ $sw ? 'Ujumbe Salama wa Mzazi' : 'Guardian-Safe Summary' }}</label>
                        <textarea name="parent_safe_note" rows="2" class="w-full rounded-lg border border-emerald-300 bg-emerald-50/40 px-3 py-2"></textarea>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docConsultDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Drawer 3: Prescription (e-Rx -> MAR) --}}
    @if($selectedAdmission)
        <div id="docRxDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('docRxDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Andika Dawa kwenda MAR' : 'Prescribe to Nurse MAR' }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docRxDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.prescriptions.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                    @if($selectedClient->allergies)
                        <div class="mb-3 p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-center gap-2">
                            <span>&#9888;</span>
                            <strong>{{ __('shms.allergy_label') }}:</strong> {{ $selectedClient->allergies }}
                        </div>
                    @endif
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Dawa *' : 'Medication Name *' }}</label>
                        <input type="text" name="drug_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Stoo ya Famasia' : 'Pharmacy Stock Link' }}</label>
                            <select name="inventory_item_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">-- {{ $sw ? 'Hiari' : 'Optional' }} --</option>
                                @foreach($pharmacyItems as $pi)
                                    <option value="{{ $pi->id }}">{{ $pi->item_name }} ({{ number_format($pi->current_stock) }} {{ $pi->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kipimo' : 'Qty/Dose' }}</label>
                            <input type="number" name="qty_per_dose" value="1" min="0.1" step="0.5" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kipimo *' : 'Dosage *' }}</label>
                            <input type="text" name="dosage" required placeholder="500mg" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Njia *' : 'Route *' }}</label>
                            <select name="route" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                <option value="Oral">Oral</option>
                                <option value="IM">IM</option>
                                <option value="IV">IV</option>
                                <option value="Topical">Topical</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Muda wa Dozi' : 'Administration Slots' }}</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_morning" value="1" checked> {{ $sw ? 'Asubuhi' : 'Morning' }}</label>
                            <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_noon" value="1"> {{ $sw ? 'Mchana' : 'Noon' }}</label>
                            <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_evening" value="1" checked> {{ $sw ? 'Jioni' : 'Evening' }}</label>
                            <label class="flex items-center gap-2 p-2 rounded border border-slate-200 bg-slate-50"><input type="checkbox" name="freq_night" value="1"> {{ $sw ? 'Usiku' : 'Night' }}</label>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kuanzia *' : 'Start Date *' }}</label>
                            <input type="date" name="start_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Hadi *' : 'End Date *' }}</label>
                            <input type="date" name="end_date" value="{{ now()->addDays(7)->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelekezo' : 'Instructions' }}</label>
                        <input type="text" name="instructions" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Gharama ya Ziada' : 'Optional Charge' }}</label>
                        <select name="post_charge_tariff_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            <option value="">-- {{ $sw ? 'Hakuna Gharama' : 'No Extra Charge' }} --</option>
                            @foreach($chargeableTariffs as $t)
                                <option value="{{ $t->id }}">{{ $t->name }} (TZS {{ number_format($t->default_price) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docRxDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ $sw ? 'Tuma MAR' : 'Send to MAR' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Drawer 4: Lab Record --}}
    @if($selectedAdmission || $selectedOpdVisit)
        <div id="docLabDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('docLabDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Hifadhi Kipimo cha Maabara' : 'Record Lab Result' }}</h2>
                    <button type="button" onclick="closeShmsDrawer('docLabDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('clinical.doctor.labs.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
                    @csrf
                    @if($selectedAdmission)
                        <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                    @else
                        <input type="hidden" name="opd_consultation_id" value="{{ $selectedOpdVisit->id }}">
                    @endif
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Aina ya Kipimo *' : 'Test Type *' }}</label>
                            <select id="docLabTestSelect" name="test_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                @foreach($labTests as $lt)
                                    <option value="{{ $lt->code }}">{{ $lt->label(app()->getLocale()) }}</option>
                                @endforeach
                                <option value="other">{{ $sw ? 'Nyingine' : 'Other' }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tarehe *' : 'Tested Date *' }}</label>
                            <input type="date" name="tested_at" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maabara / Hospitali' : 'Lab Facility' }}</label>
                        <input type="text" name="facility_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Muhtasari wa Matokeo *' : 'Result Summary *' }}</label>
                        <input type="text" name="result_summary" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Ambatanisha Faili' : 'Attachment' }}</label>
                        <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-slate-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Gharama ya Ziada' : 'Optional Charge' }}</label>
                        <select name="post_charge_tariff_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            <option value="">-- {{ $sw ? 'Hakuna Gharama' : 'No Extra Charge' }} --</option>
                            @foreach($chargeableTariffs as $t)
                                <option value="{{ $t->id }}">{{ $t->name }} (TZS {{ number_format($t->default_price) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('docLabDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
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
</script>
@endsection
