@extends('layouts.app')

@section('title', __('shms.nav_incidents') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $activeTab = $tab ?? 'incidents';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $categoryLabels = collect($incidentCategories ?? [])->mapWithKeys(
        fn ($ic) => [$ic->code => $ic->label($locale)]
    );
    $severityTones = [
        'info' => 'bg-slate-100 text-slate-700',
        'low' => 'bg-sky-50 text-sky-700',
        'medium' => 'bg-amber-50 text-amber-800',
        'critical' => 'bg-[#DC2626] text-white',
    ];
    $severityLabels = [
        'info' => __('shms.severity_info'),
        'low' => __('shms.severity_low'),
        'medium' => __('shms.severity_medium'),
        'critical' => __('shms.severity_critical'),
    ];
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#0F172A]">{{ $sw ? 'Matukio, Nidhamu na Ukaguzi wa Vyumba' : 'Incidents, Discipline & Dormitory Sweeps' }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.incidents_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" onclick="openShmsDrawer('newRoomSweepDrawer')"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-bold cursor-pointer">
                + {{ $sw ? 'Rekodi Ukaguzi wa Chumba' : 'Log Dorm Sweep' }}
            </button>
            <button type="button" onclick="openShmsDrawer('newIncidentDrawer')"
                    class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                + {{ __('shms.log_incident') }}
            </button>
        </div>
    </div>

    {{-- 2-Tab Workspace Switcher --}}
    <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-2.5 text-xs">
        <a href="{{ route('operations.incidents', ['tab' => 'incidents']) }}"
           class="px-3.5 py-1.5 rounded-lg font-bold transition {{ $activeTab === 'incidents' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ __('shms.nav_incidents') }} ({{ $incidents->total() }})
        </a>
        <a href="{{ route('operations.incidents', ['tab' => 'sweeps']) }}"
           class="px-3.5 py-1.5 rounded-lg font-bold transition {{ $activeTab === 'sweeps' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ $sw ? 'Ukaguzi wa Vyumba & Contraband' : 'Dormitory & Contraband Sweeps' }} ({{ $roomInspections->total() }})
        </a>
    </div>

    @if($activeTab === 'incidents')
        {{-- Search & Filter Bar --}}
        <form method="GET" action="{{ route('operations.incidents') }}" class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-wrap items-center gap-2 text-xs">
            <input type="hidden" name="tab" value="incidents">
            <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Search resident, SH code, or incident title..."
                   class="flex-1 min-w-[200px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 focus:border-[#0D9488] outline-none">
            <select name="severity" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700">
                <option value="">All Severities</option>
                @foreach($severityLabels as $sk => $sl)
                    <option value="{{ $sk }}" @selected(($severityFilter ?? '') === $sk)>{{ $sl }}</option>
                @endforeach
            </select>
            <select name="review" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2 font-semibold text-slate-700">
                <option value="">All Statuses</option>
                <option value="open" @selected(($reviewFilter ?? '') === 'open')>Open (Unreviewed)</option>
                <option value="reviewed" @selected(($reviewFilter ?? '') === 'reviewed')>Reviewed</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F172A] text-white font-semibold cursor-pointer">Filter</button>
            @if(($search ?? '') !== '' || ($severityFilter ?? '') !== '' || ($reviewFilter ?? '') !== '')
                <a href="{{ route('operations.incidents') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50">Reset</a>
            @endif
        </form>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.nav_incidents') }}</caption>
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[10.5px] text-slate-500 font-bold">
                        <tr>
                            <th scope="col" class="px-4 py-3">{{ __('shms.resident') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('shms.incident') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('shms.severity') }}</th>
                            <th scope="col" class="px-3 py-3">{{ __('shms.logged') }}</th>
                            <th scope="col" class="px-4 py-3 text-right">{{ __('shms.review') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($incidents as $inc)
                            <tr class="hover:bg-slate-50/70 {{ $inc->severity === 'critical' && !$inc->reviewed_at ? 'bg-red-50/30' : '' }}">
                                <td class="px-4 py-3">
                                    <a href="{{ route('clients.show', $inc->client_id) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">
                                        {{ $inc->client->displayName() }}
                                    </a>
                                    <div class="font-mono text-[10.5px] text-slate-500">{{ $inc->client->client_code }} &middot; {{ $inc->centre?->code }}</div>
                                </td>
                                <td class="px-3 py-3 space-y-1">
                                    <div class="font-semibold text-slate-900">
                                        {{ $inc->title }}
                                        <span class="text-slate-500 font-normal">({{ $categoryLabels[$inc->category] ?? str_replace('_', ' ', $inc->category) }})</span>
                                    </div>
                                    <div class="text-slate-600 max-w-md">{{ $inc->description }}</div>
                                    @if($inc->action_taken)
                                        <div class="text-[11px] text-[#0F766E] font-medium">{{ __('shms.action_taken') }}: {{ $inc->action_taken }}</div>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        @if($inc->photo_path)
                                            <button type="button" onclick="openIncidentPhotoModal(@js(route('files.incident.photo', $inc)), @js($inc->title))"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] text-[10.5px] font-bold cursor-pointer">
                                                View Evidence Photo
                                            </button>
                                        @endif
                                        @if($inc->maintenanceTicket)
                                            <a href="{{ route('maintenance.index') }}" class="px-2 py-0.5 rounded-md bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-[10px] font-bold">
                                                {{ $inc->maintenanceTicket->ticket_no }}
                                            </a>
                                        @endif
                                        @if((float) $inc->damage_fee_amount > 0)
                                            <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-800 font-mono text-[10px] font-bold">
                                                Damage: TZS {{ number_format((float) $inc->damage_fee_amount, 0) }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-0.5 rounded font-mono text-[10.5px] font-bold {{ $severityTones[$inc->severity] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $severityLabels[$inc->severity] ?? strtoupper((string) $inc->severity) }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-[11px] text-slate-500 whitespace-nowrap">
                                    <div class="font-mono">{{ $inc->occurred_at->format('d M Y H:i') }}</div>
                                    <div>{{ $inc->reporter?->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if($inc->reviewed_at)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10.5px] font-semibold">
                                            &#10003; {{ __('shms.reviewed') }}
                                        </span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $inc->reviewer?->name }}</div>
                                    @elseif(auth()->user()->hasPermission('operations.override'))
                                        <form method="POST" action="{{ route('operations.incidents.review', $inc) }}"
                                              data-confirm="{{ __('shms.confirm_ack_incident_message') }}"
                                              data-confirm-title="{{ __('shms.confirm_ack_incident_title') }}"
                                              data-confirm-label="{{ __('shms.acknowledge') }}"
                                              data-confirm-variant="primary">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-[11px] font-bold cursor-pointer">{{ __('shms.acknowledge') }}</button>
                                        </form>
                                    @else
                                        <span class="text-slate-500">{{ __('shms.open') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500 text-xs">{{ __('shms.no_incidents_yet') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($incidents->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $incidents->links() }}</div>
            @endif
        </div>
    @else
        {{-- TAB 2: Dormitory Cleanliness, Safety & Contraband Sweeps --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden text-xs">
            <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <span class="font-bold text-[#0F172A]">Dormitory Cleanliness, Safety &amp; Contraband Sweep Log</span>
                <span class="text-[11px] text-slate-500">Contraband findings auto-alert Leadership; safety hazards can auto-open Maintenance Tickets.</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[10.5px] text-slate-500 font-bold">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-3 py-3">Centre / Room</th>
                            <th class="px-3 py-3">Cleanliness</th>
                            <th class="px-3 py-3">Contraband Check</th>
                            <th class="px-3 py-3">Safety / Fixtures</th>
                            <th class="px-3 py-3">Notes &amp; Links</th>
                            <th class="px-4 py-3 text-right">Inspected By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($roomInspections as $swp)
                            <tr class="hover:bg-slate-50/70 {{ $swp->contraband_status === 'found' ? 'bg-red-50/40' : '' }}">
                                <td class="px-4 py-3 font-mono text-slate-600 whitespace-nowrap">{{ $swp->inspection_date?->format('d M Y') }}</td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-[#0F172A]">{{ $swp->room_label }}</div>
                                    <div class="font-mono text-[10.5px] text-slate-500">{{ $swp->centre?->code }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-0.5 rounded font-bold text-[10.5px] {{ $swp->cleanliness_status === 'pass' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $swp->cleanliness_status === 'pass' ? 'PASS' : 'NEEDS ATTENTION' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-0.5 rounded font-bold text-[10.5px] {{ $swp->contraband_status === 'found' ? 'bg-[#DC2626] text-white' : 'bg-emerald-50 text-emerald-700' }}">
                                        {{ $swp->contraband_status === 'found' ? 'CONTRABAND FOUND' : 'CLEAR ✓' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-0.5 rounded font-bold text-[10.5px] {{ $swp->safety_status === 'ok' ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $swp->safety_status === 'ok' ? 'OK' : 'REPAIR NEEDED' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-slate-600">
                                    <div>{{ $swp->notes ?: '—' }}</div>
                                    @if($swp->maintenanceTicket)
                                        <a href="{{ route('maintenance.index') }}" class="inline-block mt-1 px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-[10px] font-bold">
                                            {{ $swp->maintenanceTicket->ticket_no }}
                                        </a>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-slate-600 whitespace-nowrap">{{ $swp->inspector?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">No dormitory sweeps logged yet. Click "+ Log Dorm Sweep" to begin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($roomInspections->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $roomInspections->links() }}</div>
            @endif
        </div>
    @endif
</div>

{{-- Slide-Over Drawer: Log Incident (with Searchable Resident Filter) --}}
<div id="newIncidentDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="newIncidentDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('newIncidentDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="newIncidentDrawer-title" class="text-sm font-bold text-[#0F172A]">+ {{ __('shms.log_incident') }}</h2>
            <button type="button" onclick="closeShmsDrawer('newIncidentDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.incidents.store') }}" enctype="multipart/form-data" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 space-y-3">
                @include('clients.partials.form-errors')
                <div>
                    <label for="incAdmissionSearch" class="block font-semibold text-slate-700 mb-1">{{ __('shms.resident') }} *</label>
                    <input id="incAdmissionSearch" type="search" placeholder="Type resident name or SH code to filter..."
                           oninput="filterSelectOptions(this.value, 'incAdmission')"
                           class="w-full mb-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs focus:bg-white focus:border-[#0D9488] outline-none">
                    <select id="incAdmission" name="admission_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($admissions as $adm)
                            <option value="{{ $adm->id }}">{{ $adm->client->client_code }} — {{ $adm->client->displayName() }} ({{ $adm->bed?->room_name ?? 'No room' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="incCategory" class="block font-semibold text-slate-700 mb-1">{{ __('shms.category') }}</label>
                        <select id="incCategory" name="category" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            @foreach($incidentCategories as $ic)
                                <option value="{{ $ic->code }}">{{ $ic->label($locale) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="incSeverity" class="block font-semibold text-slate-700 mb-1">{{ __('shms.severity') }}</label>
                        <select id="incSeverity" name="severity" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="info">{{ __('shms.severity_info') }}</option>
                            <option value="low">{{ __('shms.severity_low') }}</option>
                            <option value="medium">{{ __('shms.severity_medium') }}</option>
                            <option value="critical">{{ __('shms.severity_critical') }} ({{ __('shms.alert_hq') }})</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="incTitle" class="block font-semibold text-slate-700 mb-1">{{ __('shms.incident_title') }} *</label>
                    <input id="incTitle" type="text" name="title" required placeholder="{{ __('shms.incident_title') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label for="incDescription" class="block font-semibold text-slate-700 mb-1">{{ __('shms.details') }} *</label>
                    <textarea id="incDescription" name="description" rows="3" required placeholder="{{ __('shms.details') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div>
                    <label for="incAction" class="block font-semibold text-slate-700 mb-1">{{ __('shms.immediate_action') }}</label>
                    <input id="incAction" type="text" name="action_taken" placeholder="{{ __('shms.immediate_action') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label for="incPhoto" class="block font-semibold text-slate-700 mb-1">{{ __('shms.photo_optional') }}</label>
                    <input id="incPhoto" type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 p-1.5 bg-slate-50">
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                    <div>
                        <label for="incDamageFee" class="block font-semibold text-slate-700 mb-1">{{ __('shms.damage_fee_optional') }}</label>
                        <input id="incDamageFee" type="number" name="damage_fee_amount" min="0" step="1000" placeholder="TZS" class="w-full rounded border border-slate-300 px-2.5 py-1.5 font-mono bg-white">
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="create_maintenance_ticket" value="1" class="rounded accent-[#0D9488]"> {{ __('shms.create_maintenance_ticket') }}</label>
                </div>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="share_with_parent" value="1" class="rounded accent-[#0D9488]"> {{ __('shms.parent_safe') }}</label>
                    <label class="flex items-center gap-1.5 font-bold text-red-700 cursor-pointer"><input type="checkbox" name="notify_hq" value="1" class="rounded accent-[#D97706]"> {{ __('shms.alert_hq') }}</label>
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newIncidentDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save_incident') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Slide-Over Drawer: Log Dormitory & Contraband Sweep --}}
<div id="newRoomSweepDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="newRoomSweepDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('newRoomSweepDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="newRoomSweepDrawer-title" class="text-sm font-bold text-[#0F172A]">+ Log Dormitory &amp; Contraband Sweep</h2>
            <button type="button" onclick="closeShmsDrawer('newRoomSweepDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer flex items-center justify-center" aria-label="Close">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.inspections.store') }}" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Room / Dormitory *</label>
                        @if(($rooms ?? collect())->isNotEmpty())
                            <select name="room_label" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                @foreach($rooms as $rm)
                                    <option value="{{ $rm }}">{{ $rm }}</option>
                                @endforeach
                                <option value="Common Area / Compound">Common Area / Compound</option>
                            </select>
                        @else
                            <input type="text" name="room_label" required placeholder="e.g. Room 1" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @endif
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Date *</label>
                        <input type="date" name="inspection_date" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Cleanliness *</label>
                        <select name="cleanliness_status" required class="w-full rounded-lg border border-slate-300 px-2 py-2 bg-white">
                            <option value="pass">Pass ✓</option>
                            <option value="needs_attention">Needs Attention</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Contraband *</label>
                        <select name="contraband_status" required class="w-full rounded-lg border border-slate-300 px-2 py-2 bg-white">
                            <option value="clear">Clear ✓</option>
                            <option value="found">Found (Alert HQ)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Safety / Fixtures *</label>
                        <select name="safety_status" required class="w-full rounded-lg border border-slate-300 px-2 py-2 bg-white">
                            <option value="ok">OK ✓</option>
                            <option value="repair_needed">Repair Needed</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Inspection Notes</label>
                    <textarea name="notes" rows="3" placeholder="e.g. Beds tidy, no unauthorized items, door lock checked..." class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>

                <label class="flex items-center gap-2 p-2.5 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer">
                    <input type="checkbox" name="create_maintenance_ticket" value="1" class="rounded accent-[#0D9488]">
                    <span>Auto-open Maintenance Ticket if Safety = Repair Needed</span>
                </label>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newRoomSweepDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Save Sweep</button>
            </div>
        </form>
    </div>
</div>

{{-- Secure Incident Evidence Photo Modal --}}
<div id="incidentPhotoModal" class="fixed inset-0 z-[70] hidden flex items-center justify-center p-4 no-print" role="dialog" aria-modal="true">
    <div onclick="closeIncidentPhotoModal()" class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs"></div>
    <div class="relative z-10 max-w-2xl w-full bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
            <h3 id="incidentPhotoTitle" class="text-sm font-bold text-[#0F172A]">Incident Evidence Photo</h3>
            <button type="button" onclick="closeIncidentPhotoModal()" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-600 cursor-pointer">&times;</button>
        </div>
        <div class="p-4 bg-slate-50 flex items-center justify-center max-h-[75vh] overflow-auto">
            <img id="incidentPhotoImg" src="" alt="Incident Evidence" class="max-w-full max-h-[68vh] rounded-lg border border-slate-200 object-contain">
        </div>
    </div>
</div>

<script>
function filterSelectOptions(query, selectId) {
    const q = (query || '').trim().toLowerCase();
    const sel = document.getElementById(selectId);
    if (!sel) return;
    let firstVisible = null;
    Array.from(sel.options).forEach(opt => {
        const match = !q || opt.text.toLowerCase().includes(q);
        opt.hidden = !match;
        if (match && !firstVisible) firstVisible = opt;
    });
    if (firstVisible && sel.selectedOptions[0]?.hidden) {
        sel.value = firstVisible.value;
    }
}
function openIncidentPhotoModal(url, title) {
    document.getElementById('incidentPhotoTitle').textContent = title || 'Incident Evidence Photo';
    document.getElementById('incidentPhotoImg').src = url;
    document.getElementById('incidentPhotoModal').classList.remove('hidden');
}
function closeIncidentPhotoModal() {
    document.getElementById('incidentPhotoModal').classList.add('hidden');
    document.getElementById('incidentPhotoImg').src = '';
}
</script>
@endsection
