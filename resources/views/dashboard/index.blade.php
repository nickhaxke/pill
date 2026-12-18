@extends('layouts.app')

@section('title', __('shms.nav_dashboard') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $role = $user->roleEnum();
    $riskQueue = $highRiskAssessments ?? collect();
    $itpQueue = $missingItpAdmissions ?? collect();
@endphp

<div class="space-y-5">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">
                {{ $user->isGlobalRole() ? __('shms.hq_command') : __('shms.today_tasks') }}
            </h1>
            <span class="text-xs font-mono text-slate-500">{{ today()->format('d M Y') }}</span>
        </div>

        <div class="flex flex-wrap gap-2">
            @if($role->canManageAdmissions())
                <a href="{{ route('reception.index') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-50">
                    {{ __('shms.nav_reception') }}
                </a>
                <a href="{{ route('admissions.create') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ __('shms.direct_admission') }}
                </a>
            @endif
            @if($role->canManageBilling())
                <a href="{{ route('billing.index') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold">
                    {{ __('shms.nav_billing') }}
                </a>
            @endif
            @if($role->canAccessPsychologistWorkspace() && !$role->canManageAdmissions())
                <a href="{{ route('clinical.psychologist') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ ($role === \App\Enums\UserRole::Counsellor || $role === \App\Enums\UserRole::ProgramManager) ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}
                </a>
            @endif
            @if($role === \App\Enums\UserRole::Doctor)
                <a href="{{ route('clinical.doctor') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ __('shms.nav_doctor') }}
                </a>
            @elseif($role === \App\Enums\UserRole::Nurse)
                <a href="{{ route('clinical.nurse') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                    {{ __('shms.nav_nurse') }}
                </a>
            @elseif($role === \App\Enums\UserRole::Cook)
                <a href="{{ route('kitchen.meals') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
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
            <div class="mt-0.5 text-[11px] font-semibold {{ $occupancyPercent >= 90 ? 'text-amber-700' : 'text-teal-700' }}">{{ $occupancyPercent }}% {{ __('shms.bed_occupancy') }}</div>
        </div>

        @if($role->canManageBilling())
            <div class="bg-white border border-slate-200 rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.today_collections') }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold {{ $todayCollections > 0 ? 'text-emerald-600' : 'text-slate-600' }}">TZS {{ number_format($todayCollections) }}</div>
                <div class="mt-0.5 flex items-center justify-between text-[11px] text-slate-500">
                    <span>{{ __('shms.open_opd_queue') }}: {{ $opdTodayCount }}</span>
                    @if($role->canApproveBillingAdjustments() && ($pendingShiftVerificationsCount ?? 0) > 0)
                        <a href="{{ route('billing.tariffs') }}" class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0D9488]">
                            {{ $pendingShiftVerificationsCount }} {{ __('shms.shifts') }}
                        </a>
                    @endif
                </div>
            </div>
            <div class="bg-white border {{ $arrearsBalance > 0 ? 'border-amber-300' : 'border-slate-200' }} rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.arrears') }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold {{ $arrearsBalance > 0 ? 'text-amber-600' : 'text-emerald-600' }}">TZS {{ number_format($arrearsBalance) }}</div>
                <a href="{{ route('billing.index') }}" class="mt-0.5 inline-block text-[11px] text-[#0D9488] font-semibold hover:underline">{{ __('shms.nav_billing') }} &rarr;</a>
            </div>
        @else
            <div class="bg-white border border-slate-200 rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.open_opd_queue') }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold text-[#0D9488]">{{ $opdTodayCount }}</div>
                <div class="mt-0.5 text-[11px] text-slate-500">{{ __('shms.available_beds') }}: {{ $availableBedsCount }}</div>
            </div>
            <div class="bg-white border {{ $lowStockCount > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200' }} rounded-xl p-3.5">
                <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.low_stock') }}</div>
                <div class="mt-1.5 font-mono text-xl font-bold {{ $lowStockCount > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $lowStockCount }}</div>
                @if($role->canAccessInventory())
                    <a href="{{ route('inventory.index') }}" class="mt-0.5 inline-block text-[11px] text-[#0D9488] font-semibold hover:underline">{{ __('shms.nav_inventory') }} &rarr;</a>
                @endif
            </div>
        @endif

        <div class="bg-white border {{ $overdueAdvances->count() > 0 ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} rounded-xl p-3.5">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.overdue_advances') }}</div>
            <div class="mt-1.5 font-mono text-xl font-bold {{ $overdueAdvances->count() > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $overdueAdvances->count() }}</div>
            <a href="{{ route('requisitions.index') }}" class="mt-0.5 inline-block text-[11px] text-slate-700 font-semibold hover:underline">{{ __('shms.nav_requisitions') }} &rarr;</a>
        </div>
    </div>

    {{-- Approvals Inbox for approvers --}}
    @if(($pendingApprovalsCount ?? 0) > 0 && ($role->canApproveRequisition() || $role->canApproveBillingAdjustments()))
        <div class="bg-amber-50 border border-amber-300 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-amber-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                <div>
                    <div class="text-xs font-bold text-amber-900">{{ __('shms.approvals_inbox') }} — {{ $pendingApprovalsCount }} {{ __('shms.pending_approvals') }}</div>
                    <p class="text-[11px] text-amber-800 mt-0.5">{{ __('shms.approvals_inbox_hint') }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('requisitions.index') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0B1F3A] text-white text-xs font-semibold hover:bg-slate-800">{{ __('shms.nav_requisitions') }}</a>
                <a href="{{ route('billing.index') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-amber-400 bg-white text-amber-900 text-xs font-semibold hover:bg-amber-100">{{ __('shms.nav_billing') }}</a>
            </div>
        </div>
    @endif

    {{-- Role Quick Actions (1-Click Launchpad for Single-Centre / Clinical Roles) --}}
    @if($focusRow)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $focusRow['centre']->name }}</h2>
                <span class="text-xs font-mono text-slate-500">{{ today()->format('d M Y') }}</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-7 gap-2.5">
                @if($role->canManageAdmissions())
                    <a href="{{ route('reception.index', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 min-h-[44px] rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_reception') }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-[#0D9488] text-white">{{ $opdTodayCount }}</span>
                    </a>
                @endif

                @if($role->canWriteDailyOps())
                    <a href="{{ route('operations.roll-call', ['centre_id' => $focusRow['centre']->id, 'shift' => 'morning']) }}"
                       class="p-3 min-h-[44px] rounded-lg border {{ $focusRow['am_done'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }} transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.am_roll') }}</span>
                        <span class="font-mono text-[11px] font-bold {{ $focusRow['am_done'] ? 'text-emerald-700' : 'text-amber-700' }}">{{ $focusRow['am_count'] }}/{{ $focusRow['active_count'] }}</span>
                    </a>
                    <a href="{{ route('operations.sessions', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 min-h-[44px] rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_sessions') }}</span>
                        <span class="font-mono text-[11px] font-bold text-slate-700">{{ $focusRow['sessions_count'] }}</span>
                    </a>
                @endif

                @if($role->canAccessDoctorWorkspace())
                    <a href="{{ route('clinical.doctor', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 min-h-[44px] rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_doctor') }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-blue-600 text-white">{{ $doctorPushedCount }}</span>
                    </a>
                @endif

                @if($role->canAccessNurseWorkspace())
                    <a href="{{ route('clinical.nurse', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 min-h-[44px] rounded-lg border {{ $focusRow['mar_done'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }} transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_nurse') }}</span>
                        <span class="font-mono text-[11px] font-bold text-slate-700">{{ $focusRow['mar_count'] }}</span>
                    </a>
                @endif

                @if($role->canAccessPsychologistWorkspace())
                    <a href="{{ route('clinical.psychologist', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 min-h-[44px] rounded-lg border border-slate-200 hover:border-[#0D9488] bg-slate-50/60 transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ $role === \App\Enums\UserRole::Counsellor ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}</span>
                        <span class="text-[11px] text-[#0D9488] font-bold" aria-hidden="true">&rarr;</span>
                    </a>
                @endif

                @if($role->canManageKitchen())
                    <a href="{{ route('kitchen.meals', ['centre_id' => $focusRow['centre']->id]) }}"
                       class="p-3 min-h-[44px] rounded-lg border {{ $focusRow['meals_count'] > 0 ? 'border-emerald-200 bg-emerald-50/40' : 'border-amber-200 bg-amber-50/40' }} transition flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-800">{{ __('shms.nav_meals') }}</span>
                        <span class="font-mono text-[11px] font-bold text-slate-700">{{ $focusRow['meals_count'] }}/3</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Clinical & Program Actionable Worklist (PIMIFO High-Risk & Missing ITPs) --}}
    @if(($role->isClinical() || $role === \App\Enums\UserRole::ProgramManager || $role === \App\Enums\UserRole::TopDirector) && ($riskQueue->isNotEmpty() || $itpQueue->isNotEmpty()))
        <div class="grid lg:grid-cols-2 gap-4">
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="flex items-center gap-2 mb-2.5">
                    <span class="w-7 h-7 rounded-lg bg-red-50 text-red-700 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    </span>
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-red-700">{{ __('shms.clinical_risk_queue') }}</h2>
                        <p class="text-[11px] text-slate-500">{{ __('shms.clinical_risk_queue_sub') }}</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($riskQueue as $hra)
                        <a href="{{ route('clients.show', ['client' => $hra->client_id, 'tab' => 'assessment']) }}" class="py-2 flex items-center justify-between gap-2 hover:bg-slate-50 px-2 rounded-lg">
                            <span class="font-semibold text-slate-900">{{ $hra->client?->displayName() }}</span>
                            <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 font-bold text-[10.5px]">
                                {{ $hra->isHighSuicideRisk() ? __('shms.suicide_risk_high_short') : __('shms.withdrawal_risk_label') . ' ' . strtoupper((string) $hra->withdrawal_risk_level) }}
                            </span>
                        </a>
                    @empty
                        <p class="text-slate-500 py-2">{{ __('shms.risk_queue_none') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="flex items-center gap-2 mb-2.5">
                    <span class="w-7 h-7 rounded-lg bg-teal-50 text-[#0F766E] flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('shms.residents_awaiting_itp') }}</h2>
                        <p class="text-[11px] text-slate-500">{{ __('shms.residents_awaiting_itp_sub') }}</p>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($itpQueue as $mia)
                        <a href="{{ route('clients.show', ['client' => $mia->client_id, 'tab' => 'itp']) }}" class="py-2 flex items-center justify-between gap-2 hover:bg-slate-50 px-2 rounded-lg">
                            <span class="font-semibold text-slate-900">{{ $mia->client->displayName() }} <span class="text-slate-500 font-mono text-[11px]">({{ $mia->centre->code }})</span></span>
                            <span class="text-[#0D9488] font-semibold">{{ __('shms.create_itp') }} &rarr;</span>
                        </a>
                    @empty
                        <div class="py-4 text-center">
                            <svg class="w-6 h-6 mx-auto text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <p class="text-slate-600 mt-1">{{ __('shms.all_residents_have_itp') }}</p>
                        </div>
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
                <span class="text-xs font-mono text-slate-500">{{ today()->format('d M Y') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.compliance_matrix') }}</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ __('shms.centre') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-center">{{ __('shms.active_residents') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-center">{{ __('shms.am_roll') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-center">{{ __('shms.pm_roll') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-center">{{ __('shms.sessions_logged') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-center">{{ __('shms.meals_logged') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-center">{{ __('shms.mar_rounds') }}</th>
                            <th scope="col" class="px-3 py-2.5 text-center">{{ __('shms.handover') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($complianceRows as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-semibold text-slate-900">
                                    {{ $row['centre']->name }}
                                    <span class="ml-1 font-mono text-[10.5px] text-slate-500">{{ $row['centre']->code }}</span>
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
                            <form method="POST" action="{{ route('notifications.read', $notif) }}"
                                  data-confirm="{{ __('shms.dismiss_alert_message') }}"
                                  data-confirm-title="{{ __('shms.dismiss_alert_title') }}"
                                  data-confirm-label="{{ __('shms.dismiss') }}"
                                  data-confirm-variant="primary">
                                @csrf
                                <button type="submit" class="w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.dismiss_alert_label') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
                                </button>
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
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $inc->centre->name }} &bull; {{ $inc->occurred_at->diffForHumans() }}</div>
                            </a>
                        @empty
                            @if($notifications->isEmpty())
                                <p class="text-xs text-slate-500">{{ __('shms.no_notifications') }}</p>
                            @endif
                        @endforelse
                    @elseif($notifications->isEmpty())
                        <p class="text-xs text-slate-500">{{ __('shms.no_notifications') }}</p>
                    @endif
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('shms.active_residents') }}</h2>
                    <div class="flex items-center gap-2">
                        <label for="dashboardResidentSearch" class="sr-only">{{ __('shms.search') }}</label>
                        <input id="dashboardResidentSearch" type="search" placeholder="{{ __('shms.filter_residents') }}"
                               class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs w-36 sm:w-44 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                        <a href="{{ route('clients.index') }}" class="text-xs font-semibold text-[#0D9488] hover:underline whitespace-nowrap">{{ __('shms.view_all') }} &rarr;</a>
                    </div>
                </div>
                <div class="divide-y divide-slate-100" id="dashboardResidentsList">
                    @forelse($activeResidents as $adm)
                        @php
                            $assess = $adm->client?->latestAssessment;
                            $highSuicide = $assess && $assess->isHighSuicideRisk();
                            $highWithdrawal = $assess && $assess->isHighWithdrawalRisk();
                        @endphp
                        <a href="{{ route('clients.show', $adm->client_id) }}" data-resident-search="{{ strtolower($adm->client->displayName() . ' ' . $adm->client->client_code) }}"
                           class="py-2 flex items-center justify-between gap-3 hover:bg-slate-50 px-2 rounded-lg transition">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-slate-900 truncate flex items-center gap-1.5">
                                    {{ $adm->client->displayName() }}
                                    @if($highSuicide)
                                        <span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[9.5px] font-bold uppercase">{{ __('shms.suicide_risk_high_short') }}</span>
                                    @endif
                                    @if($highWithdrawal)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[9.5px] font-bold uppercase">{{ __('shms.withdrawal_risk_label') }}</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 font-mono truncate">{{ $adm->client->client_code }} &bull; {{ $adm->centre->code }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-mono font-semibold text-[#0D9488]">{{ __('shms.stay_day') }} {{ $adm->stayDayCount() }}</div>
                                <div class="text-[11px] text-slate-500">{{ $adm->bed?->displayLabel() ?? '—' }}</div>
                            </div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500 py-2">{{ __('shms.no_data') }}</p>
                    @endforelse
                </div>
                <p id="dashboardResidentsEmpty" class="hidden text-xs text-slate-500 py-2">{{ __('shms.no_clients_match') }}</p>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const search = document.getElementById('dashboardResidentSearch');
    const list = document.getElementById('dashboardResidentsList');
    const empty = document.getElementById('dashboardResidentsEmpty');
    if (!search || !list) return;
    search.addEventListener('input', function () {
        const q = search.value.trim().toLowerCase();
        let visible = 0;
        list.querySelectorAll('[data-resident-search]').forEach(function (row) {
            const match = !q || (row.dataset.residentSearch || '').includes(q);
            row.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        if (empty) empty.classList.toggle('hidden', visible > 0);
    });
})();
</script>
@endpush
