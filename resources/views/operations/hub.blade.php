@extends('layouts.app')

@section('title', 'House Operations Hub — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $currency = \App\Models\AppSetting::getVal('default_currency', 'TZS') ?: 'TZS';
    $occupancyPct = $totalBeds > 0 ? (int) round(($occupiedBeds / $totalBeds) * 100) : 0;
    $urgentTotal = $overdueHomePasses->count()
        + $missingToday->count()
        + $openIncidents->count()
        + $overdueAdvances->count()
        + $openTickets->where('urgency', 'critical')->count();
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-12">
    {{-- Executive Header & Quick Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">
                {{ $sw ? 'Kituo cha Usimamizi wa Nyumba (House Hub)' : 'House Operations Hub' }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ today()->format('l, d M Y') }} &middot;
                {{ $sw ? 'Ufuatiliaji wa kila siku wa wakazi, usalama, ukaguzi wa vyumba, zamu na fedha za uendeshaji.' : 'Daily residential headcount, gate passes, dorm safety sweeps, shift handovers & house funds.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('operations.roll-call') }}" class="px-3.5 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                {{ $sw ? 'Anza Roll Call' : 'Daily Roll Call' }}
            </a>
            <a href="{{ route('operations.incidents', ['tab' => 'sweeps']) }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-semibold">
                + {{ $sw ? 'Ukaguzi wa Vyumba' : 'Dorm Sweep' }}
            </a>
            <a href="{{ route('operations.visitors') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-semibold">
                + {{ $sw ? 'Mgeni / Pass' : 'Visitor / Pass' }}
            </a>
            <a href="{{ route('operations.handover') }}" class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold">
                {{ $sw ? 'Makabidhiano ya Zamu' : 'Shift Handover' }}
            </a>
        </div>
    </div>

    {{-- 4 Executive House Operations KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <a href="{{ route('operations.roll-call') }}" class="bg-white border {{ $missingToday->isNotEmpty() ? 'border-red-300 bg-red-50/20' : 'border-slate-200' }} hover:border-[#0D9488] rounded-2xl p-4 transition block">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Residents On-Site</span>
                @if($missingToday->isNotEmpty())
                    <span class="px-2 py-0.5 rounded bg-[#DC2626] text-white font-mono text-[10px] font-bold">{{ $missingToday->count() }} MISSING</span>
                @else
                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[10px] font-bold">{{ $occupancyPct }}% BEDS</span>
                @endif
            </div>
            <div class="mt-1.5 font-mono text-2xl font-extrabold text-[#0F172A]">
                {{ $presentToday }} <span class="text-sm font-semibold text-slate-400">/ {{ $activeResidentsCount }}</span>
            </div>
            <div class="mt-1 text-[11px] text-slate-500">
                AM: <strong class="font-mono">{{ $amRollLogs->count() }}</strong> &middot;
                PM: <strong class="font-mono">{{ $pmRollLogs->count() }}</strong> &middot;
                Sick/Hosp: <strong class="font-mono {{ $sickOrHospitalToday > 0 ? 'text-[#D97706]' : '' }}">{{ $sickOrHospitalToday }}</strong>
            </div>
        </a>

        <a href="{{ route('operations.visitors', $overdueHomePasses->isNotEmpty() ? ['type' => 'overdue'] : []) }}" class="bg-white border {{ $overdueHomePasses->isNotEmpty() ? 'border-red-300 bg-red-50/20' : 'border-slate-200' }} hover:border-[#0D9488] rounded-2xl p-4 transition block">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Gate &amp; Home Passes</span>
                @if($overdueHomePasses->isNotEmpty())
                    <span class="px-2 py-0.5 rounded bg-[#DC2626] text-white font-mono text-[10px] font-bold">{{ $overdueHomePasses->count() }} OVERDUE</span>
                @endif
            </div>
            <div class="mt-1.5 font-mono text-2xl font-extrabold {{ $overdueHomePasses->isNotEmpty() ? 'text-[#DC2626]' : 'text-[#0F172A]' }}">
                {{ $activeHomePasses->count() }} <span class="text-sm font-semibold text-slate-400">Out</span>
            </div>
            <div class="mt-1 text-[11px] text-slate-500">
                On-site Visitors: <strong class="font-mono">{{ $activeVisitorsCount }}</strong> &middot;
                Overdue: <strong class="font-mono {{ $overdueHomePasses->isNotEmpty() ? 'text-[#DC2626]' : 'text-emerald-700' }}">{{ $overdueHomePasses->count() }}</strong>
            </div>
        </a>

        <a href="{{ route('operations.incidents') }}" class="bg-white border {{ $openIncidentsCount > 0 || $todaySweepsIssues > 0 ? 'border-amber-300' : 'border-slate-200' }} hover:border-[#0D9488] rounded-2xl p-4 transition block">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Safety &amp; Dorm Sweeps</span>
                <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold {{ $todaySweepsCount > 0 ? ($todaySweepsIssues > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700') : 'bg-slate-100 text-slate-600' }}">
                    {{ $todaySweepsCount > 0 ? $todaySweepsCount . ' SWEPT' : 'PENDING' }}
                </span>
            </div>
            <div class="mt-1.5 font-mono text-2xl font-extrabold {{ $openIncidentsCount > 0 ? 'text-[#D97706]' : 'text-[#0F172A]' }}">
                {{ $openIncidentsCount }} <span class="text-sm font-semibold text-slate-400">Open Incidents</span>
            </div>
            <div class="mt-1 text-[11px] text-slate-500">
                Sweep flags today: <strong class="font-mono {{ $todaySweepsIssues > 0 ? 'text-[#DC2626]' : 'text-emerald-700' }}">{{ $todaySweepsIssues }}</strong>
            </div>
        </a>

        <a href="{{ route('requisitions.index') }}" class="bg-white border {{ $overdueAdvances->isNotEmpty() ? 'border-red-300 bg-red-50/20' : 'border-slate-200' }} hover:border-[#0D9488] rounded-2xl p-4 transition block">
            <div class="flex items-center justify-between">
                <span class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Facility &amp; House Funds</span>
                @if($overdueAdvances->isNotEmpty())
                    <span class="px-2 py-0.5 rounded bg-[#DC2626] text-white font-mono text-[10px] font-bold">{{ $overdueAdvances->count() }} &gt;72H</span>
                @endif
            </div>
            <div class="mt-1.5 font-mono text-xl font-extrabold text-[#0F172A]">
                {{ $currency }} {{ number_format($activeCashHeld, 0) }}
            </div>
            <div class="mt-1 text-[11px] text-slate-500">
                Active Advances &middot; Open Repairs: <strong class="font-mono {{ $openTicketsCount > 0 ? 'text-[#D97706]' : 'text-emerald-700' }}">{{ $openTicketsCount }}</strong>
            </div>
        </a>
    </div>

    {{-- 6-Step Daily Routine Execution Strip --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2.5 text-xs">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Today's 6-Step Residential Routine</h2>
            <span class="text-[11px] text-slate-400">Click any step to execute</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
            @foreach($checklist as $item)
                @php
                    $tone = match($item['status']) {
                        'done' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                        'alert' => 'bg-red-50 border-red-300 text-red-900',
                        'partial' => 'bg-amber-50 border-amber-200 text-amber-900',
                        default => 'bg-slate-50 border-slate-200 text-slate-700',
                    };
                    $dot = match($item['status']) {
                        'done' => 'bg-emerald-600',
                        'alert' => 'bg-[#DC2626]',
                        'partial' => 'bg-[#D97706]',
                        default => 'bg-slate-400',
                    };
                @endphp
                <a href="{{ $item['url'] }}" class="p-3 rounded-xl border {{ $tone }} hover:shadow-xs transition flex flex-col justify-between gap-1.5">
                    <div class="flex items-center gap-1.5 font-bold text-[11.5px]">
                        <span class="w-2 h-2 rounded-full {{ $dot }} shrink-0"></span>
                        <span class="truncate">{{ $item['step'] }}</span>
                    </div>
                    <div class="font-mono text-[10.5px] opacity-80">{{ $item['meta'] }}</div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Main 2-Column Operational Board --}}
    <div class="grid lg:grid-cols-12 gap-4 items-start text-xs">
        {{-- Left: Needs Attention Right Now Queue --}}
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#0F172A]">Needs Attention Right Now</h2>
                <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] font-bold {{ $urgentTotal > 0 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $urgentTotal }} items
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                {{-- 1. Absent / Missing Residents Today --}}
                @foreach($missingToday as $m)
                    <div class="px-5 py-3 bg-red-50/50 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold uppercase">MISSING RESIDENT</span>
                            <span class="ml-1.5 font-bold text-[#0F172A]">{{ $m->client?->displayName() }}</span>
                            <span class="font-mono text-[11px] text-slate-500">({{ $m->centre?->code }} &middot; {{ strtoupper($m->shift) }} Roll Call)</span>
                        </div>
                        <a href="{{ route('operations.roll-call', ['centre_id' => $m->centre_id, 'shift' => $m->shift]) }}" class="px-3 py-1 rounded-lg bg-[#DC2626] text-white font-bold">Inspect &rarr;</a>
                    </div>
                @endforeach

                {{-- 2. Overdue Home Passes (Day & Overnight!) --}}
                @foreach($overdueHomePasses as $op)
                    <div class="px-5 py-3 bg-red-50/40 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold uppercase">OVERDUE PASS</span>
                            <span class="ml-1.5 font-bold text-[#0F172A]">{{ $op->client?->displayName() }}</span>
                            <span class="font-mono text-[11px] text-[#DC2626] font-semibold">Due {{ $op->expected_return_at?->diffForHumans() }}</span>
                            <div class="text-[11px] text-slate-500 mt-0.5">Escort: {{ $op->visitor_or_escort_name }} ({{ $op->phone ?: 'No phone' }})</div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('operations.visitors.escalate', $op) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white font-bold cursor-pointer">Alert HQ</button>
                            </form>
                            <a href="{{ route('operations.visitors', ['type' => 'overdue']) }}" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold">Manage</a>
                        </div>
                    </div>
                @endforeach

                {{-- 3. Unreviewed Incidents --}}
                @foreach($openIncidents->take(5) as $inc)
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-slate-50/60">
                        <div class="min-w-0">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $inc->severity === 'critical' ? 'bg-[#DC2626] text-white' : 'bg-amber-100 text-amber-900' }}">
                                {{ strtoupper($inc->severity) }} INCIDENT
                            </span>
                            <span class="ml-1.5 font-bold text-[#0F172A]">{{ $inc->title }}</span>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $inc->client?->displayName() }} &middot; {{ $inc->centre?->code }} &middot; {{ $inc->occurred_at?->diffForHumans() }}</div>
                        </div>
                        <a href="{{ route('operations.incidents', ['review' => 'open']) }}" class="px-3 py-1 rounded-lg border border-slate-300 bg-white hover:border-[#0F172A] text-[#0F172A] font-semibold shrink-0">Review &rarr;</a>
                    </div>
                @endforeach

                {{-- 4. Unacknowledged Shift Handovers --}}
                @foreach($unacknowledgedHandovers->take(3) as $uh)
                    <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-slate-50/60">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-800 text-[10px] font-bold uppercase">{{ strtoupper($uh->shift_type ?? 'DAY') }} HANDOVER</span>
                            <span class="ml-1.5 font-bold text-[#0F172A]">{{ $uh->centre?->name }} ({{ $uh->log_date?->format('d M Y') }})</span>
                            <div class="text-[11px] text-slate-500 mt-0.5">Submitted by {{ $uh->submitter?->name ?? 'Supervisor' }} — awaiting incoming shift sign-off</div>
                        </div>
                        <a href="{{ route('operations.handover', ['centre_id' => $uh->centre_id, 'log_date' => $uh->log_date?->toDateString(), 'shift_type' => $uh->shift_type ?? 'day']) }}" class="px-3 py-1 rounded-lg bg-[#0F172A] text-white font-semibold">Accept &rarr;</a>
                    </div>
                @endforeach

                {{-- 5. Overdue House Fund Marejesho (>72h) --}}
                @foreach($overdueAdvances->take(3) as $oa)
                    <div class="px-5 py-3 bg-amber-50/50 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-[#D97706] text-white text-[10px] font-bold uppercase">MAREJESHO OVERDUE</span>
                            <span class="ml-1.5 font-mono font-bold text-[#0F172A]">{{ $oa->requisition?->req_no }}</span>
                            <span class="text-slate-600">&middot; {{ $oa->custodian?->name }} ({{ $currency }} {{ number_format((float) $oa->disbursed_amount, 0) }})</span>
                        </div>
                        <a href="{{ route('requisitions.index') }}" class="px-3 py-1 rounded-lg bg-[#D97706] text-white font-bold">Retire &rarr;</a>
                    </div>
                @endforeach

                @if($urgentTotal === 0 && $unacknowledgedHandovers->isEmpty())
                    <div class="px-5 py-10 text-center">
                        <div class="text-sm font-bold text-emerald-700">All Operations Clear &#10003;</div>
                        <p class="text-xs text-slate-500 mt-1">No overdue home passes, missing residents, critical incidents, or overdue Marejesho.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Right: Bed Occupancy, Recent Dorm Sweeps & Quick Links --}}
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#0F172A]">Accommodation Occupancy</h2>
                    <span class="font-mono text-xs font-bold text-[#0D9488]">{{ $occupiedBeds }} / {{ $totalBeds }} Beds ({{ $occupancyPct }}%)</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full {{ $occupancyPct >= 95 ? 'bg-[#DC2626]' : ($occupancyPct >= 80 ? 'bg-[#D97706]' : 'bg-[#0D9488]') }}" style="width: {{ min(100, $occupancyPct) }}%"></div>
                </div>
                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span>Available Beds: <strong class="font-mono text-slate-800">{{ max(0, $totalBeds - $occupiedBeds) }}</strong></span>
                    @if(auth()->user()->hasPermission('admissions.manage'))
                        <a href="{{ route('admissions.create') }}" class="font-semibold text-[#0D9488] hover:underline">Manage Rooms &amp; Beds &rarr;</a>
                    @endif
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-[#0F172A]">Recent Dormitory Sweeps</h2>
                    <a href="{{ route('operations.incidents', ['tab' => 'sweeps']) }}" class="text-[11px] font-bold text-[#0D9488] hover:underline">+ Log Sweep</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentSweeps as $swp)
                        <div class="px-4 py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-[#0F172A]">{{ $swp->room_label }} <span class="font-mono text-[10.5px] text-slate-400">({{ $swp->centre?->code }})</span></div>
                                <div class="text-[10.5px] text-slate-500">{{ $swp->inspection_date?->format('d M Y') }} &middot; {{ $swp->inspector?->name }}</div>
                            </div>
                            <div class="flex items-center gap-1">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $swp->contraband_status === 'found' ? 'bg-[#DC2626] text-white' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $swp->contraband_status === 'found' ? 'CONTRABAND' : 'CLEAR' }}
                                </span>
                                @if($swp->safety_status === 'repair_needed')
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">REPAIR</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-4 py-6 text-center text-slate-400">No dormitory sweeps logged yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2">
                <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Connected Facility &amp; House Funds</div>
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('maintenance.index') }}" class="p-3 rounded-xl border border-slate-200 hover:border-[#0D9488] transition">
                        <div class="font-bold text-[#0F172A]">Maintenance</div>
                        <div class="text-[11px] text-slate-500">{{ $openTicketsCount }} open ticket(s)</div>
                    </a>
                    <a href="{{ route('requisitions.index') }}" class="p-3 rounded-xl border border-slate-200 hover:border-[#0D9488] transition">
                        <div class="font-bold text-[#0F172A]">House Funds</div>
                        <div class="text-[11px] text-slate-500">Requisitions &amp; Marejesho</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
