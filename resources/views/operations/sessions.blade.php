@extends('layouts.app')

@section('title', __('shms.nav_sessions') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_sessions') }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs font-bold">
                {{ $recentSessions->count() }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('operations.sessions') }}">
                <label for="sessionsCentre" class="sr-only">{{ __('shms.centre') }}</label>
                <select id="sessionsCentre" name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" onclick="openShmsDrawer('logSessionDrawer')" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                + {{ __('shms.log_session_action') }}
            </button>
        </div>
    </div>

    {{-- Recent Sessions Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-slate-900">{{ __('shms.recent_sessions_heading') }}</span>
            <span class="text-slate-500">{{ $admissions->count() }} {{ __('shms.active_residents') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.nav_sessions') }}</caption>
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                    <tr>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.date_time') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.session_type') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.topic') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.facilitator') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.centre') }}</th>
                        <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.attendance') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentSessions as $s)
                        @php
                            $attCount = $s->attendances->where('attended', true)->count();
                            $totCount = $s->attendances->count();
                            $attPct = $totCount > 0 ? (int) round(($attCount / $totCount) * 100) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                {{ $s->session_date->format('d M Y') }}
                                @if($s->start_time) <span class="text-slate-500">{{ substr($s->start_time, 0, 5) }}</span> @endif
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                    {{ strtoupper(str_replace('_', ' ', $s->session_type)) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 font-semibold text-slate-900">
                                {{ $s->topic }}
                                @if($s->summary_notes)
                                    <div class="text-[11px] font-normal text-slate-500 line-clamp-1">{{ $s->summary_notes }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $s->facilitator_name }}</td>
                            <td class="py-2.5 px-3 text-slate-500">{{ $s->centre?->name }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-[#0F766E]">
                                {{ $attCount }}/{{ $totCount }}
                                @if($attPct !== null)
                                    <span class="ml-1 text-[10.5px] font-semibold {{ $attPct >= 80 ? 'text-emerald-700' : ($attPct >= 50 ? 'text-amber-700' : 'text-red-700') }}">({{ $attPct }}%)</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-3 text-center text-slate-500">
                                <p class="text-xs font-medium">{{ __('shms.no_sessions_yet') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Log New Session --}}
<div id="logSessionDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="logSessionDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('logSessionDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="logSessionDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.log_session_attendance') }}</h2>
            <button type="button" onclick="closeShmsDrawer('logSessionDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.sessions.store') }}" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                @include('clients.partials.form-errors')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="sessCentre" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }}</label>
                        <select id="sessCentre" name="centre_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] bg-white">
                            @foreach($accessibleCentres as $c)
                                <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sessType" class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_type') }}</label>
                        <select id="sessType" name="session_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] bg-white">
                            @foreach($sessionTypes as $st)
                                <option value="{{ $st->code }}">{{ $st->label($locale) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <label for="sessTopic" class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_topic') }} *</label>
                        <input id="sessTopic" type="text" name="topic" list="session-topics-list" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                        <datalist id="session-topics-list">
                            @foreach($sessionTopics as $tp)
                                <option value="{{ $tp->label($locale) }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="sessFacilitator" class="block font-semibold text-slate-700 mb-1">{{ __('shms.facilitator') }} *</label>
                        <input id="sessFacilitator" type="text" name="facilitator_name" value="{{ auth()->user()->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="sessDate" class="block font-semibold text-slate-700 mb-1">{{ __('shms.date') }} *</label>
                        <input id="sessDate" type="date" name="session_date" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                    </div>
                    <div>
                        <label for="sessStart" class="block font-semibold text-slate-700 mb-1">{{ __('shms.start') }} *</label>
                        <input id="sessStart" type="time" name="start_time" value="10:00" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                    </div>
                    <div>
                        <label for="sessEnd" class="block font-semibold text-slate-700 mb-1">{{ __('shms.end') }} *</label>
                        <input id="sessEnd" type="time" name="end_time" value="11:30" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-slate-700 uppercase text-[11px]">{{ __('shms.attendance') }} ({{ $admissions->count() }})</span>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="toggleSessionAttendees(true)" class="text-[11px] font-semibold text-[#0D9488] hover:underline cursor-pointer">{{ __('shms.select_all') }}</button>
                            <button type="button" onclick="toggleSessionAttendees(false)" class="text-[11px] font-semibold text-slate-500 hover:underline cursor-pointer">{{ __('shms.clear_all') }}</button>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg max-h-56 overflow-y-auto">
                        @forelse($admissions as $adm)
                            <div class="px-3 py-2 flex items-center justify-between gap-2 bg-white">
                                <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-800">
                                    <input type="checkbox" name="attended[{{ $adm->id }}]" value="1" checked class="session-att-cb rounded border-slate-300 text-[#0D9488]">
                                    <span>{{ $adm->client->displayName() }}</span>
                                    <span class="font-mono text-[10px] text-slate-500">{{ $adm->client->client_code }}</span>
                                </label>
                                <label class="sr-only" for="sessPart-{{ $adm->id }}">{{ __('shms.participation') }}</label>
                                <select id="sessPart-{{ $adm->id }}" name="participation[{{ $adm->id }}]" class="text-[11px] rounded border border-slate-200 px-2 py-1 bg-white">
                                    <option value="active">{{ __('shms.participation_active') }}</option>
                                    <option value="quiet">{{ __('shms.participation_quiet') }}</option>
                                    <option value="resistant">{{ __('shms.participation_resistant') }}</option>
                                </select>
                            </div>
                        @empty
                            <div class="p-4 text-center text-slate-500">{{ __('shms.no_data') }}</div>
                        @endforelse
                    </div>
                </div>

                <div>
                    <label for="sessNotes" class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_notes') }}</label>
                    <textarea id="sessNotes" name="summary_notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logSessionDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save_session') }}</button>
            </div>
        </form>
    </div>
</div>

@if($errors->any())
    <script>document.addEventListener('DOMContentLoaded', () => { if (typeof openShmsDrawer === 'function') openShmsDrawer('logSessionDrawer'); });</script>
@endif
@endsection

@push('scripts')
<script>
function toggleSessionAttendees(checked) {
    document.querySelectorAll('.session-att-cb').forEach(cb => cb.checked = checked);
}
</script>
@endpush
