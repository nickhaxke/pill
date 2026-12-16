@extends('layouts.app')

@section('title', __('shms.nav_clients') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $locale = app()->getLocale();
    $role = auth()->user()->roleEnum();
    $canClinical = $role->canViewClinicalRecords();
    $canBill = $role->canManageBilling();

    $stageTabs = [
        'all' => $sw ? 'Wote' : 'All',
        'active' => $sw ? 'Waliopo' : 'Active',
        'probation' => $sw ? 'Probation ≤90d' : 'Probation ≤90d',
        'post_90' => $sw ? 'Baada ya 90d' : 'Post-90d',
        'prospect' => $sw ? 'Mapokezi' : 'Intake / OPD',
        'aftercare' => 'Aftercare',
        'discharged' => $sw ? 'Waliotoka' : 'Discharged',
    ];

    $sortAsc = $dir === 'asc';
    $sortUrl = fn ($column) => route('clients.index', array_merge(request()->except('page', 'sort', 'dir'), [
        'status' => $statusFilter,
        'centre_id' => $centreFilter,
        'substance' => $substanceFilter,
        'q' => $search,
        'sort' => $column,
        'dir' => ($sort === $column && $sortAsc) ? 'desc' : 'asc',
    ]));
    $isSorted = fn ($column) => $sort === $column;

    $phaseLabel = fn ($days) => $days <= 90 ? __('shms.detox') : __('shms.rehab');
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

        @if($role->canManageAdmissions())
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('reception.index', ['tab' => 'intake']) }}"
                   class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold transition">
                    + {{ $sw ? 'Mapokezi' : 'New Intake' }}
                </a>
                <a href="{{ route('admissions.create') }}"
                   class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold transition">
                    {{ __('shms.direct_admission') }}
                </a>
            </div>
        @endif
    </div>

    {{-- Unified toolbar: search + status chips + filters dropdown --}}
    <form method="GET" action="{{ route('clients.index') }}" class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs mb-2">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
            {{-- Search --}}
            <div class="sm:col-span-5 relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('shms.search_clients') }}"
                       class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-200 bg-slate-50 text-[12px] focus:ring-2 focus:ring-[#0D9488] outline-none">
            </div>

            {{-- Status chips (horizontal scroll on mobile) --}}
            <div class="sm:col-span-4">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.stage') }}</label>
                <div class="flex gap-1 overflow-x-auto pb-1">
                    @foreach($stageTabs as $stKey => $stLabel)
                        <a href="{{ route('clients.index', array_merge(request()->except('page'), ['status' => $stKey])) }}"
                           class="px-2 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap border transition {{ $statusFilter === $stKey ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }} shrink-0">
                            {{ $stLabel }}
                            <span class="ml-1 font-mono text-[10px] opacity-70">{{ $statusCounts[$stKey] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Filters dropdown: centre, substance, per-page --}}
            <div class="sm:col-span-3 self-end sm:flex sm:items-end sm:justify-end gap-2">
                <div class="inline-flex items-center gap-1.5">
                    @if($accessibleCentres->count() > 1)
                        <select name="centre_id" class="rounded-md border border-slate-200 px-2.5 py-1.5 text-[11px] bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-[#0D9488]">
                            <option value="">{{ __('shms.all_centres') }}</option>
                            @foreach($accessibleCentres as $c)
                                <option value="{{ $c->id }}" @selected($centreFilter === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if($canClinical)
                        <select name="substance" class="rounded-md border border-slate-200 px-2.5 py-1.5 text-[11px] bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-[#0D9488]">
                            <option value="">{{ $sw ? 'Vilevi Vyote' : 'All Substances' }}</option>
                            @foreach($substances as $sub)
                                <option value="{{ $sub->label_en }}" @selected($substanceFilter === $sub->label_en)>{{ $sub->label($locale) }}</option>
                            @endforeach
                        </select>
                    @endif

                    <select name="__per_page" onchange="this.form.submit()" class="rounded-md border border-slate-200 px-2.5 py-1.5 text-[11px] bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-[#0D9488]">
                        @foreach([15 => 15, 25 => 25, 50 => 50, 100 => 100] as $size => $lbl)
                            <option value="{{ $size }}" @selected($clients->perPage() == $size)>{{ $lbl }} {{ __('shms.page_size') }}</option>
                        @endforeach
                    </select>

                    <input type="hidden" name="page" value="1">
                </div>

                @if($search !== '' || $centreFilter || $substanceFilter !== '')
                    <a href="{{ route('clients.index', ['status' => $statusFilter, 'sort' => $sort, 'dir' => $dir]) }}"
                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] font-semibold text-slate-500 hover:text-slate-800 shrink-0">
                        {{ $sw ? 'Futa' : 'Clear' }}
                    </a>
                @endif

                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-[11px] font-semibold cursor-pointer shrink-0">
                    {{ $sw ? 'Chuja' : 'Filter' }}
                </button>
            </div>
        </div>
    </form>

    {{-- Client directory --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        {{-- Desktop table --}}
        <div class="hidden lg:block overflow-x-auto relative">
            <table class="w-full text-[11px] text-left">
                <thead class="sticky top-0 z-20 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="location.href='{{ $sortUrl('client_code') }}'">
                            {{ __('shms.client_code') }} {{ $isSorted('client_code') ? ($sortAsc ? '↑' : '↓') : '' }}
                        </th>
                        <th class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="location.href='{{ $sortUrl('full_name') }}'">
                            {{ $sw ? 'Jina' : 'Client' }} {{ $isSorted('full_name') ? ($sortAsc ? '↑' : '↓') : '' }}
                        </th>
                        <th class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-center">{{ __('shms.stage') }}</th>
                        <th class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-center">{{ $sw ? 'Kitanda' : 'Bed' }}</th>
                        @if($canClinical)
                            <th class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.substance') }}</th>
                        @endif
                        @if($canBill)
                            <th class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-right">{{ __('shms.balance') }}</th>
                        @endif
                        <th class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-right"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50/50">
                    @forelse($clients as $client)
                        @php
                            $adm = $client->activeAdmission ?? $client->latestAdmission;
                            $isActiveStay = $adm && $adm->admission_status === 'active';
                            $stayDays = $isActiveStay ? $adm->stayDayCount() : null;
                            $inProbation = $isActiveStay && $adm->isInProbation();
                            $aaCount = $isActiveStay ? $adm->aaNaAttendedCount() : 0;
                            $kin = $client->primaryGuardian;
                            $bal = $canBill ? $client->outstandingBalance() : 0;
                            $isOverdue = $bal > 300000; // balance over ~300k treated as overdue flag
                            $balanceClass = $bal <= 0 ? 'text-slate-500' : ($isOverdue ? 'text-red-700 font-bold' : 'text-amber-700 font-bold');
                            $balanceLabel = $bal <= 0 ? (__('shms.clear')) : ($isOverdue ? __('shms.overdue') : __('shms.balance_due'));
                            $balanceTone = $bal <= 0 ? 'slate' : ($isOverdue ? 'danger' : 'warning');
                            $phase = $isActiveStay ? $phaseLabel($stayDays) : null;
                        @endphp
                        <tr class="group hover:bg-slate-50/60 transition border-b border-slate-50/50" data-href="{{ route('clients.show', $client) }}" style="cursor:pointer;">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-slate-200 text-slate-600 font-bold text-[10px] flex items-center justify-center shrink-0">
                                        {{ $client->initials() }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('clients.show', $client) }}" class="font-bold text-slate-900 hover:text-[#0D9488] truncate">
                                                {{ $client->displayName() }}
                                            </a>
                                            @if($canClinical && $client->allergies)
                                                <span title="{{ __('shms.allergies') }}: {{ $client->allergies }}" class="w-1.5 h-1.5 rounded-full bg-red-500 shrink-0"></span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-[10px] text-slate-400 truncate">
                                            {{ $client->client_code }} &bull; {{ $client->gender === 'Female' ? 'F' : 'M' }}{{ $client->ageYears() !== null ? ', '.$client->ageYears().'y' : '' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                @if($isActiveStay)
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded font-semibold text-[10.5px] {{ $inProbation ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                            {{ $inProbation ? __('shms.probation').' '.$stayDays.'/90d' : __('shms.days').' '.$stayDays }}
                                        </span>
                                        @if($phase)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $phase }}</span>
                                        @endif
                                        @if($adm->contract_signed_at)
                                            <span title="{{ $sw ? 'Mkataba imesainiwa' : 'Contract Signed' }}" class="text-emerald-600 font-bold text-[10px]">&#10003;</span>
                                        @endif
                                    </div>
                                    @if($canClinical)
                                        <div class="text-[10px] font-mono text-slate-500 mt-0.5">
                                            AA/NA: <span class="font-semibold text-slate-700">{{ $aaCount }}/90</span>
                                        </div>
                                    @endif
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold uppercase {{ in_array($client->status, ['prospect', 'opd_intake'], true) ? 'bg-blue-50 text-blue-700' : ($client->status === 'aftercare' ? 'bg-teal-50 text-teal-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ str_replace('_', ' ', $client->status) }}
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center font-mono text-[10px] text-slate-600">
                                {{ $adm?->centre?->code ?? '—' }}
                                <div class="text-[9px] text-slate-400">{{ $adm?->bed?->displayLabel() ?? ($sw ? 'Hana Kitanda' : 'No Bed') }}</div>
                            </td>

                            @if($canClinical)
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-800 truncate max-w-[150px]">{{ $client->substancesSummary() }}</div>
                                    @if($client->allergies)
                                        <div class="text-[10px] text-red-600 font-semibold truncate max-w-[150px]">&#9888; {{ $client->allergies }}</div>
                                    @endif
                                </td>
                            @endif

                            @if($canBill)
                                <td class="py-3 px-4 text-right font-mono">
                                    <span class="{{ $balanceClass }}">{{ $bal <= 0 ? '0' : 'TZS '.number_format($bal) }}</span>
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $balanceTone === 'slate' ? 'border-slate-200 text-slate-500 bg-slate-50' : ($balanceTone === 'danger' ? 'border-red-200 text-red-700 bg-red-50' : 'border-amber-200 text-amber-700 bg-amber-50') }}">
                                        {{ $balanceLabel }}
                                    </span>
                                </td>
                            @endif

                            <td class="py-3 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <a href="{{ route('clients.show', $client) }}" class="inline-flex items-center justify-center w-6 h-6 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition" title="{{ __('shms.open_profile') }}">
                                        <svg class="w-3 h-3 text-current" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-12 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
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
                    $balanceClass = $bal <= 0 ? 'text-slate-500' : 'text-amber-700 font-bold';
                @endphp
                <a href="{{ route('clients.show', $client) }}" class="block px-4 py-3.5 hover:bg-slate-50 border-b border-slate-50/50 last:border-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-slate-200 text-slate-600 font-bold text-[10px] flex items-center justify-center shrink-0">
                                {{ $client->initials() }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900">{{ $client->displayName() }}</div>
                                <div class="font-mono text-[10px] text-slate-400">{{ $client->client_code }}</div>
                            </div>
                            <div class="text-right hidden">
                                @if($canBill)
                                    <span class="{{ $balanceClass }}">{{ $bal <= 0 ? '0' : 'TZS '.number_format($bal) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 text-[10px]">
                            @if($isActiveStay)
                                <span class="px-1.5 py-0.5 rounded {{ $inProbation ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }} font-semibold">
                                    {{ $inProbation ? __('shms.probation').' '.$stayDays.'/90d' : (__('shms.days').' '.$stayDays) }}
                                </span>
                            @else
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200 font-semibold uppercase">
                                    {{ str_replace('_', ' ', $client->status) }}
                                </span>
                            @endif
                            <span class="text-slate-400 font-mono">&rarr;</span>
                        </div>
                    </div>
                    @if($canBill && $bal > 0)
                        <div class="mt-1.5 text-right">
                            <span class="text-amber-700 font-bold text-xs">TZS {{ number_format($bal) }}</span>
                        </div>
                    @endif
                </a>
            @empty
                <div class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</div>
            @endforelse
        </div>

        {{-- Pagination (top + bottom for long tables) --}}
        @if($clients->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <span class="text-[11px] text-slate-500">
                    Showing {{ $clients->first() }}-{{ $clients->last() }} of {{ $clients->total() }}
                </span>
                {{ $clients->links() }}
            </div>
        @endif
    </div>
</div>

@pushonce('scripts')
<script>
    // Make table rows clickable on desktop
    document.querySelectorAll('[data-href]').forEach(row => {
        row.addEventListener('click', function (e) {
            if (e.target.tagName === 'A' || e.target.closest('a')) return;
            location.href = this.dataset.href;
        });
    });
</script>
@endpushonce
@endsection
