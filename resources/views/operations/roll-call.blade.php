@extends('layouts.app')

@section('title', __('shms.nav_roll_call') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canOverride = auth()->user()->hasPermission('operations.override');
    $isSubmitted = (bool) ($isSubmitted ?? $existingLogs->isNotEmpty());
    $isReadOnlyReport = $isSubmitted && !($editMode ?? false);
    $isCorrectionMode = $isSubmitted && ($editMode ?? false) && $canOverride;
    $isDateLockedBeforeSubmit = !$isSubmitted && (bool) $isTimeLocked;

    $dateDisplay = \Carbon\Carbon::parse($rollDate)->format('D, d M Y');
    $centreName = $accessibleCentres->where('id', $centreId)->first()->name ?? (string) $centreId;
    $shiftLabel = $shift === 'evening' ? ($sw ? 'Zamu ya Jioni (PM)' : 'Evening Shift (PM)') : ($sw ? 'Zamu ya Asubuhi (AM)' : 'Morning Shift (AM)');

    $statuses = [
        'present' => ['label' => __('shms.present'), 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'active' => 'bg-emerald-600 text-white border-emerald-600'],
        'sick' => ['label' => __('shms.sick'), 'badge' => 'bg-amber-50 text-amber-800 border-amber-200', 'active' => 'bg-[#D97706] text-white border-[#D97706]'],
        'hospital' => ['label' => __('shms.hospital'), 'badge' => 'bg-rose-50 text-rose-700 border-rose-200', 'active' => 'bg-rose-600 text-white border-rose-600'],
        'authorized_leave' => ['label' => __('shms.authorized_leave'), 'badge' => 'bg-sky-50 text-sky-800 border-sky-200', 'active' => 'bg-[#0F172A] text-white border-[#0F172A]'],
        'absent_missing' => ['label' => __('shms.absent_missing'), 'badge' => 'bg-red-100 text-[#DC2626] border-red-300', 'active' => 'bg-[#DC2626] text-white border-[#DC2626]'],
    ];
    $totalCount = $admissions->count();
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-16">
    {{-- Header + Date / Shift Switcher --}}
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <div>
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">{{ __('shms.nav_roll_call') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ $dateDisplay }} &middot; {{ $shiftLabel }} &middot; {{ $centreName }}</p>
        </div>

        <form method="GET" action="{{ route('operations.roll-call') }}" class="flex flex-wrap items-center gap-2 text-xs">
            @if($accessibleCentres->count() > 1)
                <select name="centre_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
            @else
                <input type="hidden" name="centre_id" value="{{ $centreId }}">
            @endif
            <input type="date" name="roll_date" value="{{ $rollDate }}" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 bg-white font-mono">
            <div class="inline-flex rounded-xl bg-white border border-slate-200 p-0.5 font-bold">
                <button type="submit" name="shift" value="morning" class="px-3 py-1.5 rounded-lg cursor-pointer {{ $shift === 'morning' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-50' }}">AM (Morning)</button>
                <button type="submit" name="shift" value="evening" class="px-3 py-1.5 rounded-lg cursor-pointer {{ $shift === 'evening' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-50' }}">PM (Evening)</button>
            </div>
        </form>
    </div>

    {{-- =====================================================================
         STATE A: ALREADY SUBMITTED & LOCKED -> CLEAN READ-ONLY REPORT VIEW!
         ===================================================================== --}}
    @if($isReadOnlyReport)
        @php
            $sum = $rollSummary ?? ['total' => $totalCount, 'present' => 0, 'sick' => 0, 'hospital' => 0, 'authorized_leave' => 0, 'absent_missing' => 0];
            $presentPct = $sum['total'] > 0 ? (int) round(($sum['present'] / $sum['total']) * 100) : 0;
        @endphp

        {{-- Submitted & Locked Confirmation Banner --}}
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-emerald-950">
                        {{ $shiftLabel }} — {{ $sw ? 'Imekamilika na Kufungwa (Locked)' : 'Submitted & Locked' }}
                    </div>
                    <div class="text-emerald-800 mt-0.5">
                        Recorded By: <strong>{{ $sum['recorded_by'] ?? 'Supervisor' }}</strong>
                        @if(!empty($sum['recorded_at']))
                            &middot; At <span class="font-mono font-semibold">{{ $sum['recorded_at']->format('d M Y, H:i') }}</span>
                        @endif
                        &middot; {{ $centreName }}
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 no-print">
                <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-emerald-300 bg-white hover:bg-emerald-100/50 text-emerald-900 font-bold cursor-pointer">
                    Print Roll Call Sheet
                </button>
                @if($canOverride)
                    <a href="{{ route('operations.roll-call', ['centre_id' => $centreId, 'roll_date' => $rollDate, 'shift' => $shift, 'edit' => 1]) }}"
                       class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold">
                        Amend / Correct (Audit)
                    </a>
                @endif
            </div>
        </div>

        {{-- 4 Clear Summary KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="bg-white border border-slate-200 rounded-2xl p-4">
                <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Present On-Site</div>
                <div class="mt-1 font-mono text-2xl font-extrabold text-emerald-700">{{ $sum['present'] }} <span class="text-xs text-slate-400 font-semibold">/ {{ $sum['total'] }} ({{ $presentPct }}%)</span></div>
            </div>
            <div class="bg-white border {{ ($sum['sick'] + $sum['hospital']) > 0 ? 'border-amber-300' : 'border-slate-200' }} rounded-2xl p-4">
                <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Sick / Hospital</div>
                <div class="mt-1 font-mono text-2xl font-extrabold {{ ($sum['sick'] + $sum['hospital']) > 0 ? 'text-[#D97706]' : 'text-slate-700' }}">{{ $sum['sick'] + $sum['hospital'] }}</div>
                <div class="text-[11px] text-slate-500">Sick: {{ $sum['sick'] }} &middot; Hospital: {{ $sum['hospital'] }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4">
                <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Authorized Leave / Pass</div>
                <div class="mt-1 font-mono text-2xl font-extrabold text-sky-700">{{ $sum['authorized_leave'] }}</div>
            </div>
            <div class="bg-white border {{ $sum['absent_missing'] > 0 ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} rounded-2xl p-4">
                <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Absent / Missing</div>
                <div class="mt-1 font-mono text-2xl font-extrabold {{ $sum['absent_missing'] > 0 ? 'text-[#DC2626]' : 'text-emerald-700' }}">{{ $sum['absent_missing'] }}</div>
            </div>
        </div>

        {{-- Exceptions Spotlight (Only Non-Present Residents — Seen Instantly!) --}}
        @if(($exceptionRows ?? collect())->isNotEmpty())
            <div class="bg-white border border-amber-300 rounded-2xl overflow-hidden text-xs">
                <div class="px-5 py-3 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
                    <h2 class="font-extrabold text-amber-950 uppercase tracking-wider text-[11px]">
                        Exceptions Requiring Attention ({{ $exceptionRows->count() }})
                    </h2>
                    <span class="text-[11px] text-amber-800">Residents not marked Present on this shift</span>
                </div>
                <div class="divide-y divide-amber-100">
                    @foreach($exceptionRows as $exAdm)
                        @php $exLog = $existingLogs->get($exAdm->id); @endphp
                        <div class="px-5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('clients.show', $exAdm->client_id) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">{{ $exAdm->client->displayName() }}</a>
                                <span class="font-mono text-[11px] text-slate-500 ml-1.5">{{ $exAdm->client->client_code }} &middot; {{ $exAdm->bed?->displayLabel() ?? 'No Bed' }}</span>
                                @if($exLog?->note)
                                    <div class="text-[11px] text-slate-600 mt-0.5">Note: {{ $exLog->note }}</div>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-lg border font-bold text-[10.5px] {{ $statuses[$exLog->status]['badge'] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $statuses[$exLog->status]['label'] ?? strtoupper($exLog->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Read-Only Attendance Register (Searchable & Grouped by Room — ZERO Editable Buttons!) --}}
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 no-print">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" onclick="filterReportRows('all', this)" class="rc-rep-chip px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">All ({{ $totalCount }})</button>
                    <button type="button" onclick="filterReportRows('exceptions', this)" class="rc-rep-chip px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold cursor-pointer">Exceptions ({{ ($exceptionRows ?? collect())->count() }})</button>
                    <button type="button" onclick="filterReportRows('present', this)" class="rc-rep-chip px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold cursor-pointer">Present ({{ $sum['present'] }})</button>
                </div>
                <input type="search" oninput="searchReportRows(this.value)" placeholder="Search resident, room, or code..." class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs min-w-[220px] focus:border-[#0D9488] outline-none">
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] uppercase text-slate-500 font-bold">
                        <tr>
                            <th class="py-2.5 px-4">Resident</th>
                            <th class="py-2.5 px-3">Room / Bed</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-4">Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($admissionsByRoom as $roomName => $roomAdms)
                            @php
                                $rk = 'rep-' . md5((string) $roomName);
                                $roomPresent = $roomAdms->filter(fn ($a) => $existingLogs->get($a->id)?->status === 'present')->count();
                            @endphp
                            <tr class="rc-rep-room bg-slate-50/90 border-y border-slate-200" data-rep-room="{{ $rk }}">
                                <td colspan="4" class="py-2 px-4 font-bold text-[#0F172A] text-[11px] uppercase tracking-wider">
                                    {{ $roomName }} <span class="font-mono font-normal text-slate-500 ml-1">({{ $roomPresent }}/{{ $roomAdms->count() }} Present)</span>
                                </td>
                            </tr>
                            @foreach($roomAdms as $adm)
                                @php
                                    $log = $existingLogs->get($adm->id);
                                    $st = $log?->status ?? 'not_recorded';
                                    $stMeta = $statuses[$st] ?? ['label' => 'Not Recorded', 'badge' => 'bg-slate-100 text-slate-500 border-slate-200'];
                                @endphp
                                <tr class="rc-rep-row hover:bg-slate-50/60" data-rep-room="{{ $rk }}" data-rep-status="{{ $st }}" data-rep-search="{{ strtolower($adm->client->displayName().' '.$adm->client->client_code.' '.$roomName) }}">
                                    <td class="py-2.5 px-4">
                                        <div class="font-bold text-[#0F172A]">{{ $adm->client->displayName() }}</div>
                                        <div class="font-mono text-[10.5px] text-slate-400">{{ $adm->client->client_code }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-slate-600">{{ $adm->bed?->displayLabel() ?? '—' }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2.5 py-0.5 rounded-md border text-[10.5px] font-bold {{ $stMeta['badge'] }}">{{ $stMeta['label'] }}</span>
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-600">{{ $log?->note ?: '—' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <script>
        let rcRepFilter = 'all';
        let rcRepQuery = '';
        function applyReportFilter() {
            document.querySelectorAll('.rc-rep-row').forEach(r => {
                const st = r.dataset.repStatus;
                const matchFilter = rcRepFilter === 'all' || (rcRepFilter === 'exceptions' ? st !== 'present' : st === rcRepFilter);
                const matchSearch = !rcRepQuery || (r.dataset.repSearch || '').includes(rcRepQuery);
                r.classList.toggle('hidden', !(matchFilter && matchSearch));
            });
            document.querySelectorAll('.rc-rep-room').forEach(h => {
                const rk = h.dataset.repRoom;
                const anyVis = Array.from(document.querySelectorAll('.rc-rep-row[data-rep-room="' + rk + '"]')).some(r => !r.classList.contains('hidden'));
                h.classList.toggle('hidden', !anyVis);
            });
        }
        function filterReportRows(mode, btn) {
            rcRepFilter = mode;
            document.querySelectorAll('.rc-rep-chip').forEach(b => {
                b.className = 'rc-rep-chip px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold cursor-pointer';
            });
            btn.className = 'rc-rep-chip px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer';
            applyReportFilter();
        }
        function searchReportRows(q) {
            rcRepQuery = (q || '').trim().toLowerCase();
            applyReportFilter();
        }
        </script>

    {{-- =====================================================================
         STATE B: TAKING ROLL CALL (NOT YET SUBMITTED) OR AUDITED CORRECTION MODE
         ===================================================================== --}}
    @else
        @if($isCorrectionMode)
            <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="text-sm font-extrabold text-amber-950">Audited Correction Mode — {{ $shiftLabel }}</div>
                    <p class="text-amber-900 mt-0.5">You are amending an already-submitted Roll Call. A mandatory reason is required and logged permanently in the Audit Trail.</p>
                </div>
                <a href="{{ route('operations.roll-call', ['centre_id' => $centreId, 'roll_date' => $rollDate, 'shift' => $shift]) }}" class="px-3.5 py-2 rounded-xl border border-amber-300 bg-white text-amber-950 font-bold">
                    Cancel Correction
                </a>
            </div>
        @elseif($isDateLockedBeforeSubmit && !$canOverride)
            <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 text-xs text-amber-950 font-semibold">
                {{ __('shms.roll_call_locked') }} — Supervisor/Manager override permission is required to record roll call for a locked date.
            </div>
        @else
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div>
                    <div class="text-sm font-extrabold text-[#0F172A]">
                        {{ $shiftLabel }} — {{ $sw ? 'Bado Haijawasilishwa (Not Yet Submitted)' : 'Not Yet Submitted' }}
                    </div>
                    <p class="text-slate-600 mt-0.5">
                        {{ $sw ? 'Hatua 1: Thibitisha kila chumba ("✓ Room Present") au weka Sick / Leave / Missing. Hatua 2: Bofya "Submit & Lock Roll Call".' : 'Step 1: Confirm each room ("✓ Room Present") or mark exceptions. Step 2: Click "Submit & Lock Roll Call".' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="rcMarkAllPresentNow()" class="px-3.5 py-2 rounded-xl border border-emerald-300 bg-white hover:bg-emerald-50 text-emerald-800 font-bold cursor-pointer">
                        &#10003; Mark All Remaining Present
                    </button>
                    <button type="button" onclick="rcSubmitCheck()" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                        Submit &amp; Lock Roll Call &rarr;
                    </button>
                </div>
            </div>
        @endif

        {{-- Search & Quick Filter Bar --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
            <input type="search" id="rcSearch" placeholder="Search resident name, SH code, or room..."
                   class="flex-1 min-w-[220px] rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3.5 py-2 focus:border-[#0D9488] outline-none">
            <div class="flex flex-wrap items-center gap-1">
                <button type="button" data-filter="all" class="rc-filter-chip px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">All ({{ $totalCount }})</button>
                <button type="button" data-filter="pending" class="rc-filter-chip px-3 py-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-900 font-semibold cursor-pointer">Not Checked</button>
                <button type="button" data-filter="exceptions" class="rc-filter-chip px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold cursor-pointer">Exceptions Only</button>
            </div>
        </div>

        <form id="rollCallForm" method="POST" action="{{ route('operations.roll-call.store') }}" class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="roll_date" value="{{ $rollDate }}">
            <input type="hidden" name="shift" value="{{ $shift }}">

            @if($isCorrectionMode || ($isDateLockedBeforeSubmit && $canOverride))
                <div class="px-5 py-3.5 bg-amber-50 border-b border-amber-200">
                    <label for="overrideReasonInput" class="block font-bold text-amber-950 mb-1">Mandatory Correction / Override Reason *</label>
                    <input id="overrideReasonInput" type="text" name="override_reason" value="{{ old('override_reason') }}" required
                           placeholder="e.g. Resident returned from clinic escort; correcting morning status..."
                           class="w-full rounded-xl border border-amber-300 bg-white px-3.5 py-2 focus:border-[#0D9488] outline-none">
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] uppercase text-slate-500 font-bold">
                        <tr>
                            <th class="py-3 px-4">Resident</th>
                            <th class="py-3 px-3">Bed</th>
                            <th class="py-3 px-3">Attendance Status</th>
                            <th class="py-3 px-4">Note (Optional)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($admissionsByRoom as $roomName => $roomAdms)
                            @php $rk = 'rm-' . md5((string) $roomName); @endphp
                            <tr class="rc-room-header bg-slate-100/90 border-y border-slate-200" data-room-group="{{ $rk }}">
                                <td colspan="4" class="py-2.5 px-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="font-extrabold text-[#0F172A] text-xs uppercase tracking-wide">{{ $roomName }}</span>
                                            <span class="rc-room-counter px-2 py-0.5 rounded-full bg-white border border-slate-200 font-mono text-[10.5px] font-bold text-slate-600" data-room-counter="{{ $rk }}">0 / {{ $roomAdms->count() }} checked</span>
                                        </div>
                                        @if(!$isDateLockedBeforeSubmit || $canOverride)
                                            <button type="button" onclick="rcMarkRoomPresent('{{ $rk }}')"
                                                    class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                                                &#10003; All Present in {{ $roomName }}
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @foreach($roomAdms as $adm)
                                @php
                                    $existingLog = $existingLogs->get($adm->id);
                                    $activePass = isset($activeHomePasses) ? $activeHomePasses->get($adm->id) : null;
                                    // Do NOT falsely pre-mark everyone Present before roll call is taken!
                                    $initialStatus = $existingLog?->status ?? ($activePass ? 'authorized_leave' : '');
                                    $existingNote = $existingLog?->note ?? ($activePass ? ('On Home Pass — Due ' . ($activePass->expected_return_at?->format('d M H:i') ?? 'TBD')) : '');
                                @endphp
                                <tr class="rc-row hover:bg-slate-50/70 {{ $initialStatus === '' ? 'bg-amber-50/15' : '' }}" data-room="{{ $rk }}" data-id="{{ $adm->id }}" data-name="{{ strtolower($adm->client->displayName().' '.$adm->client->client_code.' '.$roomName) }}">
                                    <td class="py-2.5 px-4 whitespace-nowrap">
                                        <div class="font-bold text-[#0F172A]">
                                            {{ $adm->client->displayName() }}
                                            @if($activePass)
                                                <span class="ml-1 px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 text-[9.5px] font-bold">ON HOME PASS</span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-[10.5px] text-slate-400">{{ $adm->client->client_code }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">{{ $adm->bed?->bed_label ?? '—' }}</td>
                                    <td class="py-2.5 px-3">
                                        <div class="rc-segmented inline-flex flex-wrap gap-1">
                                            @foreach($statuses as $val => $meta)
                                                @php $isSel = $initialStatus === $val; @endphp
                                                <button type="button"
                                                        onclick="rcPickStatus(this, '{{ $adm->id }}', '{{ $val }}')"
                                                        data-status="{{ $val }}"
                                                        data-active-cls="{{ $meta['active'] }}"
                                                        class="rc-status-btn px-2.5 py-1.5 rounded-lg border text-[11px] font-bold transition cursor-pointer {{ $isSel ? $meta['active'] : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                                                    {{ $meta['label'] }}
                                                </button>
                                            @endforeach
                                            <input type="hidden" name="statuses[{{ $adm->id }}]" value="{{ $initialStatus }}" class="rc-status-input">
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <input type="text" name="notes[{{ $adm->id }}]" value="{{ $existingNote }}" placeholder="Optional remark..."
                                               class="w-full min-w-[160px] rounded-lg border border-slate-200 bg-slate-50 focus:bg-white px-2.5 py-1.5 text-[11px] focus:border-[#0D9488] outline-none">
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-slate-400">No active residents in this centre.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Impossible-to-Miss Sticky Submit & Lock Bar --}}
            <div class="sticky bottom-0 z-30 bg-white/95 backdrop-blur border-t-2 border-slate-200 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 shadow-lg">
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span class="font-bold text-[#0F172A]">Checked: <strong id="rcCheckedCount" class="font-mono text-[#0D9488]">0</strong> / {{ $totalCount }}</span>
                    <span class="text-slate-300">|</span>
                    <span class="text-emerald-700 font-semibold">Present: <strong id="rcCntPresent" class="font-mono">0</strong></span>
                    <span class="text-[#D97706] font-semibold">Sick/Hosp: <strong id="rcCntSick" class="font-mono">0</strong></span>
                    <span class="text-sky-700 font-semibold">Leave: <strong id="rcCntLeave" class="font-mono">0</strong></span>
                    <span class="text-[#DC2626] font-semibold">Missing: <strong id="rcCntMissing" class="font-mono">0</strong></span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span id="rcPendingWarn" class="hidden text-[11px] font-bold text-[#D97706]"></span>
                    <button type="button" onclick="rcSubmitCheck()" @disabled($isDateLockedBeforeSubmit && !$canOverride)
                            class="px-5 py-2.5 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] disabled:opacity-50 text-white text-xs font-extrabold cursor-pointer shadow-xs">
                        {{ $isCorrectionMode ? 'Save Audited Correction' : 'Submit & Lock ' . ($shift === 'evening' ? 'PM' : 'AM') . ' Roll Call →' }}
                    </button>
                </div>
            </div>
        </form>

        <script>
        function rcApplyBtnState(row, status) {
            const inp = row.querySelector('input.rc-status-input');
            inp.value = status;
            row.classList.toggle('bg-amber-50/15', status === '');
            row.querySelectorAll('.rc-status-btn').forEach(b => {
                const isAct = b.dataset.status === status;
                b.className = 'rc-status-btn px-2.5 py-1.5 rounded-lg border text-[11px] font-bold transition cursor-pointer ' +
                    (isAct ? b.dataset.activeCls : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50');
            });
        }

        function rcRecount() {
            let checked = 0, present = 0, sick = 0, leave = 0, missing = 0;
            const roomTotals = {}, roomChecked = {};

            document.querySelectorAll('.rc-row').forEach(row => {
                const rk = row.dataset.room;
                roomTotals[rk] = (roomTotals[rk] || 0) + 1;
                const val = row.querySelector('input.rc-status-input')?.value || '';
                if (val !== '') {
                    checked++;
                    roomChecked[rk] = (roomChecked[rk] || 0) + 1;
                    if (val === 'present') present++;
                    else if (val === 'sick' || val === 'hospital') sick++;
                    else if (val === 'authorized_leave') leave++;
                    else if (val === 'absent_missing') missing++;
                }
            });

            document.getElementById('rcCheckedCount').textContent = checked;
            document.getElementById('rcCntPresent').textContent = present;
            document.getElementById('rcCntSick').textContent = sick;
            document.getElementById('rcCntLeave').textContent = leave;
            document.getElementById('rcCntMissing').textContent = missing;

            document.querySelectorAll('[data-room-counter]').forEach(el => {
                const rk = el.dataset.roomCounter;
                const c = roomChecked[rk] || 0;
                const t = roomTotals[rk] || 0;
                el.textContent = c === t && t > 0 ? (c + ' / ' + t + ' Done ✓') : (c + ' / ' + t + ' checked');
                el.className = 'rc-room-counter px-2 py-0.5 rounded-full border font-mono text-[10.5px] font-bold ' +
                    (c === t && t > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-white border-slate-200 text-slate-600');
            });
        }

        function rcPickStatus(btn, admId, status) {
            const row = btn.closest('.rc-row');
            rcApplyBtnState(row, status);
            rcRecount();
        }

        function rcMarkRoomPresent(roomKey) {
            document.querySelectorAll('.rc-row[data-room="' + roomKey + '"]').forEach(row => {
                const cur = row.querySelector('input.rc-status-input')?.value || '';
                if (cur === '') rcApplyBtnState(row, 'present');
            });
            rcRecount();
        }

        function rcMarkAllPresentNow() {
            document.querySelectorAll('.rc-row').forEach(row => {
                const cur = row.querySelector('input.rc-status-input')?.value || '';
                if (cur === '') rcApplyBtnState(row, 'present');
            });
            rcRecount();
        }

        function rcSubmitCheck() {
            const unchecked = Array.from(document.querySelectorAll('.rc-row')).filter(r => (r.querySelector('input.rc-status-input')?.value || '') === '');
            const warnEl = document.getElementById('rcPendingWarn');
            if (unchecked.length > 0) {
                if (confirm(unchecked.length + ' resident(s) are not checked yet. Mark all remaining ' + unchecked.length + ' as Present and Submit & Lock Roll Call?')) {
                    unchecked.forEach(r => rcApplyBtnState(r, 'present'));
                    rcRecount();
                } else {
                    if (warnEl) {
                        warnEl.textContent = unchecked.length + ' resident(s) still unchecked.';
                        warnEl.classList.remove('hidden');
                    }
                    unchecked[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
            }
            document.getElementById('rollCallForm').requestSubmit();
        }

        function rcSyncRoomHeaders() {
            document.querySelectorAll('.rc-room-header').forEach(hdr => {
                const rk = hdr.dataset.roomGroup;
                const anyVis = Array.from(document.querySelectorAll('.rc-row[data-room="' + rk + '"]')).some(r => !r.classList.contains('hidden'));
                hdr.classList.toggle('hidden', !anyVis);
            });
        }

        document.getElementById('rcSearch')?.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.rc-row').forEach(row => {
                row.classList.toggle('hidden', !!(q && !(row.dataset.name || '').includes(q)));
            });
            rcSyncRoomHeaders();
        });

        document.querySelectorAll('.rc-filter-chip').forEach(chip => {
            chip.addEventListener('click', function () {
                document.querySelectorAll('.rc-filter-chip').forEach(c => {
                    c.className = 'rc-filter-chip px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold cursor-pointer';
                });
                this.className = 'rc-filter-chip px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer';
                const f = this.dataset.filter;
                document.querySelectorAll('.rc-row').forEach(row => {
                    const val = row.querySelector('input.rc-status-input')?.value || '';
                    const hide = f === 'pending' ? val !== '' : (f === 'exceptions' ? (val === '' || val === 'present') : false);
                    row.classList.toggle('hidden', hide);
                });
                rcSyncRoomHeaders();
            });
        });

        document.addEventListener('DOMContentLoaded', rcRecount);
        </script>
    @endif
</div>
@endsection
