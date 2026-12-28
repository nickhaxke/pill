@extends('layouts.app')

@section('title', __('shms.rec_page_title') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $user = auth()->user();
    $clientPrefill = $resumeIntake?->client ?? $selectedReturningClient;
    $guardianPrefill = $clientPrefill?->primaryGuardian;
    $arrivalModeDefault = old('arrival_mode', $resumeIntake?->arrival_mode ?? 'with_guardian');
    $centreDefault = old('centre_id', $resumeIntake?->centre_id ?? $selectedInquiry?->centre_id ?? $activeCentre?->id ?? $accessibleCentres->first()?->id);

    $stageBadge = fn (string $st): string => match ($st) {
        'emergency_hold' => 'bg-red-100 text-[#DC2626] ring-1 ring-red-200',
        'admitted' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'ready_for_bed' => 'bg-teal-50 text-[#0D9488] ring-1 ring-teal-200',
        'approved_awaiting_finance', 'awaiting_gm_decision', 'awaiting_recommendation' => 'bg-amber-50 text-[#D97706] ring-1 ring-amber-200',
        'not_approved', 'withdrawn', 'external_medical_referral' => 'bg-slate-200 text-slate-700',
        default => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200',
    };
@endphp

<div class="max-w-[1400px] mx-auto space-y-5">
    {{-- Compact ERP Header --}}
    <div class="bg-white border border-slate-200 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-lg font-extrabold text-[#0F172A] tracking-tight">{{ __('shms.rec_page_title') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-semibold">
                {{ $activeCentre ? $activeCentre->name : __('shms.all_centres') . ' (' . $accessibleCentres->count() . ')' }}
            </span>
            <span class="font-mono text-[11px] text-slate-400">{{ today()->format('d M Y') }}</span>
        </div>

        {{-- Three Primary Working Areas Switcher --}}
        <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
            <a href="{{ route('reception.index', ['tab' => 'workspace']) }}"
               class="px-3.5 py-1.5 rounded-lg transition {{ $tab === 'workspace' ? 'bg-[#0F172A] text-white shadow-2xs' : 'text-slate-600 hover:text-[#0F172A]' }}">
                {{ __('shms.rec_tab_workspace') }}
            </a>
            <a href="{{ route('reception.index', ['tab' => 'arrival']) }}"
               class="px-3.5 py-1.5 rounded-lg transition {{ $tab === 'arrival' ? 'bg-[#0D9488] text-white shadow-2xs' : 'text-slate-600 hover:text-[#0F172A]' }}">
                + {{ $resumeIntake ? __('shms.rec_resume_draft') : __('shms.rec_tab_arrival') }}
            </a>
            <a href="{{ route('reception.index', ['tab' => 'inquiries']) }}"
               class="px-3.5 py-1.5 rounded-lg transition inline-flex items-center gap-1.5 {{ $tab === 'inquiries' ? 'bg-[#0F172A] text-white shadow-2xs' : 'text-slate-600 hover:text-[#0F172A]' }}">
                <span>{{ __('shms.rec_tab_inquiries') }}</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $tab === 'inquiries' ? 'bg-white/20 text-white' : 'bg-amber-100 text-[#D97706]' }}">
                    {{ $pipelineCounts['new_inquiries'] }}
                </span>
            </a>
        </div>
    </div>

    @if($tab === 'workspace')
        {{-- A. RECEPTION DASHBOARD: Maximum 4 KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <a href="{{ route('reception.index', ['tab' => 'workspace', 'stage' => 'today']) }}"
               class="bg-white border {{ $stageFilter === 'today' ? 'border-[#0F172A] ring-1 ring-[#0F172A]' : 'border-slate-200 hover:border-slate-300' }} rounded-2xl p-4 transition">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('shms.rec_kpi_today') }}</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-mono text-2xl font-extrabold text-[#0F172A]">{{ $pipelineCounts['today'] }}</span>
                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </a>

            <a href="{{ route('reception.index', ['tab' => 'workspace', 'stage' => 'in_progress']) }}"
               class="bg-white border {{ $stageFilter === 'in_progress' ? 'border-[#0D9488] ring-1 ring-[#0D9488]' : 'border-slate-200 hover:border-slate-300' }} rounded-2xl p-4 transition">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('shms.rec_kpi_processing') }}</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-mono text-2xl font-extrabold text-[#0D9488]">{{ $pipelineCounts['in_progress'] }}</span>
                    <span class="text-[11px] font-semibold text-slate-500">{{ $pipelineCounts['draft'] }} {{ __('shms.intake_stage_draft') }}</span>
                </div>
            </a>

            <a href="{{ route('reception.index', ['tab' => 'workspace', 'stage' => 'completed']) }}"
               class="bg-white border {{ $stageFilter === 'completed' ? 'border-[#0F172A] ring-1 ring-[#0F172A]' : 'border-slate-200 hover:border-slate-300' }} rounded-2xl p-4 transition">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('shms.rec_kpi_handovers') }}</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-mono text-2xl font-extrabold text-[#0F172A]">{{ $pipelineCounts['completed_handovers'] }}</span>
                    <svg class="w-5 h-5 text-[#0D9488]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </a>

            <a href="{{ route('reception.index', ['tab' => 'workspace', 'stage' => 'emergency']) }}"
               class="rounded-2xl p-4 border transition {{ $pipelineCounts['emergency_alerts'] > 0 ? 'bg-red-50/70 border-red-300 hover:border-red-400' : 'bg-white border-slate-200 hover:border-slate-300' }}">
                <div class="text-[11px] font-semibold uppercase tracking-wider {{ $pipelineCounts['emergency_alerts'] > 0 ? 'text-[#DC2626]' : 'text-slate-500' }}">{{ __('shms.rec_kpi_emergencies') }}</div>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="font-mono text-2xl font-extrabold {{ $pipelineCounts['emergency_alerts'] > 0 ? 'text-[#DC2626]' : 'text-slate-700' }}">{{ $pipelineCounts['emergency_alerts'] }}</span>
                    <svg class="w-5 h-5 {{ $pipelineCounts['emergency_alerts'] > 0 ? 'text-[#DC2626]' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                </div>
            </a>
        </div>

        {{-- Single Simple Search + 4-Bucket Filter Bar --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                @php
                    $buckets = [
                        'all' => [__('shms.all_stages'), null],
                        'needs_action' => [__('shms.rec_bucket_needs_action'), $pipelineCounts['draft']],
                        'in_progress' => [__('shms.rec_bucket_in_progress'), $pipelineCounts['handed_over']],
                        'emergency' => [__('shms.rec_kpi_emergencies'), $pipelineCounts['emergency_alerts']],
                        'completed' => [__('shms.rec_bucket_completed'), $pipelineCounts['completed_closed']],
                    ];
                @endphp
                @foreach($buckets as $key => [$label, $cnt])
                    @php $isActive = $stageFilter === $key || ($key === 'needs_action' && $stageFilter === 'draft'); @endphp
                    <a href="{{ route('reception.index', ['tab' => 'workspace', 'stage' => $key, 'q' => $search]) }}"
                       class="px-3 py-1.5 rounded-lg border transition inline-flex items-center gap-1.5 {{ $isActive ? 'bg-[#0F172A] text-white border-[#0F172A]' : ($key === 'emergency' && ($cnt ?? 0) > 0 ? 'bg-red-50 text-[#DC2626] border-red-200' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50') }}">
                        <span>{{ $label }}</span>
                        @if($cnt !== null)
                            <span class="font-mono text-[10px] px-1.5 rounded {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $cnt }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('reception.index') }}" class="flex items-center gap-2 text-xs lg:w-96">
                <input type="hidden" name="tab" value="workspace">
                <input type="hidden" name="stage" value="{{ $stageFilter }}">
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('shms.rec_search_duplicate_placeholder') }}"
                       class="flex-1 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2 focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
                @if($search !== '' || $stageFilter !== 'all')
                    <a href="{{ route('reception.index') }}" class="px-2.5 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">{{ __('shms.reset') }}</a>
                @endif
            </form>
        </div>

        {{-- Clean 6-Column Arrivals & Handovers Table (Zero Clinical PHI, Zero Wrong-Dept Buttons) --}}
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500 font-semibold">
                        <tr>
                            <th class="px-4 py-3">{{ __('shms.rec_col_ref') }}</th>
                            <th class="px-3 py-3">{{ __('shms.client') }}</th>
                            <th class="px-3 py-3">{{ __('shms.rec_col_arrival') }}</th>
                            <th class="px-3 py-3">{{ __('shms.rec_col_guardian_mode') }}</th>
                            <th class="px-3 py-3">{{ __('shms.status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('shms.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($intakes as $row)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono font-bold text-[#0F172A] whitespace-nowrap">
                                    <a href="{{ route('reception.intakes.show', $row) }}" class="hover:text-[#0D9488] hover:underline">{{ $row->intake_ref }}</a>
                                    <div class="text-[10px] font-normal text-slate-400">{{ $row->centre?->code }}</div>
                                    @if($row->emergency_flag)
                                        <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded bg-[#DC2626] text-white text-[9.5px] font-bold">EMERGENCY</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-900">{{ $row->client?->displayName() }}</div>
                                    <div class="font-mono text-[10.5px] text-slate-500">{{ $row->client?->client_code }} @if($row->client?->phone) &middot; {{ $row->client->phone }} @endif</div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600 font-mono text-[11px]">
                                    <div>{{ $row->arrival_at?->format('d M Y H:i') }}</div>
                                    <div class="text-[10px] text-slate-400 font-sans">{{ $row->creator?->name ?? 'Reception' }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    @if($row->arrival_mode === 'adult_self_referral')
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10.5px] font-semibold">{{ __('shms.rec_mode_self') }}</span>
                                    @elseif($row->arrival_mode === 'institutional_referral')
                                        <span class="px-2 py-0.5 rounded-full bg-teal-50 text-[#0D9488] text-[10.5px] font-semibold">{{ __('shms.rec_mode_referral') }}</span>
                                    @else
                                        <div class="font-medium text-slate-800">{{ $row->client?->primaryGuardian?->full_name ?? __('shms.rec_mode_guardian') }}</div>
                                        @if($row->client?->primaryGuardian?->phone)
                                            <div class="font-mono text-[10.5px] text-slate-500">{{ $row->client->primaryGuardian->phone }}</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-semibold {{ $stageBadge($row->intake_stage) }}">
                                        {{ $row->stageLabel() }}
                                    </span>
                                    <div class="text-[10.5px] text-slate-500 mt-0.5">{{ $row->nextResponsibleDepartment() }}</div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($row->isEditableByReception())
                                            <a href="{{ route('reception.index', ['tab' => 'arrival', 'intake_id' => $row->id]) }}"
                                               class="px-2.5 py-1 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold">
                                                {{ __('shms.rec_resume_draft') }}
                                            </a>
                                        @endif
                                        @if($row->client_id && $user->hasPermission('clients.view'))
                                            <a href="{{ route('clients.show', $row->client_id) }}"
                                               class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold">
                                                {{ __('shms.client_file') }}
                                            </a>
                                        @endif
                                        <a href="{{ route('reception.intakes.show', $row) }}"
                                           class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-[#0F172A] font-semibold">
                                            {{ __('shms.view') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                    {{ __('shms.rec_no_intakes_yet') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between text-[11px] text-slate-500">
                <span>{{ __('shms.showing_range', ['from' => $intakes->firstItem() ?? 0, 'to' => $intakes->lastItem() ?? 0, 'total' => $intakes->total()]) }}</span>
                {{ $intakes->links() }}
            </div>
        </div>

    @elseif($tab === 'arrival')
        {{-- B. NEW ARRIVAL: Single Clean PIMIFO Administrative Registration Form --}}
        <div class="max-w-4xl mx-auto space-y-4">
            {{-- Step 0: Live Returning-Client & Duplicate Check (Lives ONLY inside New Arrival) --}}
            @if(!$resumeIntake)
                <div class="bg-white border border-teal-200 rounded-2xl p-4 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0D9488]">{{ __('shms.rec_duplicate_check_title') }}</h2>
                        <button type="button" onclick="document.getElementById('emergencyAlertBox').classList.toggle('hidden')"
                                class="px-3 py-1.5 rounded-lg border border-red-300 bg-red-50 hover:bg-red-100 text-[#DC2626] text-xs font-bold cursor-pointer">
                            {{ __('shms.rec_trigger_emergency_btn') }}
                        </button>
                    </div>
                    <div class="relative">
                        <label for="arrivalDuplicateSearch" class="sr-only">{{ __('shms.rec_search_duplicate_placeholder') }}</label>
                        <input id="arrivalDuplicateSearch" type="search" autocomplete="off"
                               placeholder="{{ __('shms.rec_search_duplicate_placeholder') }}"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-2 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
                        <div id="arrivalDuplicateResults" class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-40 max-h-72 overflow-y-auto divide-y divide-slate-100"></div>
                    </div>
                </div>
            @endif

            @if($selectedInquiry)
                <div class="p-3.5 rounded-xl bg-teal-50 border border-teal-200 text-xs text-teal-900 flex items-center justify-between">
                    <span>{{ __('shms.rec_converting_inquiry') }}: <strong class="font-mono">{{ $selectedInquiry->ref_code }}</strong> — {{ $selectedInquiry->caller_name }} ({{ $selectedInquiry->substance_concern }})</span>
                    <a href="{{ route('reception.index', ['tab' => 'arrival']) }}" class="font-bold underline">{{ __('shms.rec_clear') }}</a>
                </div>
            @endif

            @if($resumeIntake)
                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center justify-between">
                    <span>{{ __('shms.rec_resuming_draft') }}: <strong class="font-mono">{{ $resumeIntake->intake_ref }}</strong> — {{ $resumeIntake->client?->full_name }} ({{ __('shms.rec_no_duplicate_note') }})</span>
                    <a href="{{ route('reception.intakes.show', $resumeIntake) }}" class="font-bold underline">{{ __('shms.view') }}</a>
                </div>
            @elseif($selectedReturningClient)
                <div class="p-3.5 rounded-xl bg-teal-50 border border-teal-300 text-xs text-[#0F172A] flex items-center justify-between">
                    <span>{{ __('shms.rec_reusing_client') }}: <strong class="font-mono">{{ $selectedReturningClient->client_code }}</strong> — <strong>{{ $selectedReturningClient->full_name }}</strong> ({{ __('shms.rec_no_duplicate_note') }})</span>
                    <a href="{{ route('reception.index', ['tab' => 'arrival']) }}" class="font-bold text-[#0D9488] underline">{{ __('shms.rec_clear') }}</a>
                </div>
            @endif

            <form method="POST"
                  action="{{ $resumeIntake ? route('reception.intakes.update', $resumeIntake) : route('reception.intakes.store') }}"
                  enctype="multipart/form-data"
                  class="space-y-4 text-xs">
                @csrf
                @if($resumeIntake)
                    @method('PUT')
                @endif
                @if($selectedInquiry)
                    <input type="hidden" name="inquiry_id" value="{{ $selectedInquiry->id }}">
                @endif
                @if($selectedReturningClient && !$resumeIntake)
                    <input type="hidden" name="existing_client_id" value="{{ $selectedReturningClient->id }}">
                @endif

                {{-- Collapsible Emergency Clinical Alert Panel (Hidden by Default) --}}
                <div id="emergencyAlertBox" class="{{ old('emergency_notes') ? '' : 'hidden' }} bg-red-50 border border-red-300 rounded-2xl p-4 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#DC2626]">{{ __('shms.rec_emergency_title') }}</h3>
                        <span class="text-[11px] font-semibold text-red-700">{{ __('shms.rec_emergency_sub') }}</span>
                    </div>
                    <label class="block font-semibold text-red-900">{{ __('shms.rec_emergency_desc_label') }}</label>
                    <textarea name="emergency_notes" rows="2" placeholder="{{ __('shms.rec_emergency_desc_ph') }}"
                              class="w-full rounded-lg border border-red-300 bg-white px-3 py-2 text-xs">{{ old('emergency_notes') }}</textarea>
                    <div class="flex justify-end">
                        <button type="submit" name="submit_action" value="emergency"
                                class="px-4 py-2 rounded-xl bg-[#DC2626] hover:bg-red-700 text-white font-bold cursor-pointer">
                            {{ __('shms.rec_send_emergency_now') }}
                        </button>
                    </div>
                </div>

                {{-- Section 1: Client Identification (Official PIMIFO Personal Info) --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                    <h2 class="text-sm font-bold text-[#0F172A] border-b border-slate-100 pb-2">1. {{ __('shms.rec_sec_identity') }}</h2>
                    @if($accessibleCentres->count() === 1)
                        <input type="hidden" name="centre_id" value="{{ $accessibleCentres->first()->id }}">
                    @endif
                    <div class="grid sm:grid-cols-4 gap-3">
                        @if($accessibleCentres->count() > 1)
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                                <select name="centre_id" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white" @disabled((bool) $resumeIntake)>
                                    @foreach($accessibleCentres as $c)
                                        <option value="{{ $c->id }}" @selected((int) $centreDefault === (int) $c->id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_first_name') }} *</label>
                            <input type="text" name="first_name" value="{{ old('first_name', $clientPrefill?->first_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.middle_name') }}</label>
                            <input type="text" name="middle_name" value="{{ old('middle_name', $clientPrefill?->middle_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_last_name') }} *</label>
                            <input type="text" name="last_name" value="{{ old('last_name', $clientPrefill?->last_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.alias_name') }}</label>
                            <input type="text" name="alias_name" value="{{ old('alias_name', $clientPrefill?->alias_name ?? $selectedInquiry?->client_alias) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_sex') }} *</label>
                            <select name="gender" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="Male" @selected(old('gender', $clientPrefill?->gender) === 'Male')>{{ __('shms.male') }}</option>
                                <option value="Female" @selected(old('gender', $clientPrefill?->gender) === 'Female')>{{ __('shms.female') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.dob') }}</label>
                            <input type="date" name="dob" max="{{ today()->toDateString() }}" value="{{ old('dob', $clientPrefill?->dob?->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nida_id') }}</label>
                            <input type="text" name="national_id" value="{{ old('national_id', $clientPrefill?->national_id) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_mobile_1') }}</label>
                            <input type="text" name="phone" value="{{ old('phone', $clientPrefill?->phone) }}" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_client_photo') }}</label>
                            <input type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_arrival_datetime') }}</label>
                            <input type="datetime-local" name="arrival_at" value="{{ old('arrival_at', ($resumeIntake?->arrival_at ?? now())->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                        </div>
                    </div>
                </div>

                {{-- Section 2: Arrival Mode & Next of Kin / Guardian --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                    <h2 class="text-sm font-bold text-[#0F172A] border-b border-slate-100 pb-2">2. {{ __('shms.rec_sec_arrival_guardian') }}</h2>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_arrival_mode') }} *</label>
                            <select name="arrival_mode" id="arrivalModeSelect" onchange="toggleGuardianBox(this.value)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="with_guardian" @selected($arrivalModeDefault === 'with_guardian')>{{ __('shms.rec_mode_guardian') }}</option>
                                <option value="adult_self_referral" @selected($arrivalModeDefault === 'adult_self_referral')>{{ __('shms.rec_mode_self') }}</option>
                                <option value="institutional_referral" @selected($arrivalModeDefault === 'institutional_referral')>{{ __('shms.rec_mode_referral') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_referring_inst') }}</label>
                            <input type="text" name="referring_institution" value="{{ old('referring_institution', $resumeIntake?->referring_institution) }}" placeholder="{{ __('shms.rec_referring_inst_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    <div id="selfReferralBanner" class="{{ $arrivalModeDefault === 'adult_self_referral' ? '' : 'hidden' }} p-3 rounded-xl bg-teal-50 border border-teal-200 text-[#0F172A] text-[11.5px]">
                        {{ __('shms.rec_self_referral_notice') }}
                    </div>

                    <div id="guardianFieldsBox" class="{{ $arrivalModeDefault === 'adult_self_referral' ? 'hidden' : '' }} grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_guardian_name') }}</label>
                            <input type="text" name="guardian_name" value="{{ old('guardian_name', $guardianPrefill?->full_name ?? $selectedInquiry?->caller_name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_relationship') }}</label>
                            <select name="guardian_relationship" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                @foreach($lookups['relationships'] as $gr)
                                    <option value="{{ $gr->label_en }}" @selected(old('guardian_relationship', $guardianPrefill?->relationship ?? $selectedInquiry?->relationship) === $gr->label_en)>{{ $gr->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_guardian_phone') }}</label>
                            <input type="text" name="guardian_phone" value="{{ old('guardian_phone', $guardianPrefill?->phone ?? $selectedInquiry?->caller_phone) }}" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                </div>

                {{-- Section 3: Brief Administrative Screening & Handover --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                    <h2 class="text-sm font-bold text-[#0F172A] border-b border-slate-100 pb-2">3. {{ __('shms.rec_sec_admin_screening') }}</h2>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_primary_substance_admin') }} *</label>
                            <select name="primary_substance" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['substances'] as $sub)
                                    <option value="{{ $sub->label_en }}" @selected(old('primary_substance', $clientPrefill?->primary_substance ?? $selectedInquiry?->substance_concern) === $sub->label_en)>{{ $sub->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_referral_source') }}</label>
                            <select name="referral_source" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['referral_sources'] as $rs)
                                    <option value="{{ $rs->label_en }}" @selected(old('referral_source', $clientPrefill?->referral_source ?? $selectedInquiry?->referral_source) === $rs->label_en)>{{ $rs->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_reason_for_rehab') }} *</label>
                        <textarea name="reason_for_rehab" rows="2" placeholder="{{ __('shms.rec_reason_for_rehab_ph') }}"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('reason_for_rehab', $resumeIntake?->reason_for_rehab ?? $selectedInquiry?->notes) }}</textarea>
                    </div>

                    <div class="pt-2 border-t border-slate-100 grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_doc_label') }}</label>
                            <input type="text" name="document_labels[0]" value="{{ old('document_labels.0', 'Referral Letter / ID') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_doc_upload') }}</label>
                            <input type="file" name="supporting_documents[0]" accept=".pdf,image/*" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 bg-slate-50">
                        </div>
                    </div>

                    {{-- Optional Additional Administrative Details (Collapsed by Default, Zero Clinical Fields) --}}
                    <details class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                        <summary class="cursor-pointer font-bold text-[#0F172A] select-none">
                            + {{ __('shms.rec_expand_full_admin') }}
                        </summary>
                        <div class="mt-4 space-y-3">
                            <div class="grid sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.region') }}</label>
                                    <select name="region" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                        <option value="">—</option>
                                        @foreach($lookups['regions'] as $r)
                                            <option value="{{ $r->label_en }}" @selected(old('region', $clientPrefill?->region) === $r->label_en)>{{ $r->label($locale) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.district') }}</label>
                                    <input type="text" name="district_ward" value="{{ old('district_ward', $clientPrefill?->district_ward) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_ward') }}</label>
                                    <input type="text" name="ward" value="{{ old('ward', $clientPrefill?->ward) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_street_address') }}</label>
                                    <input type="text" name="home_address" value="{{ old('home_address', $clientPrefill?->home_address) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_mobile_2') }}</label>
                                    <input type="text" name="secondary_phone" value="{{ old('secondary_phone', $clientPrefill?->secondary_phone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_home_tel') }}</label>
                                    <input type="text" name="home_phone" value="{{ old('home_phone', $clientPrefill?->home_phone) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.marital_status') }}</label>
                                    <select name="marital_status" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                        <option value="">—</option>
                                        @foreach($lookups['marital_statuses'] as $ms)
                                            <option value="{{ $ms->label_en }}" @selected(old('marital_status', $clientPrefill?->marital_status) === $ms->label_en)>{{ $ms->label($locale) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.occupation') }}</label>
                                    <input type="text" name="occupation" value="{{ old('occupation', $clientPrefill?->occupation) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.notes') }}</label>
                                <textarea name="administrative_notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">{{ old('administrative_notes', $resumeIntake?->administrative_notes) }}</textarea>
                            </div>
                        </div>
                    </details>

                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('reception.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50">
                            &larr; {{ __('shms.back') }}
                        </a>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" name="submit_action" value="draft"
                                    class="px-4 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">
                                {{ __('shms.rec_save_draft') }}
                            </button>
                            <button type="submit" name="submit_action" value="handover"
                                    class="px-5 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                {{ __('shms.rec_handover_clinical') }} &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

    @else
        {{-- C. INQUIRIES: Simple General Inquiries Area (No Premature Client / Admission Creation) --}}
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap gap-1.5">
                @foreach(['all' => __('shms.all_stages'), 'new' => __('shms.inq_status_new'), 'follow_up' => __('shms.rec_inq_follow_up'), 'converted' => __('shms.rec_inq_converted'), 'closed' => __('shms.closed')] as $stKey => $stLbl)
                    <a href="{{ route('reception.index', ['tab' => 'inquiries', 'inq_status' => $stKey]) }}"
                       class="px-3 py-1.5 rounded-lg border font-semibold {{ $inquiryStatusFilter === $stKey ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                        {{ $stLbl }}
                    </a>
                @endforeach
            </div>
            <button type="button" onclick="openShmsDrawer('newInquiryDrawer')"
                    class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                + {{ __('shms.rec_log_phone_inquiry') }}
            </button>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                        <tr>
                            <th class="px-4 py-3">{{ __('shms.ref_short') }}</th>
                            <th class="px-3 py-3">{{ __('shms.rec_caller') }}</th>
                            <th class="px-3 py-3">{{ __('shms.rec_client_concern') }}</th>
                            <th class="px-3 py-3">{{ __('shms.rec_follow_up_date') }}</th>
                            <th class="px-3 py-3">{{ __('shms.status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('shms.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($inquiries as $inq)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono font-bold text-[#0F172A]">
                                    {{ $inq->ref_code }}
                                    <div class="text-[10px] font-normal text-slate-400">{{ $inq->centre?->code }} &middot; {{ strtoupper((string) ($inq->channel ?: 'phone')) }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-semibold text-slate-900">{{ $inq->caller_name }} <span class="text-slate-400 font-normal">({{ $inq->relationship }})</span></div>
                                    <div class="font-mono text-[11px] text-[#0D9488]">{{ $inq->caller_phone }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-medium text-slate-800">{{ $inq->substance_concern }}</div>
                                    @if($inq->client_alias)<div class="text-[11px] text-slate-500">{{ $inq->client_alias }}</div>@endif
                                    @if($inq->notes)<div class="text-[11px] text-slate-400 truncate max-w-xs">{{ $inq->notes }}</div>@endif
                                </td>
                                <td class="px-3 py-3 font-mono text-slate-600">{{ $inq->follow_up_at?->format('d M Y') ?? '—' }}</td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold {{ $inq->status === 'converted' ? 'bg-emerald-50 text-emerald-700' : ($inq->status === 'closed' ? 'bg-slate-100 text-slate-600' : 'bg-amber-50 text-[#D97706]') }}">
                                        {{ ucfirst(str_replace('_', ' ', (string) $inq->status)) }}
                                    </span>
                                    @if($inq->convertedIntake)
                                        <a href="{{ route('reception.intakes.show', $inq->convertedIntake) }}" class="block font-mono text-[10px] text-[#0D9488] hover:underline mt-0.5">{{ $inq->convertedIntake->intake_ref }}</a>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if(in_array($inq->status, ['new', 'follow_up'], true))
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('reception.index', ['tab' => 'arrival', 'inquiry_id' => $inq->id]) }}"
                                               class="px-2.5 py-1 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold">
                                                {{ __('shms.rec_convert_arrival') }} &rarr;
                                            </a>
                                            <button type="button"
                                                    onclick="openFollowUpDrawer({{ $inq->id }}, @js($inq->ref_code), @js($inq->status), @js($inq->follow_up_at?->format('Y-m-d')), @js($inq->notes))"
                                                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold cursor-pointer">
                                                {{ __('shms.edit') }}
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-100">{{ $inquiries->links() }}</div>
        </div>
    @endif
</div>

{{-- Drawer: Log New Inquiry --}}
<div id="newInquiryDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('newInquiryDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-14 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.rec_log_phone_inquiry') }}</h2>
            <button type="button" onclick="closeShmsDrawer('newInquiryDrawer')" class="text-slate-500 hover:text-slate-900 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('reception.inquiries.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            @if($accessibleCentres->count() === 1)
                <input type="hidden" name="centre_id" value="{{ $accessibleCentres->first()->id }}">
            @else
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_caller_name') }} *</label>
                    <input type="text" name="caller_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_phone') }} *</label>
                    <input type="text" name="caller_phone" required placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_relation') }} *</label>
                    <select name="relationship" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($lookups['relationships'] as $gr)
                            <option value="{{ $gr->label_en }}">{{ $gr->label($locale) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_channel') }}</label>
                    <select name="channel" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="phone">{{ __('shms.rec_ch_phone') }}</option>
                        <option value="family">{{ __('shms.rec_ch_family') }}</option>
                        <option value="walk_in">{{ __('shms.rec_ch_walkin') }}</option>
                        <option value="referral">{{ __('shms.rec_ch_referral') }}</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_client_name_alias') }}</label>
                    <input type="text" name="client_alias" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.substance') }} *</label>
                    <input type="text" name="substance_concern" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_follow_up_date') }}</label>
                <input type="date" name="follow_up_at" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.notes') }}</label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newInquiryDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.rec_save_inquiry') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Drawer: Update Inquiry Follow-Up or Close with Reason --}}
<div id="editInquiryDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('editInquiryDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-14 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.edit') }} — <span id="editInqRef" class="font-mono"></span></h2>
            <button type="button" onclick="closeShmsDrawer('editInquiryDrawer')" class="text-slate-500 hover:text-slate-900 cursor-pointer">&#10005;</button>
        </div>
        <form id="editInquiryForm" method="POST" action="#" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.status') }} *</label>
                <select name="status" id="editInqStatus" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="new">{{ __('shms.inq_status_new') }}</option>
                    <option value="follow_up">{{ __('shms.rec_inq_follow_up') }}</option>
                    <option value="closed">{{ __('shms.closed') }}</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_follow_up_date') }}</label>
                <input type="date" name="follow_up_at" id="editInqFollowUp" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.notes') }}</label>
                <textarea name="notes" id="editInqNotes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.reason') }} ({{ __('shms.closed') }})</label>
                <input type="text" name="closed_reason" placeholder="Reason if closing inquiry" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('editInquiryDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleGuardianBox(mode) {
    const banner = document.getElementById('selfReferralBanner');
    const gBox = document.getElementById('guardianFieldsBox');
    if (banner) banner.classList.toggle('hidden', mode !== 'adult_self_referral');
    if (gBox) gBox.classList.toggle('hidden', mode === 'adult_self_referral');
}

function openFollowUpDrawer(id, refCode, status, followUp, notes) {
    const form = document.getElementById('editInquiryForm');
    form.action = @json(url('/reception/inquiries')) + '/' + id;
    document.getElementById('editInqRef').textContent = refCode;
    document.getElementById('editInqStatus').value = status || 'new';
    document.getElementById('editInqFollowUp').value = followUp || '';
    document.getElementById('editInqNotes').value = notes || '';
    openShmsDrawer('editInquiryDrawer');
}

(function initDuplicateSearch() {
    const input = document.getElementById('arrivalDuplicateSearch');
    const resultsBox = document.getElementById('arrivalDuplicateResults');
    if (!input || !resultsBox) return;

    let timer = null;
    const searchUrl = @json(route('reception.search-clients'));

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) {
            resultsBox.classList.add('hidden');
            resultsBox.textContent = '';
            return;
        }
        timer = setTimeout(async () => {
            try {
                const resp = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } });
                if (!resp.ok) return;
                const rows = await resp.json();
                resultsBox.textContent = '';
                if (!rows.length) {
                    const empty = document.createElement('div');
                    empty.className = 'p-3 text-xs text-slate-500';
                    empty.textContent = @json(__('shms.rec_no_matches_create_new'));
                    resultsBox.appendChild(empty);
                } else {
                    rows.forEach(item => {
                        const row = document.createElement('div');
                        row.className = 'p-3 hover:bg-slate-50 flex items-center justify-between gap-2 text-xs';
                        const left = document.createElement('div');
                        const title = document.createElement('div');
                        title.className = 'font-bold text-slate-900';
                        title.textContent = `${item.full_name} (${item.client_code})`;
                        const meta = document.createElement('div');
                        meta.className = 'text-[11px] text-slate-500';
                        meta.textContent = [item.phone, item.guardian_name ? `Guardian: ${item.guardian_name}` : null].filter(Boolean).join(' · ');
                        left.append(title, meta);

                        const right = document.createElement('div');
                        if (item.has_active_admission) {
                            const badge = document.createElement('span');
                            badge.className = 'px-2 py-1 rounded bg-amber-100 text-[#D97706] text-[10.5px] font-bold';
                            badge.textContent = `Active (${item.active_centre || 'Admitted'})`;
                            right.appendChild(badge);
                        } else {
                            const link = document.createElement('a');
                            link.href = item.select_url;
                            link.className = 'px-2.5 py-1 rounded-lg bg-[#0D9488] text-white font-semibold';
                            link.textContent = @json(__('shms.rec_reuse_identity'));
                            right.appendChild(link);
                        }
                        row.append(left, right);
                        resultsBox.appendChild(row);
                    });
                }
                resultsBox.classList.remove('hidden');
            } catch (e) {}
        }, 250);
    });

    document.addEventListener('click', (e) => {
        if (!resultsBox.contains(e.target) && e.target !== input) {
            resultsBox.classList.add('hidden');
        }
    });
})();
</script>
@endsection
