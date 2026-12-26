@extends('layouts.app')

@section('title', __('shms.nav_clients') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $locale = app()->getLocale();
    $canClinical = $canViewClinicalChart ?? false;
    $canBill = $canViewBillingTab ?? false;
    $canManageAdm = $canManageAdmissions ?? false;
    $perPage = $perPage ?? $clients->perPage();

    $stageTabs = [
        'all' => __('shms.all'),
        'active' => __('shms.cli_active'),
        'probation' => __('shms.cli_probation_90d'),
        'post_90' => __('shms.cli_post_90d'),
        'prospect' => __('shms.cli_intake_opd'),
        'aftercare' => 'Aftercare',
        'discharged' => __('shms.cli_discharged'),
    ];
    $statusLabels = [
        'active' => __('shms.status_active'),
        'admitted' => __('shms.status_admitted'),
        'prospect' => __('shms.status_prospect'),
        'opd_intake' => __('shms.status_opd_intake'),
        'aftercare' => __('shms.status_aftercare'),
        'discharged' => __('shms.status_discharged'),
    ];
    $statusLabel = fn ($status) => $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));

    $sortAsc = $dir === 'asc';
    $sortUrl = fn ($column) => route('clients.index', array_merge(request()->except('page', 'sort', 'dir'), [
        'status' => $statusFilter,
        'centre_id' => $centreFilter,
        'substance' => $substanceFilter,
        'q' => $search,
        'per_page' => $perPage,
        'sort' => $column,
        'dir' => ($sort === $column && $sortAsc) ? 'desc' : 'asc',
    ]));
    $isSorted = fn ($column) => $sort === $column;
    $phaseLabel = fn ($days) => $days <= 90 ? __('shms.detox') : __('shms.rehab');
    $filterQuery = ['status' => $statusFilter, 'sort' => $sort, 'dir' => $dir, 'per_page' => $perPage];
    $hasFilters = $search !== '' || $centreFilter || $substanceFilter !== '' || $statusFilter !== 'all';
@endphp

<div class="space-y-4">
    {{-- Page header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_clients') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono text-xs font-semibold">
                {{ $statusCounts['all'] ?? 0 }}
            </span>
        </div>

        @if($canManageAdm)
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('reception.index', ['tab' => 'intake']) }}"
                   class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold transition">
                    + {{ __('shms.new_intake') }}
                </a>
                <a href="{{ route('admissions.create') }}"
                   class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold transition">
                    {{ __('shms.direct_admission') }}
                </a>
            </div>
        @endif
    </div>

    {{-- Unified toolbar: search + status chips + filters --}}
    <form method="GET" action="{{ route('clients.index') }}" class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <input type="hidden" name="per_page" value="{{ $perPage }}">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
            <div class="lg:col-span-4 relative">
                <label for="clientSearch" class="sr-only">{{ __('shms.search_clients') }}</label>
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="clientSearch" type="search" name="q" value="{{ $search }}" placeholder="{{ __('shms.search_clients') }}"
                       class="w-full pl-9 pr-4 py-2 min-h-[36px] rounded-lg border border-slate-200 bg-slate-50 text-xs focus:ring-2 focus:ring-[#0D9488] outline-none">
            </div>

            <div class="lg:col-span-5">
                <div class="flex gap-1 overflow-x-auto pb-1" role="navigation" aria-label="{{ __('shms.stage') }}">
                    @foreach($stageTabs as $stKey => $stLabel)
                        <a href="{{ route('clients.index', array_merge(request()->except('page'), ['status' => $stKey, 'per_page' => $perPage])) }}"
                           aria-current="{{ $statusFilter === $stKey ? 'page' : 'false' }}"
                           class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold whitespace-nowrap border transition {{ $statusFilter === $stKey ? 'bg-teal-50 text-[#0F766E] border-teal-300' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }} shrink-0">
                            {{ $stLabel }}
                            <span class="ml-1 font-mono text-[10px] opacity-70">{{ $statusCounts[$stKey] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-3 flex flex-wrap items-center lg:justify-end gap-1.5">
                @if($accessibleCentres->count() > 1)
                    <select name="centre_id" aria-label="{{ __('shms.centre') }}" class="rounded-md border border-slate-200 px-2.5 py-1.5 min-h-[34px] text-[11px] bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-[#0D9488]">
                        <option value="">{{ __('shms.all_centres') }}</option>
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}" @selected($centreFilter === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                @endif

                @if($canClinical)
                    <select name="substance" aria-label="{{ __('shms.substance') }}" class="rounded-md border border-slate-200 px-2.5 py-1.5 min-h-[34px] text-[11px] bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-[#0D9488]">
                        <option value="">{{ __('shms.all_substances') }}</option>
                        @foreach($substances as $sub)
                            <option value="{{ $sub->label_en }}" @selected($substanceFilter === $sub->label_en)>{{ $sub->label($locale) }}</option>
                        @endforeach
                    </select>
                @endif

                <select name="per_page" onchange="this.form.submit()" aria-label="{{ __('shms.page_size') }}" class="rounded-md border border-slate-200 px-2.5 py-1.5 min-h-[34px] text-[11px] bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-[#0D9488]">
                    @foreach([15 => 15, 25 => 25, 50 => 50, 100 => 100] as $size)
                        <option value="{{ $size }}" @selected($perPage == $size)>{{ $size }} {{ __('shms.page_size') }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-3 py-1.5 min-h-[34px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-[11px] font-semibold cursor-pointer shrink-0">
                    {{ __('shms.filter') }}
                </button>
                @if($hasFilters)
                    <a href="{{ route('clients.index') }}"
                       class="px-2.5 py-1.5 min-h-[34px] inline-flex items-center rounded-lg border border-slate-200 text-[11px] font-semibold text-slate-500 hover:text-slate-800 shrink-0">
                        {{ __('shms.clear') }}
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Client directory --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        {{-- Desktop table --}}
        <div class="hidden lg:block overflow-x-auto relative">
            <table class="w-full text-[11px] text-left">
                <caption class="sr-only">{{ __('shms.nav_clients') }}</caption>
                <thead class="sticky top-0 z-20 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider">
                            <a href="{{ $sortUrl('client_code') }}" class="inline-flex items-center gap-1 hover:text-slate-800" aria-sort="{{ $isSorted('client_code') ? ($sortAsc ? 'ascending' : 'descending') : 'none' }}">
                                {{ __('shms.client_code') }} @if($isSorted('client_code'))<span aria-hidden="true">{{ $sortAsc ? '↑' : '↓' }}</span>@endif
                            </a>
                        </th>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider">
                            <a href="{{ $sortUrl('full_name') }}" class="inline-flex items-center gap-1 hover:text-slate-800" aria-sort="{{ $isSorted('full_name') ? ($sortAsc ? 'ascending' : 'descending') : 'none' }}">
                                {{ __('shms.client') }} @if($isSorted('full_name'))<span aria-hidden="true">{{ $sortAsc ? '↑' : '↓' }}</span>@endif
                            </a>
                        </th>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.stage') }}</th>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.centre') }} / {{ __('shms.bed') }}</th>
                        @if($canClinical)
                            <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.substance') }}</th>
                        @endif
                        @if($canBill)
                            <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-right">{{ __('shms.balance') }}</th>
                        @endif
                        <th scope="col" class="py-3 px-4"><span class="sr-only">{{ __('shms.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($clients as $client)
                        @php
                            $adm = $client->activeAdmission ?? $client->latestAdmission;
                            $intake = $client->latestIntake;
                            $awaitingDoctorIntake = $intake && in_array($intake->intake_stage, [
                                \App\Models\AdmissionIntake::STAGE_EMERGENCY_HOLD,
                                \App\Models\AdmissionIntake::STAGE_AWAITING_CLINICAL,
                                \App\Models\AdmissionIntake::STAGE_CLINICAL_COMPLETED,
                                \App\Models\AdmissionIntake::STAGE_PENDING_ASSESSMENT,
                            ], true);
                            $isActiveStay = $adm && $adm->admission_status === 'active';
                            $stayDays = $isActiveStay ? $adm->stayDayCount() : null;
                            $inProbation = $isActiveStay && $adm->isInProbation();
                            $aaCount = $isActiveStay ? $adm->aaNaAttendedCount() : 0;
                            $bal = $canBill ? $client->outstandingBalance() : 0;
                            $overdueDays = 0;
                            if ($canBill && $bal > 0) {
                                $overdueDays = (int) $client->invoices
                                    ->filter(fn ($inv) => $inv->balanceDue() > 0 && $inv->due_date && $inv->due_date->isPast())
                                    ->map(fn ($inv) => (int) abs($inv->due_date->diffInDays(now())))
                                    ->max();
                            }
                            $isOverdue = $overdueDays > 0;
                            $balanceClass = $bal <= 0 ? 'text-slate-500' : ($isOverdue ? 'text-red-700 font-bold' : 'text-amber-700 font-bold');
                            $balanceLabel = $bal <= 0 ? __('shms.clear') : ($isOverdue ? __('shms.overdue') : __('shms.balance_due'));
                            $balanceTone = $bal <= 0 ? 'slate' : ($isOverdue ? 'danger' : 'warning');
                            $phase = $isActiveStay ? $phaseLabel($stayDays) : null;
                        @endphp
                        <tr class="group hover:bg-slate-50/60 transition" data-href="{{ route('clients.show', $client) }}" style="cursor:pointer;">
                            <td class="py-3 px-4 font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $client->client_code }}</td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 font-bold text-[10px] flex items-center justify-center shrink-0">
                                        {{ $client->initials() }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('clients.show', $client) }}" class="font-bold text-slate-900 hover:text-[#0D9488] truncate">
                                                {{ $client->displayName() }}
                                            </a>
                                            @if($canClinical && $client->allergies)
                                                <span title="{{ __('shms.allergies') }}: {{ $client->allergies }}" class="inline-flex text-red-600 shrink-0" aria-label="{{ __('shms.allergy_alert') }}: {{ $client->allergies }}">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[10px] text-slate-500 truncate">
                                            {{ $client->gender === 'Female' ? __('shms.female') : __('shms.male') }}{{ $client->ageYears() !== null ? ', '.$client->ageYears() : '' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                @if($isActiveStay)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded font-semibold text-[10.5px] {{ $inProbation ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                            {{ $inProbation ? __('shms.probation').' '.$stayDays.'/90d' : __('shms.days').' '.$stayDays }}
                                        </span>
                                        @if($phase)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $phase }}</span>
                                        @endif
                                        @if($adm->contract_signed_at)
                                            <span title="{{ __('shms.cli_contract_signed') }}" class="inline-flex text-emerald-600">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <span class="sr-only">{{ __('shms.cli_contract_signed_2') }}</span>
                                            </span>
                                        @endif
                                    </div>
                                    @if($canClinical)
                                        <div class="text-[10px] font-mono text-slate-500 mt-0.5">
                                            AA/NA: <span class="font-semibold text-slate-700">{{ $aaCount }}/90</span>
                                        </div>
                                    @endif
                                @else
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($awaitingDoctorIntake)
                                            <span class="px-2 py-0.5 rounded text-[10.5px] font-bold bg-amber-50 text-[#D97706] border border-amber-200">
                                                {{ $intake->stageLabel() }}
                                            </span>
                                            @if($canDoctorWorkspace ?? false)
                                                <a href="{{ route('clinical.doctor', ['tab' => 'arrivals', 'intake_id' => $intake->id]) }}"
                                                   onclick="event.stopPropagation()"
                                                   class="px-2 py-0.5 rounded bg-[#0D9488] hover:bg-[#0F766E] text-white text-[10px] font-bold">
                                                    Doctor Check &rarr;
                                                </a>
                                            @endif
                                        @elseif($intake && $intake->hasValidDoctorClearance() && $intake->admission_id === null)
                                            <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold bg-teal-50 text-[#0F766E] border border-teal-200">
                                                Ready for Room/Bed
                                            </span>
                                        @elseif($intake && ! in_array($intake->intake_stage, \App\Models\AdmissionIntake::TERMINAL_STAGES, true))
                                            <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold bg-teal-50 text-[#0F766E] border border-teal-200">
                                                {{ $intake->stageLabel() }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold {{ in_array($client->status, ['prospect', 'opd_intake'], true) ? 'bg-blue-50 text-blue-700' : ($client->status === 'aftercare' ? 'bg-teal-50 text-teal-700' : 'bg-slate-100 text-slate-600') }}">
                                                {{ $statusLabel($client->status) }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="py-3 px-4 font-mono text-[10px] text-slate-600">
                                {{ $adm?->centre?->code ?? $intake?->centre?->code ?? '—' }}
                                <div class="text-[10px] font-sans text-slate-500">{{ $adm?->bed?->displayLabel() ?? ($intake ? $intake->intake_ref : __('shms.no_bed')) }}</div>
                            </td>

                            @if($canClinical)
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800 truncate max-w-[150px]">{{ $client->substancesSummary() }}</div>
                                    @if($client->allergies)
                                        <div class="text-[10px] text-red-600 font-semibold truncate max-w-[150px]">{{ __('shms.allergy_label') }}: {{ $client->allergies }}</div>
                                    @endif
                                </td>
                            @endif

                            @if($canBill)
                                <td class="py-3 px-4 text-right font-mono">
                                    <span class="{{ $balanceClass }}">{{ $bal <= 0 ? '0' : 'TZS '.number_format($bal) }}</span>
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $balanceTone === 'slate' ? 'border-slate-200 text-slate-500 bg-slate-50' : ($balanceTone === 'danger' ? 'border-red-200 text-red-700 bg-red-50' : 'border-amber-200 text-amber-700 bg-amber-50') }}">
                                        {{ $balanceLabel }}@if($isOverdue) {{ $overdueDays }}d @endif
                                    </span>
                                </td>
                            @endif

                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('clients.show', $client) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md text-slate-400 group-hover:text-slate-700 hover:bg-slate-100 transition" title="{{ __('shms.open_profile') }}" aria-label="{{ __('shms.open_profile') }}: {{ $client->displayName() }}">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 5 + ($canClinical ? 1 : 0) + ($canBill ? 1 : 0) }}" class="py-12 px-3 text-center text-slate-500">
                                <svg class="w-8 h-8 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <p class="text-xs font-medium mb-2">{{ __('shms.no_clients_match') }}</p>
                                @if($hasFilters)
                                    <a href="{{ route('clients.index') }}" class="inline-flex px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('shms.clear_filters') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile card list --}}
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($clients as $client)
                @php
                    $adm = $client->activeAdmission ?? $client->latestAdmission;
                    $isActiveStay = $adm && $adm->admission_status === 'active';
                    $stayDays = $isActiveStay ? $adm->stayDayCount() : null;
                    $inProbation = $isActiveStay && $adm->isInProbation();
                    $bal = $canBill ? $client->outstandingBalance() : 0;
                    $overdueDays = 0;
                    if ($canBill && $bal > 0) {
                        $overdueDays = (int) $client->invoices
                            ->filter(fn ($inv) => $inv->balanceDue() > 0 && $inv->due_date && $inv->due_date->isPast())
                            ->map(fn ($inv) => (int) abs($inv->due_date->diffInDays(now())))
                            ->max();
                    }
                    $isOverdue = $overdueDays > 0;
                    $balanceClass = $bal <= 0 ? 'text-slate-500' : ($isOverdue ? 'text-red-700 font-bold' : 'text-amber-700 font-bold');
                @endphp
                <a href="{{ route('clients.show', $client) }}" class="block px-4 py-3.5 hover:bg-slate-50 border-b border-slate-100 last:border-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 font-bold text-[10px] flex items-center justify-center shrink-0">
                                {{ $client->initials() }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 truncate">{{ $client->displayName() }}</div>
                                <div class="font-mono text-[10px] text-slate-500">{{ $client->client_code }}</div>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            @if($isActiveStay)
                                <span class="px-1.5 py-0.5 rounded {{ $inProbation ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }} text-[10px] font-semibold">
                                    {{ $inProbation ? __('shms.probation').' '.$stayDays.'/90d' : (__('shms.days').' '.$stayDays) }}
                                </span>
                            @else
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-semibold">
                                    {{ $statusLabel($client->status) }}
                                </span>
                            @endif
                            @if($canBill && $bal > 0)
                                <span class="{{ $balanceClass }} text-[11px] font-mono">
                                    TZS {{ number_format($bal) }}
                                    @if($isOverdue)<span class="block text-[10px] text-red-600">({{ __('shms.overdue') }})</span>@endif
                                </span>
                            @elseif($canBill)
                                <span class="text-slate-500 text-[10px]">{{ __('shms.clear') }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="px-4 py-10 text-center text-slate-500">
                    <p class="text-xs font-medium mb-2">{{ __('shms.no_clients_match') }}</p>
                    @if($hasFilters)
                        <a href="{{ route('clients.index') }}" class="inline-flex px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700">{{ __('shms.clear_filters') }}</a>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($clients->hasPages() || $clients->total() > 0)
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] text-slate-500">
                    {{ __('shms.showing_range', ['from' => $clients->firstItem() ?? 0, 'to' => $clients->lastItem() ?? 0, 'total' => $clients->total()]) }}
                </span>
                {{ $clients->links() }}
            </div>
        @endif
    </div>
</div>

@pushonce('scripts')
<script>
    document.querySelectorAll('[data-href]').forEach(row => {
        row.addEventListener('click', function (e) {
            if (e.target.tagName === 'A' || e.target.closest('a') || e.target.closest('button') || e.target.closest('select') || e.target.closest('form')) return;
            location.href = this.dataset.href;
        });
    });
</script>
@endpushonce
@endsection
