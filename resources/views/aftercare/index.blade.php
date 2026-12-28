@extends('layouts.app')

@section('title', __('shms.nav_sub_aftercare_register') . ' — SHMS')

@section('content')
@php
    $defaultNextDate = today()->addDays($defaultIntervalDays)->toDateString();
    $totalLogsCount = $stats['scheduled'] + $stats['completed'] + $stats['missed'];
    $staffOptions = $staffList->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()->all();
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">

    {{-- Compact ERP Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">{{ __('shms.nav_sub_aftercare_register') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">{{ $stats['alumni_count'] }} {{ __('shms.dash_alumni') }}</span>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('aftercare.pdf') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                PDF
            </a>
            @if($canManage)
                <button type="button" onclick="openCheckinDrawer(null)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold shadow-xs cursor-pointer transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    + Check-In
                </button>
            @endif
        </div>
    </div>

    {{-- 4 Actionable KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('aftercare.index', ['tab' => 'roster', 'filter' => 'all']) }}"
           class="bg-white border {{ $tab === 'roster' && $rosterFilter === 'all' ? 'border-[#0F172A] ring-1 ring-[#0F172A]/10' : 'border-slate-200 hover:border-slate-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Alumni</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-[#0F172A] font-mono">{{ $stats['alumni_count'] }}</span>
                <span class="text-[11px] text-slate-500">{{ $stats['never_contacted'] }} never contacted</span>
            </div>
        </a>

        <a href="{{ route('aftercare.index', ['tab' => 'roster', 'filter' => 'due']) }}"
           class="bg-white border {{ $tab === 'roster' && $rosterFilter === 'due' ? 'border-[#D97706] ring-1 ring-[#D97706]/20' : 'border-slate-200 hover:border-amber-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $stats['due_count'] > 0 ? 'text-[#D97706]' : 'text-slate-500' }}">Due / Needs Check-In</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $stats['due_count'] > 0 ? 'text-[#D97706]' : 'text-[#0D9488]' }}">{{ $stats['due_count'] }}</span>
                <span class="text-[11px] text-slate-500">{{ $stats['scheduled'] }} scheduled</span>
            </div>
        </a>

        <a href="{{ route('aftercare.index', ['tab' => 'roster', 'filter' => 'sober']) }}"
           class="bg-white border {{ $tab === 'roster' && $rosterFilter === 'sober' ? 'border-[#0D9488] ring-1 ring-[#0D9488]/20' : 'border-slate-200 hover:border-teal-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0D9488]">Sober / Stable Rate</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-[#0D9488] font-mono">{{ $stats['sober_rate'] !== null ? $stats['sober_rate'].'%' : '—' }}</span>
                <span class="text-[11px] text-slate-500">{{ $stats['sober_count'] }} / {{ $stats['tracked_count'] }} tracked</span>
            </div>
        </a>

        <a href="{{ route('aftercare.index', ['tab' => 'roster', 'filter' => 'at_risk']) }}"
           class="bg-white border {{ $tab === 'roster' && $rosterFilter === 'at_risk' ? 'border-[#DC2626] ring-1 ring-[#DC2626]/20' : 'border-slate-200 hover:border-red-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $stats['at_risk_or_relapsed'] > 0 ? 'text-[#DC2626]' : 'text-slate-500' }}">At-Risk / Relapsed</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $stats['at_risk_or_relapsed'] > 0 ? 'text-[#DC2626]' : 'text-slate-400' }}">{{ $stats['at_risk_or_relapsed'] }}</span>
                <span class="text-[11px] text-slate-500">{{ $stats['completed'] }} check-ins done</span>
            </div>
        </a>
    </div>

    {{-- Chart #6: Alumni Sobriety Outcome Donut (Pure SVG — Zero PHI) --}}
    @php
        $soberCnt = (int) ($stats['sober_count'] ?? 0);
        $atRiskCnt = (int) ($stats['at_risk_or_relapsed'] ?? 0);
        $neverCnt = (int) ($stats['never_contacted'] ?? 0);
        $otherTracked = max(0, (int) ($stats['alumni_count'] ?? 0) - $soberCnt - $atRiskCnt - $neverCnt);
        $sobrietySegments = [
            ['label' => app()->getLocale() === 'sw' ? 'Imara / Sober' : 'Sober / Stable', 'value' => $soberCnt, 'color' => '#0D9488'],
            ['label' => app()->getLocale() === 'sw' ? 'Hatarini / Relapsed' : 'At-Risk / Relapsed', 'value' => $atRiskCnt, 'color' => '#DC2626'],
            ['label' => app()->getLocale() === 'sw' ? 'Hawajapigiwa' : 'Never Contacted', 'value' => $neverCnt, 'color' => '#D97706'],
        ];
        if ($otherTracked > 0) {
            $sobrietySegments[] = ['label' => app()->getLocale() === 'sw' ? 'Wengine' : 'Other Tracked', 'value' => $otherTracked, 'color' => '#64748B'];
        }
    @endphp
    @if(($stats['alumni_count'] ?? 0) > 0)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ app()->getLocale() === 'sw' ? 'Hali ya Uthabiti wa Wahitimu' : 'Alumni Sobriety Breakdown' }}</h2>
                <span class="font-mono text-[11px] text-slate-400">{{ $stats['tracked_count'] }}/{{ $stats['alumni_count'] }}</span>
            </div>
            <x-charts.donut
                :segments="$sobrietySegments"
                :centerValue="$stats['sober_rate'] !== null ? $stats['sober_rate'].'%' : '0%'"
                :centerLabel="app()->getLocale() === 'sw' ? 'Sober' : 'Sober'"
                :size="96"
            />
        </div>
    @endif

    {{-- Main Workspace Card with 2 Clean Tabs --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1">
                <a href="{{ route('aftercare.index', ['tab' => 'roster']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $tab === 'roster' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    Alumni Roster &amp; Due Queue
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ $tab === 'roster' ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-600' }}">{{ $stats['alumni_count'] }}</span>
                </a>
                <a href="{{ route('aftercare.index', ['tab' => 'logs']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $tab === 'logs' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    Follow-Up Activity Log
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ $tab === 'logs' ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-600' }}">{{ $totalLogsCount }}</span>
                </a>
            </div>

            {{-- Search Form --}}
            <form method="GET" action="{{ route('aftercare.index') }}" class="flex items-center gap-2 pb-2.5">
                <input type="hidden" name="tab" value="{{ $tab }}">
                @if($tab === 'roster')
                    <input type="hidden" name="filter" value="{{ $rosterFilter }}">
                @else
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <div class="relative">
                    <input type="text" name="q" value="{{ $search }}"
                           placeholder="{{ $tab === 'roster' ? 'Search name, code, phone, guardian...' : 'Search client or check-in notes...' }}"
                           class="w-60 sm:w-72 rounded-lg border border-slate-300 pl-8 pr-3 py-1.5 text-xs focus:border-[#0D9488] focus:outline-none">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                </div>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">Find</button>
                @if($search !== '')
                    <a href="{{ route('aftercare.index', ['tab' => $tab]) }}" class="text-xs text-slate-500 hover:text-slate-800 underline">Clear</a>
                @endif
            </form>
        </div>

        {{-- TAB 1: ALUMNI ROSTER & DUE QUEUE --}}
        @if($tab === 'roster')
            <div class="px-4 py-2.5 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center gap-1.5 text-[11px]">
                @php
                    $rosterPills = [
                        'all' => ['label' => 'All Alumni', 'count' => $stats['alumni_count']],
                        'due' => ['label' => 'Needs Check-In', 'count' => $stats['due_count']],
                        'never' => ['label' => 'Never Contacted', 'count' => $stats['never_contacted']],
                        'at_risk' => ['label' => 'At-Risk / Relapsed', 'count' => $stats['at_risk_or_relapsed']],
                        'sober' => ['label' => 'Sober / Stable', 'count' => $stats['sober_count']],
                    ];
                @endphp
                @foreach($rosterPills as $key => $pill)
                    <a href="{{ route('aftercare.index', ['tab' => 'roster', 'filter' => $key, 'q' => $search]) }}"
                       class="px-2.5 py-1 rounded-full font-semibold transition {{ $rosterFilter === $key ? 'bg-[#0F172A] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                        {{ $pill['label'] }} <span class="font-mono opacity-80 ml-0.5">({{ $pill['count'] }})</span>
                    </a>
                @endforeach
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">Alumni Aftercare Roster</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Alumnus &amp; Discharge</th>
                            <th scope="col" class="px-3 py-2.5">Contacts (Client &amp; Family)</th>
                            <th scope="col" class="px-3 py-2.5">Sobriety Status</th>
                            <th scope="col" class="px-3 py-2.5">Next Check-In</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rosterPaginator as $row)
                            <tr class="hover:bg-slate-50/70 transition {{ $row['current_sobriety'] === 'relapsed' ? 'bg-red-50/30' : '' }}">
                                <td class="px-4 py-3 align-top">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <a href="{{ route('clients.show', $row['client_id']) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">{{ $row['name'] }}</a>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]">{{ $row['centre_code'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-teal-50 text-[#0D9488] font-semibold text-[10px]">{{ $row['suggested_milestone_label'] }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 font-mono">
                                        {{ $row['client_code'] }} · Out {{ $row['discharge_date_label'] }}
                                        @if($row['days_post_discharge'] !== null)
                                            <span class="text-slate-400">({{ $row['days_post_discharge'] }}d ago)</span>
                                        @endif
                                    </div>
                                    @if($row['referred_at_label'])
                                        <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-[10px] font-semibold text-amber-800">
                                            Referred to Reception · {{ $row['referred_at_label'] }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-top space-y-1">
                                    @if($row['phone'])
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono text-[11px] text-slate-800">{{ $row['phone'] }}</span>
                                            <a href="tel:{{ $row['phone'] }}" class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold">Call</a>
                                            @if($row['whatsapp_phone'])
                                                <a href="https://wa.me/{{ $row['whatsapp_phone'] }}" target="_blank" rel="noopener" class="px-1.5 py-0.5 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[10px] font-semibold">WA</a>
                                            @endif
                                        </div>
                                    @else
                                        <div class="text-[11px] text-slate-400">No client phone</div>
                                    @endif

                                    @if($row['guardian_name'] || $row['guardian_phone'])
                                        <div class="flex items-center gap-1.5 flex-wrap text-[11px] text-slate-500">
                                            <span>Family: <strong class="text-slate-700 font-medium">{{ $row['guardian_name'] ?? 'Guardian' }}</strong></span>
                                            @if($row['guardian_phone'])
                                                <a href="tel:{{ $row['guardian_phone'] }}" class="font-mono text-slate-600 hover:text-[#0D9488] underline">{{ $row['guardian_phone'] }}</a>
                                                @if($row['guardian_whatsapp'])
                                                    <a href="https://wa.me/{{ $row['guardian_whatsapp'] }}" target="_blank" rel="noopener" class="px-1.5 py-0.5 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[10px] font-semibold">WA</a>
                                                @endif
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-top">
                                    @php
                                        $sob = $row['current_sobriety'];
                                        $sobBadge = match ($sob) {
                                            'sober' => 'bg-teal-50 text-[#0D9488] border-teal-200',
                                            'at_risk' => 'bg-amber-50 text-[#D97706] border-amber-200',
                                            'relapsed' => 'bg-red-50 text-[#DC2626] border-red-200',
                                            'unreachable' => 'bg-slate-100 text-slate-700 border-slate-300',
                                            default => 'bg-amber-50/70 text-amber-800 border-amber-200',
                                        };
                                        $sobText = match ($sob) {
                                            'sober' => 'Sober ✓',
                                            'at_risk' => 'At Risk',
                                            'relapsed' => 'Relapsed',
                                            'unreachable' => 'Unreachable',
                                            default => 'Never Contacted',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10.5px] font-bold {{ $sobBadge }}">{{ $sobText }}</span>
                                    @if($row['current_risk'] === 'high')
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-red-600 text-white text-[10px] font-bold uppercase">High Risk</span>
                                    @elseif($row['current_risk'] === 'moderate')
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">Mod Risk</span>
                                    @endif
                                    <div class="text-[11px] text-slate-500 mt-1">
                                        @if($row['last_checkin_date'])
                                            Last: {{ $row['last_checkin_date'] }} ({{ $row['last_checkin_channel'] }})
                                        @else
                                            No check-in logged yet
                                        @endif
                                    </div>
                                </td>

                                <td class="px-3 py-3 align-top">
                                    <div class="font-mono font-semibold {{ $row['is_overdue'] ? 'text-[#DC2626]' : ($row['is_due_soon'] ? 'text-[#D97706]' : 'text-slate-700') }}">
                                        {{ $row['next_due_label'] }}
                                    </div>
                                    <div class="mt-0.5">
                                        @if($row['is_overdue'])
                                            <span class="px-1.5 py-0.5 rounded bg-red-100 text-[#DC2626] text-[10px] font-bold uppercase">Overdue</span>
                                        @elseif($row['is_due_soon'])
                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">Due Soon</span>
                                        @else
                                            <span class="text-[10.5px] text-slate-400">Upcoming</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($canManage)
                                            <button type="button" onclick="openCheckinDrawer({{ $row['client_id'] }})"
                                                    class="px-2.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-[11px] font-bold cursor-pointer transition">
                                                Log Check-In
                                            </button>
                                        @endif
                                        <button type="button" onclick="openHistoryDrawer({{ $row['client_id'] }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer transition">
                                            History ({{ $row['checkins_count'] }})
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center text-slate-400">
                                    No alumni match this filter in your assigned centre(s).
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($rosterPaginator->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $rosterPaginator->links() }}</div>
            @endif
        @else
            {{-- TAB 2: FOLLOW-UP ACTIVITY LOG --}}
            <div class="px-4 py-2.5 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center gap-1.5 text-[11px]">
                @php
                    $logPills = [
                        'all' => ['label' => 'All Entries', 'count' => $totalLogsCount],
                        'scheduled' => ['label' => 'Scheduled', 'count' => $stats['scheduled']],
                        'completed' => ['label' => 'Completed', 'count' => $stats['completed']],
                        'missed' => ['label' => 'Missed', 'count' => $stats['missed']],
                        'at_risk' => ['label' => 'At-Risk / Relapsed', 'count' => null],
                    ];
                @endphp
                @foreach($logPills as $key => $pill)
                    <a href="{{ route('aftercare.index', ['tab' => 'logs', 'status' => $key, 'q' => $search]) }}"
                       class="px-2.5 py-1 rounded-full font-semibold transition {{ $statusFilter === $key ? 'bg-[#0F172A] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                        {{ $pill['label'] }}@if($pill['count'] !== null) <span class="font-mono opacity-80 ml-0.5">({{ $pill['count'] }})</span>@endif
                    </a>
                @endforeach
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">Aftercare Follow-Up Activity Log</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Alumnus &amp; Milestone</th>
                            <th scope="col" class="px-3 py-2.5">Date &amp; Channel</th>
                            <th scope="col" class="px-3 py-2.5">Outcome &amp; Notes</th>
                            <th scope="col" class="px-3 py-2.5">Entry Status</th>
                            <th scope="col" class="px-4 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($followups as $fu)
                            @php
                                $ind = is_array($fu->recovery_indicators) ? $fu->recovery_indicators : [];
                                $completePayload = [
                                    'id' => $fu->id,
                                    'url' => route('aftercare.complete', $fu->id),
                                    'missed_url' => route('aftercare.missed', $fu->id),
                                    'client_name' => $fu->client?->displayName() ?? 'Alumnus',
                                    'client_phone' => $fu->client?->phone,
                                    'guardian_name' => $fu->client?->primaryGuardian?->full_name,
                                    'guardian_phone' => $fu->client?->primaryGuardian?->phone,
                                    'channel' => $fu->contact_channel,
                                    'contact_person' => $fu->contact_person ?? 'client',
                                    'followup_date' => $fu->followup_date?->format('d M Y'),
                                    'notes' => $fu->notes ?? '',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-4 py-3 align-top">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <a href="{{ route('clients.show', $fu->client_id) }}" class="font-bold text-[#0F172A] hover:text-[#0D9488]">{{ $fu->client?->displayName() }}</a>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]">{{ $fu->centre?->code }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        <span class="font-semibold text-[#0D9488]">{{ \App\Models\AftercareFollowup::milestoneLabel($fu->milestone_stage) }}</span>
                                        <span class="text-slate-400">· By {{ $fu->logger?->name ?? 'System' }}</span>
                                    </div>
                                </td>

                                <td class="px-3 py-3 align-top">
                                    <div class="font-mono font-semibold text-slate-800">{{ $fu->followup_date?->format('d M Y') }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        {{ \App\Models\AftercareFollowup::channelLabel($fu->contact_channel) }}
                                        · {{ \App\Models\AftercareFollowup::contactPersonLabel($fu->contact_person) }}
                                    </div>
                                </td>

                                <td class="px-3 py-3 align-top max-w-md">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded text-[10.5px] font-bold uppercase {{ $fu->sobriety_status === 'sober' ? 'bg-teal-50 text-[#0D9488]' : ($fu->sobriety_status === 'relapsed' ? 'bg-red-100 text-[#DC2626]' : 'bg-amber-50 text-[#D97706]') }}">{{ str_replace('_', ' ', $fu->sobriety_status) }}</span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase {{ $fu->risk_level === 'high' ? 'bg-red-600 text-white' : ($fu->risk_level === 'moderate' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">{{ $fu->risk_level }} risk</span>
                                        @if(!empty($ind['attending_aa_na']))
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">AA/NA ✓</span>
                                        @endif
                                        @if(!empty($ind['family_support_stable']))
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Family ✓</span>
                                        @endif
                                        @if(!empty($ind['employed_or_schooling']))
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Work/Study ✓</span>
                                        @endif
                                    </div>
                                    @if($fu->notes)
                                        <p class="text-[11.5px] text-slate-600 mt-1.5 leading-relaxed">{{ $fu->notes }}</p>
                                    @else
                                        <p class="text-[11px] text-slate-400 italic mt-1">No notes recorded.</p>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-top">
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold capitalize {{ $fu->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : ($fu->status === 'scheduled' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600') }}">{{ $fu->status }}</span>
                                    @if($fu->next_followup_date)
                                        <div class="text-[11px] text-slate-500 mt-1 font-mono">Next: {{ $fu->next_followup_date->format('d M Y') }}</div>
                                    @endif
                                </td>

                                <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                    @if($fu->status === 'scheduled' && $canManage)
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" data-fu='@json($completePayload)' onclick="openCompleteModal(this)"
                                                    class="px-2.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-[11px] font-bold cursor-pointer">
                                                Complete
                                            </button>
                                            <button type="button" data-fu='@json($completePayload)' onclick="openMissedModal(this)"
                                                    class="px-2 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                                Missed
                                            </button>
                                        </div>
                                    @else
                                        <button type="button" onclick="openHistoryDrawer({{ $fu->client_id }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            History
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-12 text-center text-slate-400">
                                    No follow-up check-ins logged yet. Switch to <strong>Alumni Roster</strong> to call &amp; log your first check-in.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($followups->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $followups->links() }}</div>
            @endif
        @endif
    </div>
</div>

{{-- ===================================================================== --}}
{{-- SLIDE-OVER 1: LOG / SCHEDULE AFTERCARE CHECK-IN DRAWER                --}}
{{-- ===================================================================== --}}
@if($canManage)
<div id="checkinDrawerBackdrop" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] flex justify-end">
    <div class="w-full max-w-lg bg-white h-full shadow-2xl flex flex-col overflow-hidden">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold">Log Aftercare Check-In</h2>
                <p class="text-[11px] text-slate-300 mt-0.5">Record sobriety outcome, support status, and next check-in date.</p>
            </div>
            <button type="button" onclick="closeCheckinDrawer()" class="p-1.5 rounded-lg text-slate-300 hover:bg-white/10 cursor-pointer" aria-label="Close">✕</button>
        </div>

        <form method="POST" action="{{ route('aftercare.store') }}" class="flex-1 overflow-y-auto p-5 space-y-4">
            @csrf
            <input type="hidden" name="return_tab" value="{{ $tab }}">

            {{-- Searchable Alumnus Picker --}}
            <div>
                <label class="block text-xs font-bold text-slate-800 mb-1">Alumnus <span class="text-red-600">*</span></label>
                <input type="text" id="drawerClientSearch" oninput="filterDrawerClientOptions()"
                       placeholder="Type name or client code to filter..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs mb-1.5 focus:border-[#0D9488] focus:outline-none">
                <select name="client_id" id="drawerClientSelect" required onchange="syncDrawerClientInfo()"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white font-medium">
                    <option value="">Select alumnus...</option>
                    @foreach($allAlumni as $al)
                        <option value="{{ $al['client_id'] }}">{{ $al['name'] }} ({{ $al['client_code'] }}) — {{ $al['centre_code'] }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Live Quick Contact Strip (Shown when Alumnus selected) --}}
            <div id="drawerContactCard" class="hidden rounded-xl border border-teal-200 bg-teal-50/50 p-3 space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-[#0F172A]" id="dcName"></span>
                    <span class="text-[11px] font-mono text-slate-600" id="dcDischarge"></span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px]" id="dcPhones"></div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Milestone Stage</label>
                    <select name="milestone_stage" id="drawerMilestone" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="month_1">Month 1 Check-In</option>
                        <option value="month_3">Month 3 Check-In</option>
                        <option value="month_6">Month 6 Check-In</option>
                        <option value="month_12">Month 12 Graduation Review</option>
                        <option value="ad_hoc">Ad-Hoc / Urgent Call</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Entry Status</label>
                    <select name="status" id="drawerStatus" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="completed">Completed Check-In</option>
                        <option value="scheduled">Schedule Future Reminder</option>
                        <option value="missed">Missed / No Answer</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Date <span class="text-red-600">*</span></label>
                    <input type="date" name="followup_date" required value="{{ today()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Channel</label>
                    <select name="contact_channel" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs bg-white">
                        <option value="phone">Phone Call</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="family_call">Family Call</option>
                        <option value="visit">Centre / Home Visit</option>
                        <option value="alumni_group">Alumni Group</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Spoke With</label>
                    <select name="contact_person" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs bg-white">
                        <option value="client">Alumnus Directly</option>
                        <option value="guardian_family">Parent / Guardian</option>
                        <option value="both">Alumnus &amp; Family</option>
                        <option value="sponsor">Sponsor / Mentor</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sobriety Status</label>
                    <select name="sobriety_status" id="drawerSobriety" onchange="autoAdjustRisk()" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="sober">Sober / Clean</option>
                        <option value="at_risk">At Risk (Cravings / Triggers)</option>
                        <option value="relapsed">Relapsed (Needs Intervention)</option>
                        <option value="unreachable">Unreachable</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Risk Level</label>
                    <select name="risk_level" id="drawerRisk" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="low">Low</option>
                        <option value="moderate">Moderate</option>
                        <option value="high">High (Triggers Alert)</option>
                    </select>
                </div>
            </div>

            {{-- Lightweight Non-Clinical Recovery Indicators --}}
            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3">
                <div class="text-[11px] font-bold text-slate-700 uppercase tracking-wide mb-2">Recovery Support Check (Optional)</div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="ind_aa_na" value="1" class="rounded border-slate-300 text-[#0D9488]">
                        <span>Attending AA/NA</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="ind_family_support" value="1" class="rounded border-slate-300 text-[#0D9488]">
                        <span>Family Stable</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="ind_employed_schooling" value="1" class="rounded border-slate-300 text-[#0D9488]">
                        <span>Work / Study</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Check-In Notes</label>
                <textarea name="notes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="Support network, home environment, triggers, agreed next steps..."></textarea>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-1 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Next Follow-Up Date</label>
                    <input type="date" name="next_followup_date" value="{{ $defaultNextDate }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Coordinator</label>
                    <select name="assigned_to" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        @foreach($staffOptions as $st)
                            <option value="{{ $st['id'] }}" @selected($st['id'] === auth()->id())>{{ $st['name'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input type="checkbox" name="auto_schedule_next" value="1" checked class="rounded border-slate-300 text-[#0D9488]">
                <span>Auto-schedule next check-in reminder on the date above (default +{{ $defaultIntervalDays }}d)</span>
            </label>

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" onclick="closeCheckinDrawer()" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">Save Check-In</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ===================================================================== --}}
{{-- SLIDE-OVER 2: ALUMNI FOLLOW-UP HISTORY & RE-ADMISSION REFERRAL DRAWER --}}
{{-- ===================================================================== --}}
<div id="historyDrawerBackdrop" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] flex justify-end">
    <div class="w-full max-w-xl bg-white h-full shadow-2xl flex flex-col overflow-hidden">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold" id="hdName">Alumni History</h2>
                <p class="text-[11px] text-slate-300 mt-0.5 font-mono" id="hdMeta"></p>
            </div>
            <button type="button" onclick="closeHistoryDrawer()" class="p-1.5 rounded-lg text-slate-300 hover:bg-white/10 cursor-pointer" aria-label="Close">✕</button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4">
            {{-- Contacts & Milestone Summary --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-slate-700">Direct &amp; Family Contacts</span>
                    <span class="font-mono text-[11px] text-slate-500" id="hdNextDue"></span>
                </div>
                <div id="hdContacts" class="space-y-1 text-xs"></div>
            </div>

            {{-- Re-Admission Referral Box (Only for aftercare.manage) --}}
            @if($canManage)
            <div id="hdReferBox" class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-amber-900">Need Re-Admission?</span>
                    <span id="hdReferredBadge" class="hidden px-2 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-bold"></span>
                </div>
                <p class="text-[11px] text-amber-800">Send a non-clinical re-admission referral directly to Reception Inquiries &amp; notify centre leadership.</p>
                <form id="hdReferForm" method="POST" action="" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text" name="referral_note" placeholder="Brief reason / family request..." class="flex-1 rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#D97706] hover:bg-amber-700 text-white text-xs font-bold cursor-pointer whitespace-nowrap">
                        Refer to Reception
                    </button>
                </form>
            </div>
            @endif

            {{-- Timeline --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Check-In Timeline</h3>
                    @if($canManage)
                        <button type="button" id="hdQuickLogBtn" class="text-xs font-bold text-[#0D9488] hover:underline cursor-pointer">+ Log New Check-In</button>
                    @endif
                </div>
                <div id="hdTimeline" class="space-y-2.5"></div>
            </div>
        </div>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- MODAL 3: COMPLETE SCHEDULED FOLLOW-UP                                 --}}
{{-- ===================================================================== --}}
@if($canManage)
<div id="completeModalBackdrop" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold">Complete Scheduled Check-In</h3>
                <p class="text-[11px] text-slate-300" id="cmClientMeta"></p>
            </div>
            <button type="button" onclick="closeCompleteModal()" class="text-slate-300 hover:text-white cursor-pointer">✕</button>
        </div>
        <form id="completeModalForm" method="POST" action="" class="p-5 space-y-3.5">
            @csrf
            <input type="hidden" name="return_tab" value="logs">

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Channel</label>
                    <select name="contact_channel" id="cmChannel" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="phone">Phone Call</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="family_call">Family Call</option>
                        <option value="visit">Centre / Home Visit</option>
                        <option value="alumni_group">Alumni Group</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Spoke With</label>
                    <select name="contact_person" id="cmPerson" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="client">Alumnus Directly</option>
                        <option value="guardian_family">Parent / Guardian</option>
                        <option value="both">Alumnus &amp; Family</option>
                        <option value="sponsor">Sponsor / Mentor</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sobriety Status</label>
                    <select name="sobriety_status" id="cmSobriety" onchange="if(this.value==='relapsed'){document.getElementById('cmRisk').value='high';}else if(this.value==='at_risk'){document.getElementById('cmRisk').value='moderate';}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="sober">Sober / Clean</option>
                        <option value="at_risk">At Risk</option>
                        <option value="relapsed">Relapsed</option>
                        <option value="unreachable">Unreachable</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Risk Level</label>
                    <select name="risk_level" id="cmRisk" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs bg-white">
                        <option value="low">Low</option>
                        <option value="moderate">Moderate</option>
                        <option value="high">High</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-3 text-xs pt-1">
                <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="ind_aa_na" value="1" class="rounded border-slate-300 text-[#0D9488]"> AA/NA</label>
                <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="ind_family_support" value="1" class="rounded border-slate-300 text-[#0D9488]"> Family OK</label>
                <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="ind_employed_schooling" value="1" class="rounded border-slate-300 text-[#0D9488]"> Work/Study</label>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Outcome Notes</label>
                <textarea name="notes" id="cmNotes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="Summary of conversation and next steps..."></textarea>
            </div>

            <div class="grid grid-cols-1 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Next Follow-Up Date</label>
                    <input type="date" name="next_followup_date" value="{{ $defaultNextDate }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" name="auto_schedule_next" value="1" checked class="rounded border-slate-300 text-[#0D9488]">
                    <span>Auto-schedule next check-in reminder</span>
                </label>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeCompleteModal()" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">Mark Completed</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 4: MARK MISSED & RESCHEDULE --}}
<div id="missedModalBackdrop" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-[1px] flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-800 text-white flex items-center justify-between">
            <h3 class="text-sm font-extrabold">Mark Check-In Missed</h3>
            <button type="button" onclick="closeMissedModal()" class="text-slate-300 hover:text-white cursor-pointer">✕</button>
        </div>
        <form id="missedModalForm" method="POST" action="" class="p-5 space-y-3">
            @csrf
            <input type="hidden" name="return_tab" value="logs">
            <p class="text-xs text-slate-600" id="mmClientMeta"></p>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason / Attempt Notes</label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="Phone switched off, no answer after 2 calls..."></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reschedule Follow-Up (Optional)</label>
                <input type="date" name="reschedule_date" value="{{ today()->addDays(7)->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeMissedModal()" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#D97706] hover:bg-amber-700 text-white text-xs font-bold cursor-pointer">Mark Missed</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
const SHMS_ALUMNI_MAP = @json($alumniDrawerMap);

function escHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function openCheckinDrawer(clientId) {
    const bd = document.getElementById('checkinDrawerBackdrop');
    if (!bd) return;
    const sel = document.getElementById('drawerClientSelect');
    const search = document.getElementById('drawerClientSearch');
    if (search) { search.value = ''; filterDrawerClientOptions(); }
    if (clientId && sel) {
        sel.value = String(clientId);
    } else if (sel) {
        sel.value = '';
    }
    syncDrawerClientInfo();
    bd.classList.remove('hidden');
}

function closeCheckinDrawer() {
    const bd = document.getElementById('checkinDrawerBackdrop');
    if (bd) bd.classList.add('hidden');
}

function filterDrawerClientOptions() {
    const q = (document.getElementById('drawerClientSearch')?.value || '').toLowerCase().trim();
    const sel = document.getElementById('drawerClientSelect');
    if (!sel) return;
    Array.from(sel.options).forEach((opt, idx) => {
        if (idx === 0) return;
        opt.hidden = q !== '' && !opt.textContent.toLowerCase().includes(q);
    });
}

function syncDrawerClientInfo() {
    const sel = document.getElementById('drawerClientSelect');
    const card = document.getElementById('drawerContactCard');
    if (!sel || !card) return;
    const item = SHMS_ALUMNI_MAP[sel.value];
    if (!item) {
        card.classList.add('hidden');
        return;
    }
    card.classList.remove('hidden');
    document.getElementById('dcName').textContent = item.name + ' (' + item.code + ')';
    document.getElementById('dcDischarge').textContent = 'Out ' + item.discharge_date + (item.days_post_discharge !== null ? ' · ' + item.days_post_discharge + 'd' : '');
    const mSel = document.getElementById('drawerMilestone');
    if (mSel && item.suggested_milestone) mSel.value = item.suggested_milestone;

    let html = '';
    if (item.phone) {
        html += '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200">'
            + '<strong>Client:</strong> ' + escHtml(item.phone)
            + ' <a href="tel:' + escHtml(item.phone) + '" class="text-[#0D9488] font-bold underline ml-1">Call</a>'
            + (item.whatsapp_phone ? ' <a href="https://wa.me/' + escHtml(item.whatsapp_phone) + '" target="_blank" rel="noopener" class="text-emerald-700 font-bold underline">WA</a>' : '')
            + '</span>';
    }
    if (item.guardian_phone) {
        html += '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200">'
            + '<strong>' + escHtml(item.guardian_name || 'Family') + ':</strong> ' + escHtml(item.guardian_phone)
            + ' <a href="tel:' + escHtml(item.guardian_phone) + '" class="text-[#0D9488] font-bold underline ml-1">Call</a>'
            + (item.guardian_whatsapp ? ' <a href="https://wa.me/' + escHtml(item.guardian_whatsapp) + '" target="_blank" rel="noopener" class="text-emerald-700 font-bold underline">WA</a>' : '')
            + '</span>';
    }
    document.getElementById('dcPhones').innerHTML = html || '<span class="text-slate-400">No phone numbers on file</span>';
}

function autoAdjustRisk() {
    const sob = document.getElementById('drawerSobriety')?.value;
    const risk = document.getElementById('drawerRisk');
    if (!risk) return;
    if (sob === 'relapsed') risk.value = 'high';
    else if (sob === 'at_risk') risk.value = 'moderate';
    else if (sob === 'sober') risk.value = 'low';
}

function openHistoryDrawer(clientId) {
    const item = SHMS_ALUMNI_MAP[String(clientId)];
    if (!item) return;
    document.getElementById('hdName').textContent = item.name;
    document.getElementById('hdMeta').textContent = item.code + ' · ' + item.centre_code + ' · Discharged ' + item.discharge_date
        + (item.days_post_discharge !== null ? ' (' + item.days_post_discharge + ' days ago)' : '');
    document.getElementById('hdNextDue').textContent = 'Next due: ' + item.next_due_label;

    let cHtml = '';
    cHtml += '<div><strong>Alumnus:</strong> ' + (item.phone ? '<span class="font-mono">' + escHtml(item.phone) + '</span> <a href="tel:' + escHtml(item.phone) + '" class="ml-1 text-[#0D9488] font-bold underline">Call</a>' + (item.whatsapp_phone ? ' <a href="https://wa.me/' + escHtml(item.whatsapp_phone) + '" target="_blank" rel="noopener" class="ml-1 text-emerald-700 font-bold underline">WhatsApp</a>' : '') : '<span class="text-slate-400">Not recorded</span>') + '</div>';
    cHtml += '<div><strong>Family / Guardian:</strong> ' + escHtml(item.guardian_name || '—') + (item.guardian_relation ? ' (' + escHtml(item.guardian_relation) + ')' : '')
        + (item.guardian_phone ? ' · <span class="font-mono">' + escHtml(item.guardian_phone) + '</span> <a href="tel:' + escHtml(item.guardian_phone) + '" class="ml-1 text-[#0D9488] font-bold underline">Call</a>' + (item.guardian_whatsapp ? ' <a href="https://wa.me/' + escHtml(item.guardian_whatsapp) + '" target="_blank" rel="noopener" class="ml-1 text-emerald-700 font-bold underline">WhatsApp</a>' : '') : '') + '</div>';
    document.getElementById('hdContacts').innerHTML = cHtml;

    const referForm = document.getElementById('hdReferForm');
    if (referForm) referForm.action = item.refer_url;
    const refBadge = document.getElementById('hdReferredBadge');
    if (refBadge) {
        if (item.referred_at) {
            refBadge.textContent = 'Referred ' + item.referred_at;
            refBadge.classList.remove('hidden');
        } else {
            refBadge.classList.add('hidden');
        }
    }

    const qBtn = document.getElementById('hdQuickLogBtn');
    if (qBtn) {
        qBtn.onclick = function() { closeHistoryDrawer(); openCheckinDrawer(item.id); };
    }

    const tl = document.getElementById('hdTimeline');
    if (!item.history || item.history.length === 0) {
        tl.innerHTML = '<div class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400">No follow-up check-ins recorded for this alumnus yet.</div>';
    } else {
        tl.innerHTML = item.history.map(h => {
            const sobColor = h.sobriety === 'sober' ? 'bg-teal-50 text-[#0D9488]' : (h.sobriety === 'relapsed' ? 'bg-red-100 text-[#DC2626]' : 'bg-amber-50 text-[#D97706]');
            const pills = [];
            if (h.indicators && h.indicators.attending_aa_na) pills.push('AA/NA ✓');
            if (h.indicators && h.indicators.family_support_stable) pills.push('Family ✓');
            if (h.indicators && h.indicators.employed_or_schooling) pills.push('Work/Study ✓');
            return '<div class="rounded-xl border border-slate-200 p-3.5 space-y-1.5">'
                + '<div class="flex items-center justify-between gap-2">'
                + '<div class="flex items-center gap-1.5 flex-wrap">'
                + '<span class="font-mono font-bold text-xs text-[#0F172A]">' + escHtml(h.date) + '</span>'
                + '<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold">' + escHtml(h.milestone) + '</span>'
                + '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase ' + sobColor + '">' + escHtml(String(h.sobriety).replace('_', ' ')) + '</span>'
                + '</div>'
                + '<span class="text-[10.5px] font-semibold capitalize text-slate-500">' + escHtml(h.status) + '</span>'
                + '</div>'
                + '<div class="text-[11px] text-slate-500">' + escHtml(h.channel) + ' · ' + escHtml(h.contact_person) + ' · Logged by ' + escHtml(h.logged_by) + '</div>'
                + (pills.length ? '<div class="flex gap-1.5 flex-wrap">' + pills.map(p => '<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">' + escHtml(p) + '</span>').join('') + '</div>' : '')
                + (h.notes ? '<p class="text-xs text-slate-700 leading-relaxed pt-0.5">' + escHtml(h.notes) + '</p>' : '')
                + (h.next_date ? '<div class="text-[10.5px] font-mono text-slate-400">Next scheduled: ' + escHtml(h.next_date) + '</div>' : '')
                + '</div>';
        }).join('');
    }

    document.getElementById('historyDrawerBackdrop').classList.remove('hidden');
}

function closeHistoryDrawer() {
    document.getElementById('historyDrawerBackdrop').classList.add('hidden');
}

function openCompleteModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-fu') || '{}');
    const form = document.getElementById('completeModalForm');
    if (!form) return;
    form.action = data.url || '';
    document.getElementById('cmClientMeta').textContent = (data.client_name || '') + ' · Scheduled ' + (data.followup_date || '')
        + (data.client_phone ? ' · ' + data.client_phone : '');
    document.getElementById('cmChannel').value = data.channel || 'phone';
    document.getElementById('cmPerson').value = data.contact_person || 'client';
    document.getElementById('cmNotes').value = '';
    document.getElementById('completeModalBackdrop').classList.remove('hidden');
}

function closeCompleteModal() {
    const bd = document.getElementById('completeModalBackdrop');
    if (bd) bd.classList.add('hidden');
}

function openMissedModal(btn) {
    const data = JSON.parse(btn.getAttribute('data-fu') || '{}');
    const form = document.getElementById('missedModalForm');
    if (!form) return;
    form.action = data.missed_url || '';
    document.getElementById('mmClientMeta').textContent = (data.client_name || '') + ' (Scheduled ' + (data.followup_date || '') + ')';
    document.getElementById('missedModalBackdrop').classList.remove('hidden');
}

function closeMissedModal() {
    const bd = document.getElementById('missedModalBackdrop');
    if (bd) bd.classList.add('hidden');
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeCheckinDrawer();
        closeHistoryDrawer();
        closeCompleteModal();
        closeMissedModal();
    }
});
</script>
@endsection
