@extends('layouts.app')

@section('title', __('shms.nav_dashboard') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $role = $user->roleEnum();
@endphp

<div class="space-y-5">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">
                {{ $user->isGlobalRole() ? __('shms.hq_command') : __('shms.today_tasks') }}
            </h1>
            <span class="text-xs font-mono text-slate-400">{{ today()->format('d M Y') }}</span>
        </div>

        <div class="flex flex-wrap gap-2">
            @if($role->canManageAdmissions())
                <a href="{{ route('reception.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-50">
                    {{ __('shms.nav_reception') }}
                </a>
                <a href="{{ route('admissions.create') }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ __('shms.direct_admission') }}
                </a>
            @endif
            @if($role->canManageBilling())
                <a href="{{ route('billing.index') }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold">
                    {{ __('shms.nav_billing') }}
                </a>
            @endif
            @if($role->canAccessPsychologistWorkspace() && !$role->canManageAdmissions())
                <a href="{{ route('clinical.psychologist') }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ ($role === \App\Enums\UserRole::Counsellor || $role === \App\Enums\UserRole::ProgramManager) ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}
                </a>
            @endif
            @if($role === \App\Enums\UserRole::Doctor)
                <a href="{{ route('clinical.doctor') }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ __('shms.nav_doctor') }}
                </a>
            @elseif($role === \App\Enums\UserRole::Nurse)
                <a href="{{ route('clinical.nurse') }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ __('shms.nav_nurse') }}
                </a>
            @elseif($role === \App\Enums\UserRole::Cook)
                <a href="{{ route('kitchen.meals') }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ __('shms.nav_meals') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Clean Compact KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.active_residents') }}</div>
            <div class="mt-1.5 font-mono text-xl font-bold text-slate-900">{{ $activeResidentsCount }} <span class="text-xs font-normal text-slate-400">/ {{ $totalBedsCount }}</span></div>
            <div class="mt-0.5 text-[11px] text-teal-700 font-semibold">{{ $occupancyPercent }}% {{ __('shms.bed_occupancy') }}</div>
        </div>

        @if($role->canManageBilling())
            <div class="bg-white border border-slate-200 rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Makusanyo Leo' : 'Today Collections' }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold text-emerald-600">TZS {{ number_format($todayCollections) }}</div>
                <div class="mt-0.5 flex items-center justify-between text-[11px] text-slate-500">
                    <span>{{ __('shms.open_opd_queue') }}: {{ $opdTodayCount }}</span>
                    @if($role->canApproveBillingAdjustments() && ($pendingShiftVerificationsCount ?? 0) > 0)
                        <a href="{{ route('billing.tariffs') }}" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold hover:underline">
                            {{ $pendingShiftVerificationsCount }} {{ $sw ? 'Zamu' : 'Shifts' }}
                        </a>
                    @endif
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Madeni' : 'Arrears' }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold text-amber-600">TZS {{ number_format($arrearsBalance) }}</div>
                <a href="{{ route('billing.index') }}" class="mt-0.5 inline-block text-[11px] text-[#0D9488] font-semibold hover:underline">{{ __('shms.nav_billing') }} &rarr;</a>
            </div>
        @else
            <div class="bg-white border border-slate-200 rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.open_opd_queue') }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold text-[#0D9488]">{{ $opdTodayCount }}</div>
                <div class="mt-0.5 text-[11px] text-slate-500">{{ __('shms.available_beds') }}: {{ $availableBedsCount }}</div>
            </div>
            <div class="bg-white border {{ $lowStockCount > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200' }} rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Stoo Pungufu' : 'Low Stock' }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold {{ $lowStockCount > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $lowStockCount }}</div>
                @if($role->canAccessInventory())
                    <a href="{{ route('inventory.index') }}" class="mt-0.5 inline-block text-[11px] text-[#0D9488] font-semibold hover:underline">{{ __('shms.nav_inventory') }} &rarr;</a>
                @endif
            </div>
        @endif

        <div class="bg-white border {{ $overdueAdvances->count() > 0 ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} rounded-xl p-3.5">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Marejesho (>72h)' : 'Overdue Advances' }}</div>
            <div class="mt-1.5 font-mono text-xl font-bold {{ $overdueAdvances->count() > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $overdueAdvances->count() }}</div>
            <a href="{{ route('requisitions.index') }}" class="mt-0.5 inline-block text-[11px] text-slate-700 font-semibold hover:underline">{{ __('shms.nav_requisitions') }} &rarr;</a>
        </div>
    </div>

    {{-- Role Quick Actions (1-Click Launchpad for Single-Centre / Clinical Roles) --}}
    @if($focusRow)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $focusRow['centre']->name }}</h2>
                <span class="text-xs font-mono text-slate-400">{{ today()->toDateString() }}</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-7 gap-2.5">
                @if($role->canManageAdmissions())
                    <a href="{{ route('reception.index', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_reception') }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-[#0D9488] text-white">{{ $opdTodayCount }}</span>
                    </a>
                @endif

                @if($role->canWriteDailyOps())
                    <a href="{{ route('operations.roll-call', ['centre_id' => $focusRow['centre']->id, 'shift' => 'morning']) }}"
                       class="p-3 rounded-lg border {{ $focusRow['am_done'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }} transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.am_roll') }}</span>
                        <span class="font-mono text-[11px] font-bold {{ $focusRow['am_done'] ? 'text-emerald-700' : 'text-amber-700' }}">{{ $focusRow['am_count'] }}/{{ $focusRow['active_count'] }}</span>
                    </a>
                    <a href="{{ route('operations.sessions', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_sessions') }}</span>
                        <span class="font-mono text-[11px] font-bold text-slate-700">{{ $focusRow['sessions_count'] }}</span>
                    </a>
                @endif

                @if($role->canAccessDoctorWorkspace())
                    <a href="{{ route('clinical.doctor', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_doctor') }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-blue-600 text-white">{{ $doctorPushedCount }}</span>
                    </a>
                @endif

                @if($role->canAccessNurseWorkspace())
                    <a href="{{ route('clinical.nurse', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 rounded-lg border {{ $focusRow['mar_done'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }} transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_nurse') }}</span>
                        <span class="font-mono text-[11px] font-bold text-slate-700">{{ $focusRow['mar_count'] }}</span>
                    </a>
                @endif

                @if($role->canAccessPsychologistWorkspace())
                    <a href="{{ route('clinical.psychologist', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ $role === \App\Enums\UserRole::Counsellor ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}</span>
                        <span class="text-[11px] text-[#0D9488] font-bold">&rarr;</span>
                    </a>
                @endif

                @if($role->canManageKitchen())
                    <a href="{{ route('kitchen.meals', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 rounded-lg border {{ $focusRow['meals_count'] > 0 ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }} transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_meals') }}</span>
                        <span class="font-mono text-[11px] font-bold text-slate-700">{{ $focusRow['meals_count'] }}/3</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Clinical & Program Actionable Worklist (PIMIFO High-Risk & Missing ITPs) --}}
    @if(($role->isClinical() || $role === \App\Enums\UserRole::ProgramManager || $role === \App\Enums\UserRole::TopDirector) && (($highRiskAssessments ?? collect())->isNotEmpty() || ($missingItpAdmissions ?? collect())->isNotEmpty()))
        <div class="grid lg:grid-cols-2 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-xs font-bold uppercase tracking-wider text-red-700 mb-2.5">&#9888; Clinical Risk Queue (Suicide / Withdrawal)</div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($highRiskAssessments as $hra)
                        <a href="{{ route('clients.show', ['client' => $hra->client_id, 'tab' => 'assessment']) }}" class="py-2 flex items-center justify-between gap-2 hover:bg-slate-50 px-2 rounded-lg">
                            <span class="font-semibold text-slate-900">{{ $hra->client?->displayName() }}</span>
                            <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 font-bold text-[10.5px]">
                                {{ $hra->isHighSuicideRisk() ? 'SUICIDE RISK' : 'WITHDRAWAL '.strtoupper($hra->withdrawal_risk_level) }}
                            </span>
                        </a>
                    @empty
                        <p class="text-slate-400">No high-risk clinical alerts.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2.5">Residents Awaiting Treatment Plan (ITP)</div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($missingItpAdmissions as $mia)
                        <a href="{{ route('clients.show', ['client' => $mia->client_id, 'tab' => 'itp']) }}" class="py-2 flex items-center justify-between gap-2 hover:bg-slate-50 px-2 rounded-lg">
                            <span class="font-semibold text-slate-900">{{ $mia->client->displayName() }} <span class="text-slate-400 font-mono text-[11px]">({{ $mia->centre->code }})</span></span>
                            <span class="text-[#0D9488] font-semibold">+ Create ITP &rarr;</span>
                        </a>
                    @empty
                        <p class="text-slate-400">All active residents have an ITP.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Centre Compliance Table (Hidden for Finance-Only Accountant & Cook) --}}
    @if(!$role->isFinanceOnly() && $role !== \App\Enums\UserRole::Cook)
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ __('shms.compliance_matrix') }}</h2>
                <span class="text-xs font-mono text-slate-400">{{ today()->format('Y-m-d') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">{{ __('shms.centre') }}</th>
                            <th class="px-3 py-2.5 text-center">{{ __('shms.active_residents') }}</th>
                            <th class="px-3 py-2.5 text-center">{{ __('shms.am_roll') }}</th>
                            <th class="px-3 py-2.5 text-center">{{ __('shms.pm_roll') }}</th>
                            <th class="px-3 py-2.5 text-center">{{ __('shms.sessions_logged') }}</th>
                            <th class="px-3 py-2.5 text-center">{{ __('shms.meals_logged') }}</th>
                            <th class="px-3 py-2.5 text-center">{{ __('shms.mar_rounds') }}</th>
                            <th class="px-3 py-2.5 text-center">{{ __('shms.handover') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($complianceRows as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-semibold text-slate-900">
                                    {{ $row['centre']->name }}
                                    <span class="ml-1 font-mono text-[10.5px] text-slate-400">{{ $row['centre']->code }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-center font-mono font-bold text-slate-700">{{ $row['active_count'] }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold {{ $row['am_done'] ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $row['am_done'] ? __('shms.completed') : __('shms.pending') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold {{ $row['pm_done'] ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $row['pm_done'] ? __('shms.completed') : __('shms.pending') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-center font-mono font-semibold text-slate-700">{{ $row['sessions_count'] }}</td>
                                <td class="px-3 py-2.5 text-center font-mono font-semibold text-slate-700">{{ $row['meals_count'] }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold {{ $row['mar_done'] ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $row['mar_done'] ? __('shms.completed') : __('shms.pending') }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold {{ $row['handover_done'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $row['handover_done'] ? __('shms.completed') : __('shms.pending') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Bottom Panels --}}
    @if($role !== \App\Enums\UserRole::Cook)
        <div class="grid lg:grid-cols-2 gap-4" id="alerts-feed">
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <h2 class="text-sm font-bold text-slate-900 mb-2.5">{{ __('shms.critical_alerts') }}</h2>
                <div class="space-y-2">
                    @foreach($notifications as $notif)
                        <div class="p-2.5 rounded-lg border {{ $notif->severity === 'critical' ? 'border-red-200 bg-red-50/60' : 'border-amber-200 bg-amber-50/50' }} flex items-start justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold {{ $notif->severity === 'critical' ? 'text-red-700' : 'text-amber-800' }}">{{ $notif->title }}</div>
                                <p class="text-xs text-slate-600 mt-0.5">{{ $notif->message }}</p>
                            </div>
                            <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                @csrf
                                <button type="submit" class="text-[11px] font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">&times;</button>
                            </form>
                        </div>
                    @endforeach

                    @if($role->canViewClinicalRecords())
                        @forelse($criticalIncidents as $inc)
                            <a href="{{ route('clients.show', $inc->client_id) }}" class="block p-2.5 rounded-lg border border-slate-200 hover:border-[#0D9488] transition">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-slate-900 truncate">{{ $inc->client->displayName() }} — {{ $inc->title }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $inc->severity === 'critical' ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ strtoupper($inc->severity) }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $inc->centre->name }} • {{ $inc->occurred_at->diffForHumans() }}</div>
                            </a>
                        @empty
                            @if($notifications->isEmpty())
                                <p class="text-xs text-slate-400">{{ __('shms.no_data') }}</p>
                            @endif
                        @endforelse
                    @elseif($notifications->isEmpty())
                        <p class="text-xs text-slate-400">{{ __('shms.no_data') }}</p>
                    @endif
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="flex items-center justify-between mb-2.5">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.active_residents') }}</h2>
                    <a href="{{ route('clients.index') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">{{ $sw ? 'Wote' : 'All' }} &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($activeResidents as $adm)
                        <a href="{{ route('clients.show', $adm->client_id) }}" class="py-2 flex items-center justify-between gap-3 hover:bg-slate-50 px-2 rounded-lg transition">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-slate-900 truncate">{{ $adm->client->displayName() }}</div>
                                <div class="text-[11px] text-slate-500 font-mono truncate">{{ $adm->client->client_code }} • {{ $adm->centre->code }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-mono font-semibold text-[#0D9488]">{{ __('shms.stay_day') }} {{ $adm->stayDayCount() }}</div>
                                <div class="text-[11px] text-slate-400">{{ $adm->bed?->displayLabel() ?? '—' }}</div>
                            </div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-400">{{ __('shms.no_data') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
