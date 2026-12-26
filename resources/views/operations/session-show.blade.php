@extends('layouts.app')

@section('title', $session->topic . ' — ' . __('shms.nav_sub_ops_sessions') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $typeMatch = $sessionTypes->firstWhere('code', $session->session_type);
    $typeLabel = $typeMatch
        ? $typeMatch->label($locale)
        : preg_replace_callback('/\b(Aa|Na|Itp|Cbt)\b/i', fn ($m) => strtoupper($m[1]), ucwords(str_replace('_', ' ', strtolower((string) $session->session_type))));

    $presentCount = $session->attendances->where('attended', true)->count();
    $absentCount = $session->attendances->where('attended', false)->count();
    $activeCount = $session->attendances->where('attended', true)->where('participation_level', 'active')->count();
    $quietResistantCount = $session->attendances->where('attended', true)->whereIn('participation_level', ['quiet', 'resistant'])->count();
    $totalCount = $session->attendances->count() + $missingAdmissions->count();
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    {{-- Top Session Header --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md bg-teal-50 text-[#0F766E] border border-teal-200 text-[11px] font-bold">
                    {{ $typeLabel }}
                </span>
                <span class="px-2 py-0.5 rounded-md bg-slate-100 font-mono text-[11px] font-bold text-slate-700">
                    {{ $session->centre?->code }} &middot; {{ $session->centre?->name }}
                </span>
                <span class="font-mono text-xs text-slate-500">
                    {{ $session->session_date->format('d M Y') }} &middot; {{ substr((string) $session->start_time, 0, 5) }}–{{ substr((string) $session->end_time, 0, 5) }}
                </span>
            </div>
            <h1 class="text-xl font-bold text-[#0F172A]">{{ $session->topic }}</h1>
            <div class="text-xs text-slate-500">
                {{ __('shms.facilitator') }}: <strong class="text-slate-700">{{ $session->facilitator_name }}</strong>
                @if($session->logger) &middot; Logged by {{ $session->logger->name }} ({{ $session->created_at?->format('d M Y H:i') }}) @endif
            </div>
        </div>

        <a href="{{ route('operations.sessions') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shrink-0">
            &larr; {{ $sw ? 'Rudi kwenye Vikao' : 'Back to Sessions' }}
        </a>
    </div>

    {{-- 4 Compact Attendance Summary KPIs --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] font-bold uppercase text-slate-500">{{ $sw ? 'Waliohudhuria' : 'Present' }}</div>
            <div class="mt-1 text-xl font-extrabold font-mono text-[#0D9488]" id="kpiPresent">{{ $presentCount }} <span class="text-xs font-normal text-slate-400">/ {{ $totalCount }}</span></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] font-bold uppercase text-slate-500">{{ $sw ? 'Wasiokuwepo' : 'Absent' }}</div>
            <div class="mt-1 text-xl font-extrabold font-mono {{ $absentCount > 0 ? 'text-[#DC2626]' : 'text-slate-800' }}" id="kpiAbsent">{{ $absentCount }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] font-bold uppercase text-slate-500">{{ __('shms.participation_active') }}</div>
            <div class="mt-1 text-xl font-extrabold font-mono text-emerald-700">{{ $activeCount }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] font-bold uppercase text-slate-500">{{ __('shms.participation_quiet') }} / {{ __('shms.participation_resistant') }}</div>
            <div class="mt-1 text-xl font-extrabold font-mono {{ $quietResistantCount > 0 ? 'text-[#D97706]' : 'text-slate-800' }}">{{ $quietResistantCount }}</div>
        </div>
    </div>

    {{-- Live Interactive Attendance & Session Management Form --}}
    <form method="POST" action="{{ route('operations.sessions.update', $session) }}" class="space-y-4">
        @csrf
        @method('PUT')

        {{-- Attendance Table With Live Client Search + Status Filters --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <input type="search" id="liveSessionSearch" placeholder="{{ $sw ? 'Tafuta mkazi kwa jina, namba au kitanda...' : 'Search resident by name, code, or bed...' }}"
                           class="w-64 sm:w-72 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs focus:border-[#0D9488] outline-none">
                    <div class="flex items-center gap-1" id="sessionStatusPills">
                        <button type="button" data-sfilter="all" onclick="setSessionFilter('all')" class="sfilter-btn px-2.5 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">All ({{ $totalCount }})</button>
                        <button type="button" data-sfilter="present" onclick="setSessionFilter('present')" class="sfilter-btn px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 font-semibold cursor-pointer">Present</button>
                        <button type="button" data-sfilter="absent" onclick="setSessionFilter('absent')" class="sfilter-btn px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 font-semibold cursor-pointer">Absent</button>
                        <button type="button" data-sfilter="attention" onclick="setSessionFilter('attention')" class="sfilter-btn px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 font-semibold cursor-pointer">Quiet / Resistant</button>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="markVisibleAttendance(true)" class="text-[11px] font-semibold text-[#0D9488] hover:underline cursor-pointer">{{ $sw ? 'Weka Wote Wapo' : 'Mark Visible Present' }}</button>
                    <span class="text-slate-300">|</span>
                    <button type="button" onclick="markVisibleAttendance(false)" class="text-[11px] font-semibold text-slate-500 hover:underline cursor-pointer">{{ $sw ? 'Ondoa Wote' : 'Mark Visible Absent' }}</button>
                </div>
            </div>

            <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500 sticky top-0 z-10">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 w-24">{{ $sw ? 'Yupo' : 'Present' }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ $sw ? 'Mkazi' : 'Resident' }}</th>
                            <th scope="col" class="px-3 py-2.5 w-40">{{ __('shms.participation') }}</th>
                            <th scope="col" class="px-4 py-2.5">{{ $sw ? 'Maelezo Binafsi ya Kikao' : 'Per-Resident Remark / Observation' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($session->attendances->sortBy(fn ($a) => $a->client?->full_name ?? '') as $att)
                            @php
                                $c = $att->client;
                                $bed = $att->admission?->bed?->displayLabel();
                                $isPresent = (bool) $att->attended;
                                $lvl = $att->participation_level ?: ($isPresent ? 'active' : 'absent');
                            @endphp
                            <tr class="session-live-row transition {{ $isPresent ? 'bg-white hover:bg-slate-50/70' : 'bg-red-50/25 hover:bg-red-50/40' }}"
                                data-search="{{ strtolower(($c?->full_name ?? '') . ' ' . ($c?->client_code ?? '') . ' ' . ($bed ?? '')) }}"
                                data-present="{{ $isPresent ? '1' : '0' }}"
                                data-level="{{ $lvl }}">
                                <td class="px-4 py-2.5">
                                    <input type="hidden" name="admission_ids[]" value="{{ $att->admission_id }}">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="attended[{{ $att->admission_id }}]" value="1" @checked($isPresent)
                                               onchange="onAttendanceToggle(this)"
                                               class="live-att-cb w-4 h-4 rounded border-slate-300 text-[#0D9488] cursor-pointer">
                                        <span class="att-status-lbl text-[11px] font-bold {{ $isPresent ? 'text-emerald-700' : 'text-[#DC2626]' }}">
                                            {{ $isPresent ? 'Present' : 'Absent' }}
                                        </span>
                                    </label>
                                </td>
                                <td class="px-3 py-2.5">
                                    <a href="{{ route('clients.show', ['client' => $att->client_id, 'tab' => 'sessions']) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">
                                        {{ $c?->displayName() }}
                                    </a>
                                    <div class="font-mono text-[10.5px] text-slate-500">
                                        {{ $c?->client_code }}@if($bed) &middot; {{ $bed }}@endif
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <select name="participation[{{ $att->admission_id }}]" onchange="this.closest('tr').dataset.level = this.value"
                                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700">
                                        <option value="active" @selected($lvl === 'active')>{{ __('shms.participation_active') }}</option>
                                        <option value="quiet" @selected($lvl === 'quiet')>{{ __('shms.participation_quiet') }}</option>
                                        <option value="resistant" @selected($lvl === 'resistant')>{{ __('shms.participation_resistant') }}</option>
                                    </select>
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="text" name="remark[{{ $att->admission_id }}]" value="{{ $att->remark }}"
                                           placeholder="{{ $sw ? 'Andika maelezo mafupi (hiari)...' : 'Optional resident note (e.g. shared openly, arrived late)...' }}"
                                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0D9488] outline-none">
                                </td>
                            </tr>
                        @endforeach

                        @foreach($missingAdmissions as $mAdm)
                            <tr class="session-live-row bg-amber-50/20 hover:bg-amber-50/40"
                                data-search="{{ strtolower(($mAdm->client?->full_name ?? '') . ' ' . ($mAdm->client?->client_code ?? '') . ' ' . ($mAdm->bed?->displayLabel() ?? '')) }}"
                                data-present="0"
                                data-level="absent">
                                <td class="px-4 py-2.5">
                                    <input type="hidden" name="admission_ids[]" value="{{ $mAdm->id }}">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="attended[{{ $mAdm->id }}]" value="1"
                                               onchange="onAttendanceToggle(this)"
                                               class="live-att-cb w-4 h-4 rounded border-slate-300 text-[#0D9488] cursor-pointer">
                                        <span class="att-status-lbl text-[11px] font-bold text-[#DC2626]">Absent</span>
                                    </label>
                                </td>
                                <td class="px-3 py-2.5">
                                    <a href="{{ route('clients.show', ['client' => $mAdm->client_id, 'tab' => 'sessions']) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">
                                        {{ $mAdm->client?->displayName() }}
                                    </a>
                                    <div class="font-mono text-[10.5px] text-slate-500">
                                        {{ $mAdm->client?->client_code }} &middot; <span class="text-amber-700 font-sans font-semibold">Newly Admitted</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <select name="participation[{{ $mAdm->id }}]" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700">
                                        <option value="active">{{ __('shms.participation_active') }}</option>
                                        <option value="quiet">{{ __('shms.participation_quiet') }}</option>
                                        <option value="resistant">{{ __('shms.participation_resistant') }}</option>
                                    </select>
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="text" name="remark[{{ $mAdm->id }}]" placeholder="Optional resident note..."
                                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-[#0D9488] outline-none">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Editable Session Summary & Save Footer --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] space-y-4 text-xs">
            <div class="font-bold text-sm text-[#0F172A]">{{ $sw ? 'Muhtasari wa Kikao & Muda' : 'Session Details & Wrap-Up Summary' }}</div>
            <div class="grid sm:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_topic') }} *</label>
                    <input type="text" name="topic" value="{{ old('topic', $session->topic) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.facilitator') }} *</label>
                    <input type="text" name="facilitator_name" value="{{ old('facilitator_name', $session->facilitator_name) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.start') }}</label>
                        <input type="time" name="start_time" value="{{ substr((string) $session->start_time, 0, 5) }}" required class="w-full rounded-xl border border-slate-300 px-2 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.end') }}</label>
                        <input type="time" name="end_time" value="{{ substr((string) $session->end_time, 0, 5) }}" required class="w-full rounded-xl border border-slate-300 px-2 py-2 font-mono">
                    </div>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_notes') }}</label>
                <textarea name="summary_notes" rows="3" placeholder="Summary of group discussion, attendance issues, and next session follow-up..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">{{ old('summary_notes', $session->summary_notes) }}</textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer transition">
                    {{ $sw ? 'Hifadhi Mahudhurio & Log ya Kikao' : 'Save Attendance & Session Log' }}
                </button>
            </div>
        </div>
    </form>

    {{-- Complete Session Audit Log (Who Created, Who Updated, Attendance Counts & Timestamps) --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-[#0F172A]">{{ $sw ? 'Historia / Log za Kikao Hiki' : 'Session Activity & Audit Log' }}</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $sessionLogs->count() }} {{ $sw ? 'kumbukumbu' : 'entries' }}</span>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($sessionLogs as $log)
                @php
                    $meta = is_array($log->new_values) ? $log->new_values : [];
                    $actionLabel = match ($log->action) {
                        'session.logged' => 'Session Created & Initial Attendance Logged',
                        'session.updated' => 'Attendance & Session Notes Updated',
                        default => ucwords(str_replace(['.', '_'], ' ', (string) $log->action)),
                    };
                @endphp
                <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-[#0F172A]">{{ $actionLabel }}</span>
                        <span class="text-slate-500 ml-1.5">by <strong class="text-slate-700">{{ $log->user?->name ?? 'System' }}</strong></span>
                        @if(isset($meta['attended_count']))
                            <span class="ml-2 px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] font-mono text-[10.5px] font-bold">
                                Present: {{ $meta['attended_count'] }}@if(isset($meta['absent_count'])) &middot; Absent: {{ $meta['absent_count'] }}@endif
                            </span>
                        @endif
                    </div>
                    <span class="font-mono text-[11px] text-slate-400">{{ $log->created_at?->format('d M Y H:i') }}</span>
                </div>
            @empty
                <div class="px-4 py-6 text-center text-slate-500">
                    Session created on {{ $session->created_at?->format('d M Y H:i') }} by {{ $session->logger?->name ?? $session->facilitator_name }}.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentSessionFilter = 'all';

function applySessionRowFilters() {
    const q = (document.getElementById('liveSessionSearch')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.session-live-row').forEach(row => {
        const matchesQuery = !q || (row.dataset.search || '').includes(q);
        const isPresent = row.dataset.present === '1';
        const lvl = row.dataset.level || '';
        let matchesFilter = true;
        if (currentSessionFilter === 'present') matchesFilter = isPresent;
        else if (currentSessionFilter === 'absent') matchesFilter = !isPresent;
        else if (currentSessionFilter === 'attention') matchesFilter = isPresent && (lvl === 'quiet' || lvl === 'resistant');
        row.classList.toggle('hidden', !(matchesQuery && matchesFilter));
    });
}

function setSessionFilter(filter) {
    currentSessionFilter = filter;
    document.querySelectorAll('.sfilter-btn').forEach(btn => {
        const active = btn.dataset.sfilter === filter;
        btn.className = active
            ? 'sfilter-btn px-2.5 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer'
            : 'sfilter-btn px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 font-semibold cursor-pointer';
    });
    applySessionRowFilters();
}

function refreshLiveCounters() {
    const all = document.querySelectorAll('.live-att-cb');
    const present = document.querySelectorAll('.live-att-cb:checked').length;
    const absent = all.length - present;
    const kp = document.getElementById('kpiPresent');
    const ka = document.getElementById('kpiAbsent');
    if (kp) kp.innerHTML = present + ' <span class="text-xs font-normal text-slate-400">/ ' + all.length + '</span>';
    if (ka) ka.textContent = absent;
}

function onAttendanceToggle(cb) {
    const row = cb.closest('tr');
    const lbl = row.querySelector('.att-status-lbl');
    row.dataset.present = cb.checked ? '1' : '0';
    row.classList.toggle('bg-red-50/25', !cb.checked);
    row.classList.toggle('bg-white', cb.checked);
    if (lbl) {
        lbl.textContent = cb.checked ? 'Present' : 'Absent';
        lbl.className = 'att-status-lbl text-[11px] font-bold ' + (cb.checked ? 'text-emerald-700' : 'text-[#DC2626]');
    }
    refreshLiveCounters();
}

function markVisibleAttendance(checked) {
    document.querySelectorAll('.session-live-row:not(.hidden) .live-att-cb').forEach(cb => {
        cb.checked = checked;
        onAttendanceToggle(cb);
    });
}

(function () {
    const input = document.getElementById('liveSessionSearch');
    if (input) input.addEventListener('input', applySessionRowFilters);
})();
</script>
@endpush
