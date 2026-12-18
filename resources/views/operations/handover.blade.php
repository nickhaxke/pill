@extends('layouts.app')

@section('title', __('shms.nav_handover') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $handoverTemplate = __('shms.handover_template');
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <div>
                <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_handover') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.handover_subtitle') }}</p>
            </div>
            @if($existingHandover)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    {{ __('shms.submitted_today') }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('operations.handover') }}" class="flex flex-wrap items-center gap-2">
                <label for="handoverCentre" class="sr-only">{{ __('shms.centre') }}</label>
                <select id="handoverCentre" name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <label for="handoverDate" class="sr-only">{{ __('shms.date') }}</label>
                <input id="handoverDate" type="date" name="log_date" value="{{ $logDate }}" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-mono">
            </form>
            <button type="button" onclick="openShmsDrawer('submitHandoverDrawer')" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                {{ $existingHandover ? __('shms.edit_today_handover') : '+ ' . __('shms.submit_handover') }}
            </button>
        </div>
    </div>

    {{-- Today's Operational Metrics Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.active_residents') }}</div>
            <div class="text-xl font-bold font-mono text-slate-900 mt-0.5">{{ $todayMetrics['active_count'] }}</div>
        </div>
        <div class="bg-white border {{ $todayMetrics['am_roll'] < $todayMetrics['active_count'] ? 'border-amber-300' : 'border-slate-200' }} rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.am_roll') }}</div>
            <div class="text-xl font-bold font-mono {{ $todayMetrics['am_roll'] >= $todayMetrics['active_count'] ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">{{ $todayMetrics['am_roll'] }}</div>
        </div>
        <div class="bg-white border {{ $todayMetrics['pm_roll'] < $todayMetrics['active_count'] ? 'border-amber-300' : 'border-slate-200' }} rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.pm_roll') }}</div>
            <div class="text-xl font-bold font-mono {{ $todayMetrics['pm_roll'] >= $todayMetrics['active_count'] ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">{{ $todayMetrics['pm_roll'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.nav_sessions') }}</div>
            <div class="text-xl font-bold font-mono text-[#0F766E] mt-0.5">{{ $todayMetrics['sessions'] }}</div>
        </div>
        <div class="bg-white border {{ $todayMetrics['incidents'] > 0 ? 'border-red-300' : 'border-slate-200' }} rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.nav_incidents') }}</div>
            <div class="text-xl font-bold font-mono {{ $todayMetrics['incidents'] > 0 ? 'text-red-700' : 'text-slate-700' }} mt-0.5">{{ $todayMetrics['incidents'] }}</div>
        </div>
    </div>

    {{-- Submitted Shift Handovers Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ __('shms.submitted_handovers') }}</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $handovers->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.submitted_handovers') }}</caption>
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                    <tr>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.date') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.centre') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.submitted_by') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.shift_summary') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.urgent_flags') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($handovers as $h)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">{{ $h->log_date->format('d M Y') }}</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-900 whitespace-nowrap">{{ $h->centre->name }}</td>
                            <td class="py-2.5 px-3 text-emerald-700 font-medium whitespace-nowrap">{{ $h->submitter?->name ?? '—' }}</td>
                            <td class="py-2.5 px-3 text-slate-700 whitespace-pre-line max-w-xl">{{ $h->summary_notes }}</td>
                            <td class="py-2.5 px-3">
                                @if($h->urgent_flags)
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[11px]">{{ $h->urgent_flags }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-3 text-center text-slate-500">
                                <p class="text-xs font-medium">{{ __('shms.no_handovers_yet') }}</p>
                            </td>
                        </tr>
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
            <h2 id="submitHandoverDrawer-title" class="text-sm font-bold text-slate-900">{{ $existingHandover ? __('shms.update_daily_handover') : __('shms.submit_handover') }}</h2>
            <button type="button" onclick="closeShmsDrawer('submitHandoverDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.handover.store') }}" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="log_date" value="{{ $logDate }}">
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                @include('clients.partials.form-errors')
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between font-mono text-[11px] text-slate-600">
                    <span>{{ $accessibleCentres->firstWhere('id', $centreId)?->name }}</span>
                    <span>{{ \Illuminate\Support\Carbon::parse($logDate)->format('d M Y') }}</span>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="handoverSummary" class="font-semibold text-slate-700">{{ __('shms.eod_summary') }} *</label>
                        <button type="button" onclick="insertHandoverTemplate()" class="text-[11px] font-semibold text-[#0D9488] hover:underline cursor-pointer">{{ __('shms.insert_handover_template') }}</button>
                    </div>
                    <textarea id="handoverSummary" name="summary_notes" rows="9" required placeholder="{{ __('shms.handover_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 leading-relaxed">{{ old('summary_notes', $existingHandover?->summary_notes ?? '') }}</textarea>
                    <p class="text-[11px] text-slate-500 mt-1">{{ __('shms.handover_structure_hint') }}</p>
                </div>
                <div>
                    <label for="handoverFlags" class="block font-semibold text-slate-700 mb-1">{{ __('shms.urgent_flags_optional') }}</label>
                    <input id="handoverFlags" type="text" name="urgent_flags" value="{{ old('urgent_flags', $existingHandover?->urgent_flags ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('submitHandoverDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">
                    {{ $existingHandover ? __('shms.update_handover') : __('shms.submit_handover') }}
                </button>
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
</script>
@endpush
