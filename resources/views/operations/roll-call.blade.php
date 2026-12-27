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
    $shiftLabel = $shift === 'evening' ? ($sw ? 'Jioni (PM)' : 'Evening (PM)') : ($sw ? 'Asubuhi (AM)' : 'Morning (AM)');

    $statusBadges = [
        'present' => ['label' => __('shms.present'), 'cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'sick' => ['label' => __('shms.sick'), 'cls' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'hospital' => ['label' => __('shms.hospital'), 'cls' => 'bg-rose-50 text-rose-700 border-rose-200'],
        'authorized_leave' => ['label' => __('shms.authorized_leave'), 'cls' => 'bg-sky-50 text-sky-800 border-sky-200'],
        'absent_missing' => ['label' => __('shms.absent_missing'), 'cls' => 'bg-red-100 text-[#DC2626] border-red-300'],
    ];
    $totalCount = $admissions->count();
@endphp

<div class="max-w-5xl mx-auto space-y-4 pb-16">
    {{-- Single Clean Top Header (Title + Date + AM/PM Switcher) --}}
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
                <button type="submit" name="shift" value="morning" class="px-3 py-1.5 rounded-lg cursor-pointer {{ $shift === 'morning' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-50' }}">AM</button>
                <button type="submit" name="shift" value="evening" class="px-3 py-1.5 rounded-lg cursor-pointer {{ $shift === 'evening' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-50' }}">PM</button>
            </div>
        </form>
    </div>

    {{-- =====================================================================
         STATE 1: SUBMITTED & LOCKED -> CLEAN READ-ONLY REPORT
         ===================================================================== --}}
    @if($isReadOnlyReport)
        @php
            $sum = $rollSummary ?? ['total' => $totalCount, 'present' => 0, 'sick' => 0, 'hospital' => 0, 'authorized_leave' => 0, 'absent_missing' => 0];
            $presentPct = $sum['total'] > 0 ? (int) round(($sum['present'] / $sum['total']) * 100) : 0;
        @endphp

        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <div>
                    <div class="font-extrabold text-emerald-950 text-sm">{{ $shiftLabel }} — Submitted &amp; Locked</div>
                    <div class="text-emerald-800">
                        Recorded by <strong>{{ $sum['recorded_by'] ?? 'Supervisor' }}</strong>
                        @if(!empty($sum['recorded_at'])) at <span class="font-mono">{{ $sum['recorded_at']->format('d M Y, H:i') }}</span>@endif
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 no-print">
                <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl border border-emerald-300 bg-white hover:bg-emerald-100/50 text-emerald-900 font-bold cursor-pointer">Print</button>
                @if($canOverride)
                    <a href="{{ route('operations.roll-call', ['centre_id' => $centreId, 'roll_date' => $rollDate, 'shift' => $shift, 'edit' => 1]) }}" class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold">Amend (Audit)</a>
                @endif
            </div>
        </div>

        {{-- 4 Compact Summary Counts --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div class="bg-white border border-slate-200 rounded-2xl p-3.5">
                <div class="text-[10.5px] font-bold uppercase text-slate-400">Present</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-emerald-700">{{ $sum['present'] }} <span class="text-xs text-slate-400 font-semibold">/ {{ $sum['total'] }} ({{ $presentPct }}%)</span></div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-3.5">
                <div class="text-[10.5px] font-bold uppercase text-slate-400">Sick / Hospital</div>
                <div class="mt-1 font-mono text-xl font-extrabold {{ ($sum['sick'] + $sum['hospital']) > 0 ? 'text-[#D97706]' : 'text-slate-700' }}">{{ $sum['sick'] + $sum['hospital'] }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-3.5">
                <div class="text-[10.5px] font-bold uppercase text-slate-400">Authorized Leave</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-sky-700">{{ $sum['authorized_leave'] }}</div>
            </div>
            <div class="bg-white border {{ $sum['absent_missing'] > 0 ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} rounded-2xl p-3.5">
                <div class="text-[10.5px] font-bold uppercase text-slate-400">Absent / Missing</div>
                <div class="mt-1 font-mono text-xl font-extrabold {{ $sum['absent_missing'] > 0 ? 'text-[#DC2626]' : 'text-emerald-700' }}">{{ $sum['absent_missing'] }}</div>
            </div>
        </div>

        @if(($exceptionRows ?? collect())->isNotEmpty())
            <div class="bg-white border border-amber-300 rounded-2xl overflow-hidden text-xs">
                <div class="px-4 py-2.5 bg-amber-50 border-b border-amber-200 font-bold text-amber-950">
                    Exceptions Requiring Attention ({{ $exceptionRows->count() }})
                </div>
                <div class="divide-y divide-amber-100">
                    @foreach($exceptionRows as $exAdm)
                        @php $exLog = $existingLogs->get($exAdm->id); @endphp
                        <div class="px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-bold text-[#0F172A]">{{ $exAdm->client->displayName() }}</span>
                                <span class="font-mono text-[11px] text-slate-500 ml-1.5">{{ $exAdm->bed?->displayLabel() ?? '—' }}</span>
                                @if($exLog?->note)<span class="text-slate-600 ml-2">&middot; {{ $exLog->note }}</span>@endif
                            </div>
                            <span class="px-2.5 py-0.5 rounded-md border font-bold text-[10.5px] {{ $statusBadges[$exLog->status]['cls'] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $statusBadges[$exLog->status]['label'] ?? strtoupper($exLog->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 no-print">
                <span class="font-bold text-[#0F172A]">Attendance Register ({{ $totalCount }})</span>
                <input type="search" oninput="rcFilterReport(this.value)" placeholder="Search resident or room..." class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs min-w-[200px] focus:border-[#0D9488] outline-none">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] uppercase text-slate-500 font-bold">
                        <tr>
                            <th class="py-2.5 px-4">Resident</th>
                            <th class="py-2.5 px-3">Room / Bed</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-4">Remark</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($admissions as $adm)
                            @php
                                $log = $existingLogs->get($adm->id);
                                $st = $log?->status ?? '';
                                $meta = $statusBadges[$st] ?? ['label' => 'Not Recorded', 'cls' => 'bg-slate-100 text-slate-500 border-slate-200'];
                            @endphp
                            <tr class="rc-rep-row hover:bg-slate-50/60" data-rep-search="{{ strtolower($adm->client->displayName().' '.$adm->client->client_code.' '.($adm->bed?->displayLabel() ?? '')) }}">
                                <td class="py-2.5 px-4">
                                    <div class="font-bold text-[#0F172A]">{{ $adm->client->displayName() }}</div>
                                    <div class="font-mono text-[10.5px] text-slate-400">{{ $adm->client->client_code }}</div>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-slate-600 whitespace-nowrap">{{ $adm->bed?->displayLabel() ?? '—' }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2.5 py-0.5 rounded-md border text-[10.5px] font-bold {{ $meta['cls'] }}">{{ $meta['label'] }}</span>
                                </td>
                                <td class="py-2.5 px-4 text-slate-600">{{ $log?->note ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <script>
        function rcFilterReport(q) {
            const term = (q || '').trim().toLowerCase();
            document.querySelectorAll('.rc-rep-row').forEach(r => {
                r.classList.toggle('hidden', !!(term && !(r.dataset.repSearch || '').includes(term)));
            });
        }
        </script>

    {{-- =====================================================================
         STATE 2: CLEAN REGISTER CHECKLIST (ZERO CLUTTER, ZERO DUPLICATE BUTTONS!)
         ===================================================================== --}}
    @else
        @if($isCorrectionMode)
            <div class="bg-amber-50 border border-amber-300 rounded-2xl px-4 py-3 flex items-center justify-between gap-2 text-xs">
                <span class="font-bold text-amber-950">Audited Correction Mode — Reason required below to amend {{ $shiftLabel }}.</span>
                <a href="{{ route('operations.roll-call', ['centre_id' => $centreId, 'roll_date' => $rollDate, 'shift' => $shift]) }}" class="px-3 py-1.5 rounded-lg border border-amber-300 bg-white text-amber-950 font-bold">Cancel</a>
            </div>
        @elseif($isDateLockedBeforeSubmit && !$canOverride)
            <div class="bg-amber-50 border border-amber-300 rounded-2xl px-4 py-3 text-xs text-amber-950 font-semibold">
                {{ __('shms.roll_call_locked') }} — Supervisor/Manager override permission required.
            </div>
        @else
            <div class="px-4 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
                <span><strong>{{ $shiftLabel }} — Not Yet Submitted.</strong> Tick residents present (or pick Sick / Leave / Missing), then click <strong>Save &amp; Lock Roll Call</strong> at the bottom.</span>
            </div>
        @endif

        <form id="rollCallForm" method="POST" action="{{ route('operations.roll-call.store') }}" class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="roll_date" value="{{ $rollDate }}">
            <input type="hidden" name="shift" value="{{ $shift }}">

            @if($isCorrectionMode || ($isDateLockedBeforeSubmit && $canOverride))
                <div class="px-4 py-3 bg-amber-50 border-b border-amber-200">
                    <label for="overrideReasonInput" class="block font-bold text-amber-950 mb-1">Correction / Override Reason *</label>
                    <input id="overrideReasonInput" type="text" name="override_reason" value="{{ old('override_reason') }}" required
                           placeholder="Explain why this roll call is being amended..."
                           class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 focus:border-[#0D9488] outline-none">
                </div>
            @endif

            {{-- Single Compact Table Toolbar (Search Only) --}}
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <label class="inline-flex items-center gap-2 font-bold text-[#0F172A] cursor-pointer select-none">
                    <input id="rcSelectAllCheckbox" type="checkbox" onchange="rcToggleAllPresent(this.checked)" class="w-4 h-4 rounded accent-[#0D9488] cursor-pointer">
                    <span>Mark All Present ({{ $totalCount }})</span>
                </label>
                <input type="search" id="rcSearch" placeholder="Search resident or room..."
                       class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs min-w-[210px] focus:border-[#0D9488] outline-none">
            </div>

            {{-- Clean Paper-Register Style Table: [Checkbox] | Resident | Room/Bed | Status Select | Remark --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/70 border-b border-slate-200 text-[10.5px] uppercase text-slate-500 font-bold">
                        <tr>
                            <th class="py-2.5 px-4 w-10 text-center">✓</th>
                            <th class="py-2.5 px-3">Resident</th>
                            <th class="py-2.5 px-3">Room / Bed</th>
                            <th class="py-2.5 px-3 w-48">Status</th>
                            <th class="py-2.5 px-4">Remark (If not Present)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($admissions as $adm)
                            @php
                                $existingLog = $existingLogs->get($adm->id);
                                $activePass = isset($activeHomePasses) ? $activeHomePasses->get($adm->id) : null;
                                $initialStatus = $existingLog?->status ?? ($activePass ? 'authorized_leave' : '');
                                $existingNote = $existingLog?->note ?? ($activePass ? ('Home Pass — Due ' . ($activePass->expected_return_at?->format('d M H:i') ?? 'TBD')) : '');
                                $bedText = $adm->bed?->displayLabel() ?? '—';
                            @endphp
                            <tr class="rc-row hover:bg-slate-50/70 transition" data-id="{{ $adm->id }}" data-name="{{ strtolower($adm->client->displayName().' '.$adm->client->client_code.' '.$bedText) }}">
                                <td class="py-2.5 px-4 text-center">
                                    <input type="checkbox"
                                           class="rc-present-cb w-4 h-4 rounded accent-[#0D9488] cursor-pointer"
                                           @checked($initialStatus === 'present')
                                           onchange="rcCheckboxChanged(this)">
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <div class="font-bold text-[#0F172A]">
                                        {{ $adm->client->displayName() }}
                                        @if($activePass)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 text-[9.5px] font-bold">HOME PASS</span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[10.5px] text-slate-400">{{ $adm->client->client_code }}</div>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">{{ $bedText }}</td>
                                <td class="py-2.5 px-3">
                                    <select name="statuses[{{ $adm->id }}]" onchange="rcSelectChanged(this)"
                                            class="rc-status-select w-full rounded-lg border px-2.5 py-1.5 text-xs font-semibold bg-white outline-none focus:border-[#0D9488]">
                                        <option value="" @selected($initialStatus === '')>— Not Checked —</option>
                                        <option value="present" @selected($initialStatus === 'present')>Present ✓</option>
                                        <option value="sick" @selected($initialStatus === 'sick')>Sick</option>
                                        <option value="hospital" @selected($initialStatus === 'hospital')>Hospital</option>
                                        <option value="authorized_leave" @selected($initialStatus === 'authorized_leave')>Authorized Leave</option>
                                        <option value="absent_missing" @selected($initialStatus === 'absent_missing')>Absent / Missing</option>
                                    </select>
                                </td>
                                <td class="py-2.5 px-4">
                                    <input type="text" name="notes[{{ $adm->id }}]" value="{{ $existingNote }}"
                                           placeholder="Add remark..."
                                           class="rc-note-input w-full rounded-lg border border-slate-200 bg-slate-50 focus:bg-white px-2.5 py-1.5 text-xs outline-none focus:border-[#0D9488] {{ ($initialStatus === '' || $initialStatus === 'present') && $existingNote === '' ? 'hidden' : '' }}">
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-400">No active residents in this centre.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ONE Single Clean Footer Bar with Live Totals & Save Button --}}
            <div class="sticky bottom-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span class="font-bold text-emerald-700">Present: <strong id="rcCntPresent" class="font-mono">0</strong></span>
                    <span class="text-[#D97706] font-semibold">Sick/Hosp: <strong id="rcCntSick" class="font-mono">0</strong></span>
                    <span class="text-sky-700 font-semibold">Leave: <strong id="rcCntLeave" class="font-mono">0</strong></span>
                    <span class="text-[#DC2626] font-semibold">Missing: <strong id="rcCntMissing" class="font-mono">0</strong></span>
                    <span class="text-slate-400">Unchecked: <strong id="rcCntPending" class="font-mono">{{ $totalCount }}</strong></span>
                </div>

                <button type="button" onclick="rcSaveAndLock()" @disabled($isDateLockedBeforeSubmit && !$canOverride)
                        class="px-5 py-2.5 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] disabled:opacity-50 text-white text-xs font-extrabold cursor-pointer">
                    {{ $isCorrectionMode ? 'Save Audited Correction' : 'Save & Lock Roll Call' }}
                </button>
            </div>
        </form>

        <script>
        function rcStyleRow(row) {
            const sel = row.querySelector('.rc-status-select');
            const cb = row.querySelector('.rc-present-cb');
            const note = row.querySelector('.rc-note-input');
            const v = sel.value;

            cb.checked = (v === 'present');
            const showNote = (v !== '' && v !== 'present') || (note.value.trim() !== '');
            note.classList.toggle('hidden', !showNote);

            sel.className = 'rc-status-select w-full rounded-lg border px-2.5 py-1.5 text-xs font-semibold outline-none ' + (
                v === 'present' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' :
                v === 'sick' ? 'border-amber-300 bg-amber-50 text-amber-900' :
                v === 'hospital' ? 'border-rose-300 bg-rose-50 text-rose-800' :
                v === 'authorized_leave' ? 'border-sky-300 bg-sky-50 text-sky-800' :
                v === 'absent_missing' ? 'border-red-400 bg-red-50 text-[#DC2626]' :
                'border-slate-200 bg-white text-slate-500'
            );
        }

        function rcRecount() {
            let p = 0, s = 0, l = 0, m = 0, u = 0, total = 0;
            document.querySelectorAll('.rc-row').forEach(row => {
                total++;
                rcStyleRow(row);
                const v = row.querySelector('.rc-status-select').value;
                if (v === 'present') p++;
                else if (v === 'sick' || v === 'hospital') s++;
                else if (v === 'authorized_leave') l++;
                else if (v === 'absent_missing') m++;
                else u++;
            });
            document.getElementById('rcCntPresent').textContent = p;
            document.getElementById('rcCntSick').textContent = s;
            document.getElementById('rcCntLeave').textContent = l;
            document.getElementById('rcCntMissing').textContent = m;
            document.getElementById('rcCntPending').textContent = u;

            const masterCb = document.getElementById('rcSelectAllCheckbox');
            if (masterCb) masterCb.checked = (total > 0 && p === total);
        }

        function rcCheckboxChanged(cb) {
            const row = cb.closest('.rc-row');
            const sel = row.querySelector('.rc-status-select');
            sel.value = cb.checked ? 'present' : '';
            rcRecount();
        }

        function rcSelectChanged(sel) {
            rcRecount();
        }

        function rcToggleAllPresent(checked) {
            document.querySelectorAll('.rc-row').forEach(row => {
                if (row.classList.contains('hidden')) return;
                const sel = row.querySelector('.rc-status-select');
                if (checked) {
                    if (sel.value === '') sel.value = 'present';
                } else {
                    if (sel.value === 'present') sel.value = '';
                }
            });
            rcRecount();
        }

        function rcSaveAndLock() {
            const unchecked = Array.from(document.querySelectorAll('.rc-row')).filter(r => r.querySelector('.rc-status-select').value === '');
            if (unchecked.length > 0) {
                if (confirm(unchecked.length + ' resident(s) are still unchecked. Mark them Present and save & lock this Roll Call?')) {
                    unchecked.forEach(r => { r.querySelector('.rc-status-select').value = 'present'; });
                    rcRecount();
                } else {
                    unchecked[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
            }
            document.getElementById('rollCallForm').requestSubmit();
        }

        document.getElementById('rcSearch')?.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.rc-row').forEach(row => {
                row.classList.toggle('hidden', !!(q && !(row.dataset.name || '').includes(q)));
            });
        });

        document.addEventListener('DOMContentLoaded', rcRecount);
        </script>
    @endif
</div>
@endsection
