@extends('layouts.app')

@section('title', __('shms.nav_sessions') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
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

        <div class="flex items-center gap-2 text-xs">
            <form method="GET" action="{{ route('operations.sessions') }}">
                <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" onclick="openShmsDrawer('logSessionDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                + {{ $sw ? 'Rekodi Kipindi' : 'Log Session' }}
            </button>
        </div>
    </div>

    {{-- Recent Sessions Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Vipindi vya Hivi Karibuni' : 'Recent Group & Rehab Sessions' }}</span>
            <span class="text-slate-500">{{ $admissions->count() }} {{ $sw ? 'wateja waliopo' : 'active residents' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5 px-3">{{ $sw ? 'Tarehe & Muda' : 'Date & Time' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Aina' : 'Type' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Mada' : 'Topic' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Mwezeshaji' : 'Facilitator' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Kituo' : 'Centre' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Mahudhurio' : 'Attendance' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentSessions as $s)
                        @php
                            $attCount = $s->attendances->where('attended', true)->count();
                            $totCount = $s->attendances->count();
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                {{ $s->session_date->format('Y-m-d') }}
                                @if($s->start_time) <span class="text-slate-400">{{ substr($s->start_time, 0, 5) }}</span> @endif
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
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Log New Session --}}
<div id="logSessionDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('logSessionDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Rekodi Kipindi & Mahudhurio' : 'Log Session & Attendance' }}</h2>
            <button type="button" onclick="closeShmsDrawer('logSessionDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('operations.sessions.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }}</label>
                    <select name="centre_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Aina ya Kipindi' : 'Session Type' }}</label>
                    <select name="session_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($sessionTypes as $st)
                            <option value="{{ $st->code }}">{{ $st->label($locale) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mada ya Kipindi *' : 'Session Topic *' }}</label>
                    <input type="text" name="topic" list="session-topics-list" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <datalist id="session-topics-list">
                        @foreach($sessionTopics as $tp)
                            <option value="{{ $tp->label($locale) }}">
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mwezeshaji *' : 'Facilitator *' }}</label>
                    <input type="text" name="facilitator_name" value="{{ auth()->user()->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tarehe *' : 'Date *' }}</label>
                    <input type="date" name="session_date" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kuanza *' : 'Start *' }}</label>
                    <input type="time" name="start_time" value="10:00" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kumaliza *' : 'End *' }}</label>
                    <input type="time" name="end_time" value="11:30" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="font-bold text-slate-700 uppercase text-[11px]">{{ $sw ? 'Mahudhurio' : 'Attendance' }} ({{ $admissions->count() }})</span>
                    <button type="button" onclick="toggleSessionAttendees(true)" class="text-[11px] font-semibold text-[#0D9488] hover:underline cursor-pointer">
                        {{ $sw ? 'Chagua Wote' : 'Select All' }}
                    </button>
                </div>
                <div class="divide-y divide-slate-100 border border-slate-200 rounded-lg max-h-56 overflow-y-auto">
                    @forelse($admissions as $adm)
                        <div class="px-3 py-2 flex items-center justify-between gap-2 bg-white">
                            <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-800">
                                <input type="checkbox" name="attended[{{ $adm->id }}]" value="1" checked class="session-att-cb rounded border-slate-300 text-[#0D9488]">
                                <span>{{ $adm->client->displayName() }}</span>
                                <span class="font-mono text-[10px] text-slate-400">{{ $adm->client->client_code }}</span>
                            </label>
                            <select name="participation[{{ $adm->id }}]" class="text-[11px] rounded border border-slate-200 px-2 py-1 bg-white">
                                <option value="active">{{ $sw ? 'Mshiriki Hai' : 'Active' }}</option>
                                <option value="quiet">{{ $sw ? 'Mkimya' : 'Quiet' }}</option>
                                <option value="resistant">{{ $sw ? 'Mgumu' : 'Resistant' }}</option>
                            </select>
                        </div>
                    @empty
                        <div class="p-4 text-center text-slate-400">{{ __('shms.no_data') }}</div>
                    @endforelse
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Muhtasari wa Kipindi' : 'Session Notes' }}</label>
                <textarea name="summary_notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>

            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logSessionDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save_session') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSessionAttendees(checked) {
    document.querySelectorAll('.session-att-cb').forEach(cb => cb.checked = checked);
}
</script>
@endsection
