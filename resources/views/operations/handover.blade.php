@extends('layouts.app')

@section('title', __('shms.nav_handover') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $activeShiftType = $shiftType ?? 'day';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $handoverTemplate = __('shms.handover_template');
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    {{-- Compact Toolbar with Day / Night Shift Switcher --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <div>
                <h1 class="text-xl font-bold text-[#0F172A]">{{ __('shms.nav_handover') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ $sw ? 'Makabidhiano ya zamu ya Mchana na Usiku yenye uthibitisho wa msimamizi anayepokea.' : '24/7 Day & Night Shift handover with live operational snapshot and incoming supervisor sign-off.' }}</p>
            </div>
            @if($existingHandover)
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                    &#10003; {{ strtoupper($activeShiftType) }} Shift Submitted
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('operations.handover') }}" class="flex flex-wrap items-center gap-2">
                <select id="handoverCentre" name="centre_id" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <input id="handoverDate" type="date" name="log_date" value="{{ $logDate }}" onchange="this.form.submit()" class="rounded-xl border border-slate-200 px-3 py-2 bg-white font-mono">
                <div class="inline-flex rounded-xl bg-white border border-slate-200 p-0.5 font-bold">
                    <button type="submit" name="shift_type" value="day" class="px-3 py-1.5 rounded-lg cursor-pointer {{ $activeShiftType === 'day' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-50' }}">Day Shift</button>
                    <button type="submit" name="shift_type" value="night" class="px-3 py-1.5 rounded-lg cursor-pointer {{ $activeShiftType === 'night' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-50' }}">Night Shift</button>
                </div>
            </form>
            <button type="button" onclick="openShmsDrawer('submitHandoverDrawer')" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                {{ $existingHandover ? 'Edit ' . ucfirst($activeShiftType) . ' Handover' : '+ Submit ' . ucfirst($activeShiftType) . ' Handover' }}
            </button>
        </div>
    </div>

    {{-- Live Operational Snapshot Strip (Auto-Pulled Evidence) --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2.5 text-xs">
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Active Residents</div>
            <div class="text-lg font-extrabold font-mono text-[#0F172A] mt-0.5">{{ $todayMetrics['active_count'] }}</div>
        </div>
        <div class="bg-white border {{ ($todayMetrics['am_roll'] < $todayMetrics['active_count'] || $todayMetrics['pm_roll'] < $todayMetrics['active_count']) ? 'border-amber-300' : 'border-slate-200' }} rounded-xl p-3">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Roll Call (AM / PM)</div>
            <div class="text-lg font-extrabold font-mono text-[#0F766E] mt-0.5">{{ $todayMetrics['am_roll'] }} / {{ $todayMetrics['pm_roll'] }}</div>
        </div>
        <div class="bg-white border {{ ($todayMetrics['overdue_passes'] ?? 0) > 0 ? 'border-red-300 bg-red-50/30' : 'border-slate-200' }} rounded-xl p-3">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Home Passes</div>
            <div class="text-lg font-extrabold font-mono {{ ($todayMetrics['overdue_passes'] ?? 0) > 0 ? 'text-[#DC2626]' : 'text-[#0F172A]' }} mt-0.5">
                {{ $todayMetrics['active_passes'] ?? 0 }} <span class="text-[11px] font-semibold">({{ $todayMetrics['overdue_passes'] ?? 0 }} late)</span>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Meals &amp; Sweeps</div>
            <div class="text-lg font-extrabold font-mono text-[#0F172A] mt-0.5">{{ $todayMetrics['meals_logged'] ?? 0 }}M &middot; {{ $todayMetrics['sweeps_done'] ?? 0 }}S</div>
        </div>
        <div class="bg-white border {{ $todayMetrics['incidents'] > 0 ? 'border-red-300' : 'border-slate-200' }} rounded-xl p-3">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Sessions / Incidents</div>
            <div class="text-lg font-extrabold font-mono text-[#0F172A] mt-0.5">{{ $todayMetrics['sessions'] }} / <span class="{{ $todayMetrics['incidents'] > 0 ? 'text-[#DC2626]' : '' }}">{{ $todayMetrics['incidents'] }}</span></div>
        </div>
        <div class="bg-white border {{ (($todayMetrics['critical_tickets'] ?? 0) + ($todayMetrics['overdue_marejesho'] ?? 0)) > 0 ? 'border-amber-300' : 'border-slate-200' }} rounded-xl p-3">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Critical Mnt / Funds</div>
            <div class="text-lg font-extrabold font-mono text-[#D97706] mt-0.5">{{ $todayMetrics['critical_tickets'] ?? 0 }} / {{ $todayMetrics['overdue_marejesho'] ?? 0 }}</div>
        </div>
    </div>

    {{-- Submitted Shift Handovers Table with Incoming Sign-Off --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden text-xs">
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="font-bold text-[#0F172A]">{{ __('shms.submitted_handovers') }} (Day &amp; Night Shifts)</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $handovers->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-[10.5px] font-bold uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Date &amp; Shift</th>
                        <th class="py-3 px-3">Centre</th>
                        <th class="py-3 px-3">Outgoing Supervisor</th>
                        <th class="py-3 px-3">Shift Summary &amp; Urgent Flags</th>
                        <th class="py-3 px-4 text-right">Incoming Sign-Off</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($handovers as $h)
                        @php $isNight = ($h->shift_type ?? 'day') === 'night'; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-mono whitespace-nowrap">
                                <div class="font-bold text-[#0F172A]">{{ $h->log_date->format('d M Y') }}</div>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $isNight ? 'bg-[#0F172A] text-white' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                    {{ $isNight ? 'NIGHT SHIFT' : 'DAY SHIFT' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-800 whitespace-nowrap">{{ $h->centre->name }}</td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="font-bold text-[#0F766E]">{{ $h->submitter?->name ?? '—' }}</div>
                                <div class="font-mono text-[10px] text-slate-400">{{ $h->submitted_at?->format('H:i') }}</div>
                            </td>
                            <td class="py-3 px-3 max-w-xl space-y-1">
                                <div class="text-slate-700 whitespace-pre-line">{{ $h->summary_notes }}</div>
                                @if($h->urgent_flags)
                                    <div class="inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10.5px]">URGENT: {{ $h->urgent_flags }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                @if($h->acknowledged_at)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[10.5px]">
                                        &#10003; Accepted
                                    </span>
                                    <div class="text-[10.5px] text-slate-500 mt-0.5">{{ $h->acknowledger?->name }} &middot; {{ $h->acknowledged_at->format('d M H:i') }}</div>
                                    @if($h->acknowledgment_notes)
                                        <div class="text-[10px] text-slate-400 italic max-w-[180px] ml-auto truncate" title="{{ $h->acknowledgment_notes }}">"{{ $h->acknowledgment_notes }}"</div>
                                    @endif
                                @elseif((int) $h->submitted_by !== (int) auth()->id() || auth()->user()->hasPermission('settings.roles'))
                                    <button type="button" onclick="openAckHandoverDrawer('{{ route('operations.handover.acknowledge', $h) }}', '{{ $h->log_date->format('d M Y') }} — {{ strtoupper($h->shift_type ?? 'DAY') }} Shift')"
                                            class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">
                                        Accept &amp; Sign &rarr;
                                    </button>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10.5px] font-semibold">Awaiting incoming shift</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 px-4 text-center text-slate-500">{{ __('shms.no_handovers_yet') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Submit / Edit Handover --}}
<div id="submitHandoverDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="submitHandoverDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('submitHandoverDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="submitHandoverDrawer-title" class="text-sm font-bold text-[#0F172A]">{{ ucfirst($activeShiftType) }} Shift Handover</h2>
            <button type="button" onclick="closeShmsDrawer('submitHandoverDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.handover.store') }}" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="log_date" value="{{ $logDate }}">
            <input type="hidden" name="shift_type" value="{{ $activeShiftType }}">
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                @include('clients.partials.form-errors')
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between font-mono text-[11px] text-slate-700">
                    <span>{{ $accessibleCentres->firstWhere('id', $centreId)?->name }}</span>
                    <span class="font-bold">{{ \Illuminate\Support\Carbon::parse($logDate)->format('d M Y') }} &middot; {{ strtoupper($activeShiftType) }}</span>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="handoverSummary" class="font-semibold text-slate-700">{{ __('shms.eod_summary') }} *</label>
                        <button type="button" onclick="insertHandoverTemplate()" class="text-[11px] font-semibold text-[#0D9488] hover:underline cursor-pointer">{{ __('shms.insert_handover_template') }}</button>
                    </div>
                    <textarea id="handoverSummary" name="summary_notes" rows="8" required placeholder="{{ __('shms.handover_placeholder') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 leading-relaxed">{{ old('summary_notes', $existingHandover?->summary_notes ?? '') }}</textarea>
                </div>
                <div>
                    <label for="handoverFlags" class="block font-semibold text-slate-700 mb-1">{{ __('shms.urgent_flags_optional') }}</label>
                    <input id="handoverFlags" type="text" name="urgent_flags" value="{{ old('urgent_flags', $existingHandover?->urgent_flags ?? '') }}" placeholder="e.g. Overdue pass, Room 3 lock repair, sick resident watch..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('submitHandoverDrawer')" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] text-white font-bold cursor-pointer">
                    {{ $existingHandover ? 'Update Handover' : 'Submit ' . ucfirst($activeShiftType) . ' Handover' }}
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Slide-Over Drawer: Incoming Supervisor Sign-Off --}}
<div id="ackHandoverDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="ackHandoverDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('ackHandoverDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <div>
                <h2 id="ackHandoverDrawer-title" class="text-sm font-bold text-[#0F172A]">Accept &amp; Sign Shift Handover</h2>
                <div id="ackHandoverMeta" class="font-mono text-[11px] text-[#0D9488] font-bold"></div>
            </div>
            <button type="button" onclick="closeShmsDrawer('ackHandoverDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer flex items-center justify-center" aria-label="Close">{!! $closeIcon !!}</button>
        </div>
        <form id="ackHandoverForm" method="POST" action="#" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                <div class="p-3 rounded-xl bg-teal-50 border border-teal-200 text-teal-900">
                    By signing below as <strong>{{ auth()->user()->name }}</strong>, you confirm receipt of keys, headcount status, and all urgent flags for the incoming shift.
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Incoming Notes (Optional)</label>
                    <textarea name="acknowledgment_notes" rows="3" placeholder="e.g. Keys & headcount verified; taking over night watch." class="w-full rounded-xl border border-slate-300 px-3 py-2"></textarea>
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('ackHandoverDrawer')" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F172A] text-white font-bold cursor-pointer">Accept &amp; Sign Handover</button>
            </div>
        </form>
    </div>
</div>

@if($errors->any())
    <script>document.addEventListener('DOMContentLoaded', () => { if (typeof openShmsDrawer === 'function') openShmsDrawer('submitHandoverDrawer'); });</script>
@endif
@endsection

@push('scripts')
<script>
const HANDOVER_TEMPLATE = @json($handoverTemplate);

function insertHandoverTemplate() {
    const area = document.getElementById('handoverSummary');
    if (!area) return;
    if (area.value.trim() === '') {
        area.value = HANDOVER_TEMPLATE;
    } else if (!area.value.includes(HANDOVER_TEMPLATE.split('\n')[0])) {
        area.value = HANDOVER_TEMPLATE + '\n\n' + area.value;
    }
    area.focus();
}

function openAckHandoverDrawer(actionUrl, metaLabel) {
    document.getElementById('ackHandoverForm').action = actionUrl;
    document.getElementById('ackHandoverMeta').textContent = metaLabel;
    openShmsDrawer('ackHandoverDrawer');
}
</script>
@endpush
