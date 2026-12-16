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
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_clients') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono text-xs font-semibold">{{ $statusCounts['all'] ?? 0 }}</span>
        </div>

        @if($role->canManageAdmissions())
            <div class="flex items-center gap-2">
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

    {{-- Stage Filter Pills --}}
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
        @foreach($stageTabs as $stKey => $stLabel)
            <a href="{{ route('clients.index', array_merge(request()->except('page'), ['status' => $stKey])) }}"
               class="px-2.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap border transition {{ $statusFilter === $stKey ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ $stLabel }}
                <span class="ml-1 font-mono text-[11px] opacity-75">{{ $statusCounts[$stKey] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- Compact Single-Row Filter Bar --}}
    <form method="GET" action="{{ route('clients.index') }}" class="bg-white border border-slate-200 rounded-xl p-2.5 flex flex-wrap items-center gap-2">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <div class="flex-1 min-w-[200px]">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('shms.search_clients') }}"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 focus:bg-white px-3 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
        </div>

        @if($accessibleCentres->count() > 1)
            <select name="centre_id" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs bg-white font-medium text-slate-700">
                <option value="">{{ __('shms.all_centres') }}</option>
                @foreach($accessibleCentres as $c)
                    <option value="{{ $c->id }}" @selected($centreFilter === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        @endif

        @if($canClinical)
            <select name="substance" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs bg-white font-medium text-slate-700">
                <option value="">{{ $sw ? 'Vilevi Vyote' : 'All Substances' }}</option>
                @foreach($substances as $sub)
                    <option value="{{ $sub->label_en }}" @selected($substanceFilter === $sub->label_en)>{{ $sub->label($locale) }}</option>
                @endforeach
            </select>
        @endif

        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
            {{ $sw ? 'Chuja' : 'Filter' }}
        </button>

        @if($search !== '' || $centreFilter || $substanceFilter !== '')
            <a href="{{ route('clients.index', ['status' => $statusFilter]) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-500 hover:text-slate-800">
                {{ $sw ? 'Futa' : 'Clear' }}
            </a>
        @endif
    </form>

    {{-- Dense EMR Client Directory Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                    <tr>
                        <th class="px-4 py-2.5">{{ $sw ? 'Mteja' : 'Client' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Hatua & Muda' : 'Stage & Probation' }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.centre') }} / {{ __('shms.bed') }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Ndugu / Mfadhili' : 'Kin / Sponsor' }}</th>
                        @if($canClinical)
                            <th class="px-3 py-2.5">{{ __('shms.substance') }}</th>
                        @endif
                        @if($canBill)
                            <th class="px-3 py-2.5 text-right">{{ $sw ? 'Salio' : 'Balance' }}</th>
                        @endif
                        <th class="px-4 py-2.5 text-right"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($clients as $client)
                        @php
                            $adm = $client->activeAdmission ?? $client->latestAdmission;
                            $latestOpd = $client->opdConsultations->first();
                            $bal = $canBill ? $client->outstandingBalance() : 0;
                            $isActiveStay = $adm && $adm->admission_status === 'active';
                            $stayDays = $isActiveStay ? $adm->stayDayCount() : null;
                            $inProbation = $isActiveStay && $adm->isInProbation();
                            $aaCount = $isActiveStay ? $adm->aaNaAttendedCount() : 0;
                            $kin = $client->primaryGuardian;
                            $sponsor = $client->sponsorGuardian;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    @if($client->photoUrl())
                                        <img src="{{ $client->photoUrl() }}" alt="{{ $client->full_name }}" class="w-8 h-8 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-8 h-8 rounded-lg bg-slate-900 text-white font-bold text-[11px] flex items-center justify-center shrink-0">
                                            {{ $client->initials() }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('clients.show', $client) }}" class="font-bold text-slate-900 hover:text-[#0D9488] truncate">
                                                {{ $client->displayName() }}
                                            </a>
                                            @if($canClinical && $client->allergies)
                                                <span title="{{ __('shms.allergies') }}: {{ $client->allergies }}" class="w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-[11px] text-slate-500">
                                            {{ $client->client_code }} &bull; {{ $client->gender === 'Female' ? 'F' : 'M' }}{{ $client->ageYears() !== null ? ', '.$client->ageYears().'y' : '' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-2.5">
                                @if($isActiveStay)
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded font-semibold text-[10.5px] {{ $inProbation ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                            {{ $inProbation ? 'Probation '.$stayDays.'/90d' : 'Day '.$stayDays }}
                                        </span>
                                        @if($adm->contract_signed_at)
                                            <span title="Contract Signed" class="text-emerald-600 font-bold text-[11px]">&#10003;</span>
                                        @endif
                                    </div>
                                    @if($canClinical)
                                        <div class="text-[10.5px] font-mono text-slate-500 mt-0.5">
                                            AA/NA: <span class="font-semibold text-slate-700">{{ $aaCount }}/90</span>
                                        </div>
                                    @endif
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold uppercase {{ in_array($client->status, ['prospect', 'opd_intake'], true) ? 'bg-blue-50 text-blue-700' : ($client->status === 'aftercare' ? 'bg-teal-50 text-teal-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ str_replace('_', ' ', $client->status) }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $adm?->centre?->code ?? ($latestOpd?->centre?->code ?? '—') }}</div>
                                <div class="text-[11px] text-slate-500">{{ $adm?->bed?->displayLabel() ?? ($sw ? 'Hana Kitanda' : 'No Bed') }}</div>
                            </td>

                            <td class="px-3 py-2.5">
                                @if($kin)
                                    <div class="font-medium text-slate-800 truncate max-w-[170px]">{{ $kin->full_name }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $kin->phone }}</div>
                                    @if($sponsor && $sponsor->id !== $kin->id)
                                        <div class="text-[10.5px] text-teal-700 font-semibold truncate max-w-[170px]">
                                            {{ $sw ? 'Mfadhili:' : 'Sponsor:' }} {{ $sponsor->full_name }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            @if($canClinical)
                                <td class="px-3 py-2.5">
                                    <div class="font-medium text-slate-800 truncate max-w-[160px]">{{ $client->substancesSummary() }}</div>
                                    @if($client->allergies)
                                        <div class="text-[10.5px] text-red-600 font-semibold truncate max-w-[160px]">&#9888; {{ $client->allergies }}</div>
                                    @endif
                                </td>
                            @endif

                            @if($canBill)
                                <td class="px-3 py-2.5 text-right font-mono">
                                    @if($bal > 0)
                                        <span class="font-bold text-amber-700">{{ number_format($bal) }}</span>
                                    @else
                                        <span class="text-emerald-600 font-semibold">0</span>
                                    @endif
                                </td>
                            @endif

                            <td class="px-4 py-2.5 text-right">
                                <a href="{{ route('clients.show', $client) }}"
                                   class="inline-flex items-center px-2.5 py-1 rounded-md border border-slate-200 bg-white hover:border-[#0D9488] hover:text-[#0F766E] text-slate-700 font-semibold transition">
                                    {{ $sw ? 'Fungua' : 'Open' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($clients->hasPages())
            <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/50">
                {{ $clients->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
