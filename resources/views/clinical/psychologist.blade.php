@extends('layouts.app')

@section('title', __('shms.nav_psychologist') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $role = auth()->user()->roleEnum();
    $isCounsellor = $role === \App\Enums\UserRole::Counsellor || $role === \App\Enums\UserRole::ProgramManager;
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ $isCounsellor ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}</h1>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                {{ $activeAdmissions->count() }} {{ $sw ? 'waliopo' : 'residents' }}
            </span>
        </div>

        <form method="GET" action="{{ route('clinical.psychologist') }}" class="flex items-center gap-2 text-xs">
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

    {{-- 2-Column Queue-First Therapy Layout --}}
    <div class="grid lg:grid-cols-12 gap-4 items-start">
        {{-- Left Column: Searchable Active Residents Queue --}}
        <div class="lg:col-span-4 xl:col-span-3 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="p-2.5 bg-slate-50 border-b border-slate-200 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-900">{{ $sw ? 'Wateja Waliolazwa' : 'Active Residents' }}</span>
                    <span class="font-mono text-[11px] text-slate-500">{{ $activeAdmissions->count() }}</span>
                </div>
                <input type="text" id="psych-client-filter" placeholder="{{ $sw ? 'Tafuta jina au namba...' : 'Filter name or code...' }}"
                       class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
            </div>
            <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto">
                @forelse($activeAdmissions as $adm)
                    @php $isSel = $selectedClient && $selectedClient->id === $adm->client_id; @endphp
                    <a href="{{ route('clinical.psychologist', ['centre_id' => $centreId, 'client_id' => $adm->client_id]) }}"
                       data-search="{{ strtolower($adm->client->client_code . ' ' . $adm->client->full_name) }}"
                       class="psych-queue-row block px-3.5 py-2.5 text-xs transition {{ $isSel ? 'bg-teal-50/70 border-l-3 border-[#0D9488]' : 'hover:bg-slate-50' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 truncate">{{ $adm->client->full_name }}</span>
                            <span class="font-mono text-[10px] shrink-0 {{ $adm->isInProbation() ? 'text-amber-700 font-bold' : 'text-slate-500' }}">
                                {{ $adm->isInProbation() ? 'P '.$adm->stayDayCount().'/90' : 'D'.$adm->stayDayCount() }}
                            </span>
                        </div>
                        <div class="font-mono text-[11px] text-slate-400 mt-0.5">{{ $adm->client->client_code }}</div>
                    </a>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">{{ $sw ? 'Hakuna wateja waliolazwa.' : 'No active residents.' }}</div>
                @endforelse
            </div>
        </div>

        {{-- Right Column: Selected Resident Clinical Therapy Desk --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-4">
            @if(!$selectedClient || !$selectedAdmission)
                <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-slate-400 text-xs">
                    {{ $sw ? 'Chagua mteja upande wa kushoto.' : 'Select an active resident from the queue on the left.' }}
                </div>
            @else
                {{-- Compact Resident Header + Actions --}}
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">{{ $selectedClient->displayName() }}</h2>
                            <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $selectedClient->client_code }}</span>
                            <span class="px-2 py-0.5 rounded text-[11px] font-mono font-semibold {{ $selectedAdmission->isInProbation() ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-teal-50 text-[#0F766E] border border-teal-200' }}">
                                {{ $selectedAdmission->isInProbation() ? 'Probation '.$selectedAdmission->stayDayCount().'/90d' : 'Day '.$selectedAdmission->stayDayCount() }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">{{ $selectedClient->substancesSummary() }}</div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <a href="{{ route('clients.show', ['client' => $selectedClient->id, 'tab' => 'assessment']) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">
                            PIMIFO Assessment
                        </a>
                        <a href="{{ route('clients.show', ['client' => $selectedClient->id, 'tab' => 'itp']) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">
                            Treatment Plan (ITP)
                        </a>
                        <button type="button" onclick="openShmsDrawer('logTherapyDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                            + {{ $sw ? 'Rekodi Kipindi' : 'Log Session' }}
                        </button>
                    </div>
                </div>

                {{-- Session History --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ $sw ? 'Historia ya Vipindi vya Ushauri' : 'Therapy & Counselling History' }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->therapySessions->count() }}</span>
                    </div>

                    <div class="p-4 space-y-2.5 text-xs">
                        @forelse($selectedClient->therapySessions as $ts)
                            <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-slate-900">{{ $ts->session_date->format('d M Y') }}</span>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold uppercase text-[10.5px]">{{ $ts->mode }}</span>
                                        <span class="px-2 py-0.5 rounded font-bold uppercase text-[10.5px] {{ $ts->relapse_risk === 'high' ? 'bg-red-50 text-red-700' : ($ts->relapse_risk === 'medium' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700') }}">
                                            Risk: {{ $ts->relapse_risk }}
                                        </span>
                                    </div>
                                    <span class="font-mono font-semibold text-[#0F766E]">Progress {{ $ts->progress_score }}/5 &bull; {{ $ts->psychologist?->name }}</span>
                                </div>

                                <div class="p-2.5 rounded-lg bg-emerald-50/60 border border-emerald-200 text-emerald-900">
                                    <strong>Parent-Safe:</strong> {{ $ts->parent_safe_summary }}
                                </div>

                                @if($role->canViewConfidentialPsychologyNotes())
                                    <div class="p-2.5 rounded-lg bg-red-50/60 border border-red-200 text-red-900">
                                        <strong>&#128274; Confidential:</strong> {{ $ts->confidential_clinical_notes }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-slate-400 py-6 text-center">{{ __('shms.no_data') }}</p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@if($selectedClient && $selectedAdmission)
    {{-- Slide-Over Drawer: Log Therapy / Counselling Session --}}
    <div id="logTherapyDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('logTherapyDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">+ {{ $sw ? 'Rekodi Kipindi' : 'Log Session' }} &mdash; {{ $selectedClient->full_name }}</h2>
                <button type="button" onclick="closeShmsDrawer('logTherapyDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('clinical.psychologist.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <input type="hidden" name="admission_id" value="{{ $selectedAdmission->id }}">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tarehe *' : 'Date *' }}</label>
                        <input type="date" name="session_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Aina *' : 'Mode *' }}</label>
                        <select name="mode" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="individual">Individual (1-on-1)</option>
                            <option value="group">Group Therapy</option>
                            <option value="family">Family Counselling</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Hali ya Moyo *' : 'Mood *' }}</label>
                        <input type="text" name="mood_state" value="Calm" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Hatari ya Kurudia *' : 'Relapse Risk *' }}</label>
                        <select name="relapse_risk" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Alama (1–5) *' : 'Score (1–5) *' }}</label>
                        <select name="progress_score" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-mono">
                            <option value="5">5 - Strong</option>
                            <option value="4">4 - Good</option>
                            <option value="3" selected>3 - Steady</option>
                            <option value="2">2 - At Risk</option>
                            <option value="1">1 - Critical</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Vichocheo Vilivyobainika' : 'Triggers Noted' }}</label>
                    <input type="text" name="triggers_noted" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-red-800 mb-1">&#128274; {{ $sw ? 'Maelezo ya Siri ya Kliniki *' : 'Confidential Clinical Note *' }}</label>
                    <textarea name="confidential_clinical_notes" rows="3" required class="w-full rounded-lg border border-red-200 px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="block font-bold text-emerald-800 mb-1">{{ $sw ? 'Muhtasari Salama wa Mzazi *' : 'Parent-Safe Summary *' }}</label>
                    <textarea name="parent_safe_summary" rows="2" required class="w-full rounded-lg border border-emerald-200 px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Lengo la Kipindi Kijacho' : 'Next Session Goal' }}</label>
                    <input type="text" name="next_goal" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('logTherapyDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
(function () {
    const f = document.getElementById('psych-client-filter');
    if (f) {
        f.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.psych-queue-row').forEach(el => {
                el.classList.toggle('hidden', !!q && !(el.dataset.search || '').includes(q));
            });
        });
    }
})();
</script>
@endsection
