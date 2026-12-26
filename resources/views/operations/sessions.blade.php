@extends('layouts.app')

@section('title', __('shms.nav_sub_ops_sessions') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $humanType = function (?string $code) use ($sessionTypes, $locale): string {
        $match = $sessionTypes->firstWhere('code', $code);
        if ($match) {
            return $match->label($locale);
        }
        $label = ucwords(str_replace('_', ' ', strtolower((string) $code)));

        return preg_replace_callback('/\b(Aa|Na|Itp|Cbt)\b/i', fn ($m) => strtoupper($m[1]), $label);
    };
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-bold text-[#0F172A]">{{ __('shms.nav_sub_ops_sessions') }}</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-mono text-[11px] font-bold">
                {{ $recentSessions->total() }}
            </span>
        </div>

        <button type="button" onclick="openShmsDrawer('logSessionDrawer')"
                class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer transition">
            + {{ $sw ? 'Anzisha Kikao Kipya' : 'Start New Session' }}
        </button>
    </div>

    {{-- Search & Filter Strip (Obeys Topbar Centre Switcher — Zero Duplicate Centre Dropdown!) --}}
    <form method="GET" action="{{ route('operations.sessions') }}" class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-wrap items-center gap-2 text-xs">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ $sw ? 'Tafuta mada, mwezeshaji au jina la mkazi...' : 'Search topic, facilitator, or resident name...' }}"
               class="flex-1 min-w-[220px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs focus:border-[#0D9488] outline-none">
        <select name="type" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700">
            <option value="">{{ $sw ? 'Aina Zote za Vikao' : 'All Session Types' }}</option>
            @foreach($sessionTypes as $st)
                <option value="{{ $st->code }}" @selected($typeFilter === $st->code)>{{ $st->label($locale) }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
            {{ $sw ? 'Tafuta' : 'Search' }}
        </button>
        @if($search !== '' || $typeFilter !== '')
            <a href="{{ route('operations.sessions') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50">
                {{ $sw ? 'Futa' : 'Reset' }}
            </a>
        @endif
    </form>

    {{-- Sessions Log Table (Click Any Session to Open Live Attendance & Audit Log!) --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500 bg-slate-50/90 border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-3 px-4">{{ __('shms.date_time') }}</th>
                        <th scope="col" class="py-3 px-3">{{ __('shms.session_type') }}</th>
                        <th scope="col" class="py-3 px-3">{{ __('shms.topic') }}</th>
                        <th scope="col" class="py-3 px-3">{{ __('shms.facilitator') }}</th>
                        <th scope="col" class="py-3 px-3">{{ __('shms.centre') }}</th>
                        <th scope="col" class="py-3 px-3 text-right">{{ __('shms.attendance') }}</th>
                        <th scope="col" class="py-3 px-4 text-right">{{ $sw ? 'Log / Hatua' : 'Log / Action' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentSessions as $s)
                        @php
                            $attCount = $s->attendances->where('attended', true)->count();
                            $totCount = $s->attendances->count();
                            $attPct = $totCount > 0 ? (int) round(($attCount / $totCount) * 100) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $s->session_date->format('d M Y') }}</div>
                                @if($s->start_time)
                                    <div class="text-[10.5px] text-slate-500">{{ substr($s->start_time, 0, 5) }}@if($s->end_time) – {{ substr($s->end_time, 0, 5) }}@endif</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-700 font-semibold text-[10.5px]">
                                    {{ $humanType($s->session_type) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 max-w-sm">
                                <a href="{{ route('operations.sessions.show', $s) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488] transition">
                                    {{ $s->topic }}
                                </a>
                                @if($s->summary_notes)
                                    <div class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">{{ $s->summary_notes }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-slate-700 font-medium">{{ $s->facilitator_name }}</td>
                            <td class="py-3.5 px-3">
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-mono text-[10.5px] font-bold text-slate-700">{{ $s->centre?->code }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right font-mono font-bold text-[#0F766E] whitespace-nowrap">
                                {{ $attCount }}/{{ $totCount }}
                                @if($attPct !== null)
                                    <span class="ml-1 text-[10.5px] font-semibold {{ $attPct >= 80 ? 'text-emerald-700' : ($attPct >= 50 ? 'text-[#D97706]' : 'text-[#DC2626]') }}">({{ $attPct }}%)</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('operations.sessions.show', $s) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0D9488] text-slate-800 font-semibold transition">
                                    {{ $sw ? 'Fungua Log' : 'Open Log' }} &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-4 text-center text-slate-500">
                                <div class="text-sm font-bold text-[#0F172A]">{{ __('shms.no_sessions_yet') }}</div>
                                <p class="text-xs text-slate-500 mt-1">{{ $sw ? 'Bonyeza Anzisha Kikao Kipya kuanza kurekodi mahudhurio.' : 'Click Start New Session to log attendance and session notes.' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($recentSessions->hasPages())
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">{{ $recentSessions->links() }}</div>
        @endif
    </div>
</div>

{{-- Slide-Over Drawer: Start New Session (With Instant Client Search!) --}}
<div id="logSessionDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="logSessionDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('logSessionDrawer')" class="fixed inset-0 bg-slate-900/50"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
            <div>
                <h2 id="logSessionDrawer-title" class="text-sm font-bold text-[#0F172A]">{{ $sw ? 'Anzisha Kikao Kipya cha Recovery' : 'Start New Recovery Session' }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $sw ? 'Baada ya kuhifadhi unaweza kuendelea kutafuta wakazi na kusasisha mahudhurio.' : 'After saving, you can keep searching residents and updating attendance live.' }}</p>
            </div>
            <button type="button" onclick="closeShmsDrawer('logSessionDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.sessions.store') }}" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                @include('clients.partials.form-errors')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="sessCentre" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }}</label>
                        <select id="sessCentre" name="centre_id" onchange="if(this.value) window.location.href='{{ route('operations.sessions') }}?centre_id='+this.value+'&open=new';" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            @foreach($accessibleCentres as $c)
                                <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sessType" class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_type') }}</label>
                        <select id="sessType" name="session_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                            @foreach($sessionTypes as $st)
                                <option value="{{ $st->code }}">{{ $st->label($locale) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <label for="sessTopic" class="block font-semibold text-slate-700 mb-1">{{ __('shms.session_topic') }} *</label>
                        <input id="sessTopic" type="text" name="topic" list="session-topics-list" required placeholder="e.g. Step 1 — Managing Cravings" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                        <datalist id="session-topics-list">
                            @foreach($sessionTopics as $tp)
                                <option value="{{ $tp->label($locale) }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="sessFacilitator" class="block font-semibold text-slate-700 mb-1">{{ __('shms.facilitator') }} *</label>
                        <input id="sessFacilitator" type="text" name="facilitator_name" value="{{ auth()->user()->name }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="sessDate" class="block font-semibold text-slate-700 mb-1">{{ __('shms.date') }} *</label>
                        <input id="sessDate" type="date" name="session_date" value="{{ today()->toDateString() }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label for="sessStart" class="block font-semibold text-slate-700 mb-1">{{ __('shms.start') }} *</label>
                        <input id="sessStart" type="time" name="start_time" value="10:00" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label for="sessEnd" class="block font-semibold text-slate-700 mb-1">{{ __('shms.end') }} *</label>
                        <input id="sessEnd" type="time" name="end_time" value="11:30" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>

                {{-- Attendance List WITH Instant Client Search --}}
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-slate-700 uppercase text-[11px]">
                            {{ __('shms.attendance') }}: <span id="drawerAttCount" class="font-mono text-[#0D9488]">{{ $admissions->count() }}/{{ $admissions->count() }}</span>
                        </span>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="toggleSessionAttendees(true)" class="text-[11px] font-semibold text-[#0D9488] hover:underline cursor-pointer">{{ __('shms.select_all') }}</button>
                            <button type="button" onclick="toggleSessionAttendees(false)" class="text-[11px] font-semibold text-slate-500 hover:underline cursor-pointer">{{ __('shms.clear_all') }}</button>
                        </div>
                    </div>

                    <input type="search" id="drawerClientSearch" placeholder="{{ $sw ? 'Tafuta mkazi kwa jina au namba...' : 'Search resident by name or code...' }}"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-[#0D9488] outline-none">

                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl max-h-60 overflow-y-auto">
                        @forelse($admissions as $adm)
                            <div class="drawer-att-row px-3 py-2 flex items-center justify-between gap-2 bg-white"
                                 data-search="{{ strtolower(($adm->client?->full_name ?? '') . ' ' . ($adm->client?->client_code ?? '') . ' ' . ($adm->bed?->displayLabel() ?? '')) }}">
                                <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-800 min-w-0">
                                    <input type="checkbox" name="attended[{{ $adm->id }}]" value="1" checked onchange="updateDrawerAttCount()" class="session-att-cb rounded border-slate-300 text-[#0D9488] shrink-0">
                                    <span class="truncate">{{ $adm->client->displayName() }}</span>
                                    <span class="font-mono text-[10px] text-slate-400 shrink-0">{{ $adm->client->client_code }}</span>
                                </label>
                                <select name="participation[{{ $adm->id }}]" class="text-[11px] rounded-lg border border-slate-200 px-2 py-1 bg-white shrink-0">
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
                    <textarea id="sessNotes" name="summary_notes" rows="2" placeholder="Key themes, group engagement, follow-ups..." class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none"></textarea>
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logSessionDrawer')" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ $sw ? 'Anzisha & Hifadhi Kikao' : 'Start & Save Session' }}</button>
            </div>
        </form>
    </div>
</div>

@if($errors->any() || request('open') === 'new')
    <script>document.addEventListener('DOMContentLoaded', () => { if (typeof openShmsDrawer === 'function') openShmsDrawer('logSessionDrawer'); });</script>
@endif
@endsection

@push('scripts')
<script>
function updateDrawerAttCount() {
    const all = document.querySelectorAll('.session-att-cb');
    const checked = document.querySelectorAll('.session-att-cb:checked');
    const el = document.getElementById('drawerAttCount');
    if (el) el.textContent = checked.length + '/' + all.length;
}
function toggleSessionAttendees(checked) {
    document.querySelectorAll('.drawer-att-row:not(.hidden) .session-att-cb').forEach(cb => cb.checked = checked);
    updateDrawerAttCount();
}
(function () {
    const search = document.getElementById('drawerClientSearch');
    if (search) {
        search.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.drawer-att-row').forEach(row => {
                row.classList.toggle('hidden', !!q && !(row.dataset.search || '').includes(q));
            });
        });
    }
})();
</script>
@endpush
