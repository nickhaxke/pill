@extends('layouts.app')

@section('title', __('shms.nav_maintenance') . ' — SHMS')

@section('content')
@php
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $canAddAsset = auth()->user()->hasPermission('admissions.manage');
    $canResolve = auth()->user()->hasPermission('operations.override');
    $urgencyTone = fn ($u) => match ($u) {
        'critical' => 'bg-red-600 text-white',
        'medium' => 'bg-amber-100 text-amber-800 border border-amber-200',
        default => 'bg-slate-100 text-slate-700 border border-slate-200',
    };
    $conditionTone = fn ($c) => match ($c) {
        'good' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
        'needs_repair' => 'bg-red-100 text-red-700 border border-red-200',
        default => 'bg-amber-100 text-amber-800 border border-amber-200',
    };
    $ticketStatusKey = fn ($s) => \Illuminate\Support\Facades\Lang::has('shms.mnt_status_' . $s) ? __('shms.mnt_status_' . $s) : ucfirst(str_replace('_', ' ', (string) $s));
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#0B1F3A]">{{ __('shms.nav_maintenance') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.mnt_open_tickets') }}: <strong class="font-mono text-slate-800">{{ $openTicketCount }}</strong> &bull; {{ __('shms.mnt_critical_open') }}: <strong class="font-mono {{ $criticalTicketCount > 0 ? 'text-red-700' : 'text-slate-800' }}">{{ $criticalTicketCount }}</strong></p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('requisitions.index') }}" class="px-3.5 py-2 min-h-[38px] inline-flex items-center rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                {{ __('shms.mnt_requisitions_retirement') }} &rarr;
            </a>
            <button type="button" onclick="openShmsDrawer('newTicketDrawer')" class="px-3.5 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                + {{ __('shms.mnt_report_damage') }}
            </button>
        </div>
    </div>

    {{-- Maintenance Tickets --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs space-y-3" aria-labelledby="mntTicketsHeading">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
            <h2 id="mntTicketsHeading" class="font-bold text-[#0B1F3A] text-sm uppercase tracking-wide">
                {{ __('shms.mnt_maintenance_tickets_evidence_trail') }}
            </h2>
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">{{ $tickets->count() }}</span>
        </div>

        <div class="space-y-3">
            @forelse($tickets as $t)
                @php $isClosed = $t->status === 'verified_closed'; @endphp
                <article class="p-4 rounded-xl border {{ $t->urgency === 'critical' && ! $isClosed ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} space-y-2.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono font-bold text-[#0B1F3A]">{{ $t->ticket_no }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $urgencyTone($t->urgency) }}">{{ __('shms.mnt_urgency_' . $t->urgency) }}</span>
                            <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase {{ $isClosed ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-teal-50 text-[#0F766E] border-teal-200' }}">{{ $ticketStatusKey($t->status) }}</span>
                        </div>
                        <span class="text-slate-500">{{ $t->centre?->name }} &bull; {{ $t->reporter?->name }} &bull; {{ $t->created_at?->format('d M Y') }}</span>
                    </div>

                    <div class="font-bold text-sm text-[#0B1F3A]">{{ $t->title }}</div>
                    <div class="text-slate-600">{{ $t->description }}</div>
                    @if($t->asset)
                        <div class="text-[11px] text-slate-500">{{ __('shms.mnt_asset_name') }}: <span class="font-mono">{{ $t->asset->asset_code }}</span> &bull; {{ $t->asset->name }}</div>
                    @endif
                    @if($isClosed && $t->resolved_at)
                        <div class="text-[11px] text-emerald-700 font-semibold">{{ __('shms.mnt_ticket_resolved_on', ['date' => $t->resolved_at->format('d M Y')]) }}</div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if($t->before_photo_path)
                            <button type="button" onclick="openMntPhoto(@js(route('files.maintenance.photo', [$t, 'before'])), @js($t->ticket_no . ' — ' . __('shms.mnt_before_photo')))"
                                    class="inline-flex items-center gap-2 pl-1 pr-2.5 py-1 min-h-[36px] rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[#0B1F3A] font-semibold cursor-pointer">
                                <img src="{{ route('files.maintenance.photo', [$t, 'before']) }}" alt="{{ __('shms.mnt_before_photo') }}" class="w-7 h-7 rounded object-cover" loading="lazy">
                                {{ __('shms.mnt_before_photo') }}
                            </button>
                        @endif
                        @if($t->after_photo_path)
                            <button type="button" onclick="openMntPhoto(@js(route('files.maintenance.photo', [$t, 'after'])), @js($t->ticket_no . ' — ' . __('shms.mnt_after_photo')))"
                                    class="inline-flex items-center gap-2 pl-1 pr-2.5 py-1 min-h-[36px] rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold cursor-pointer">
                                <img src="{{ route('files.maintenance.photo', [$t, 'after']) }}" alt="{{ __('shms.mnt_after_photo') }}" class="w-7 h-7 rounded object-cover" loading="lazy">
                                {{ __('shms.mnt_after_photo') }}
                            </button>
                        @endif
                        @foreach($t->requisitions as $req)
                            <a href="{{ route('requisitions.index') }}" class="px-2.5 py-1.5 rounded-lg bg-teal-50 text-[#0F766E] border border-teal-200 font-mono font-bold">
                                {{ __('shms.mnt_requisition_chip', ['no' => $req->req_no, 'status' => strtoupper($req->status)]) }}
                            </a>
                        @endforeach
                        @if(! $isClosed)
                            <a href="{{ route('requisitions.index', ['centre_id' => $t->centre_id, 'category' => 'maintenance', 'maintenance_ticket_id' => $t->id, 'title' => 'Repair: ' . $t->title, 'item_name' => $t->title]) }}"
                               class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                                + {{ __('shms.mnt_request_funds') }}
                            </a>
                            @if($canResolve)
                                <button type="button" onclick="openShmsDrawer('resolveTicketDrawer-{{ $t->id }}')" class="px-2.5 py-1.5 min-h-[36px] rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                                    &#10003; {{ __('shms.mnt_mark_fixed') }}
                                </button>
                            @endif
                        @endif
                    </div>
                </article>
            @empty
                <x-empty-state title="{{ __('shms.mnt_no_maintenance_tickets_reported_yet') }}" />
            @endforelse
        </div>
    </section>

    {{-- Assets Register --}}
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-xs space-y-3" aria-labelledby="mntAssetsHeading">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
            <div>
                <h2 id="mntAssetsHeading" class="font-bold text-[#0B1F3A] text-sm uppercase tracking-wide">{{ __('shms.mnt_registered_facility_assets') }}</h2>
                <p class="text-[11px] text-slate-500">{{ __('shms.mnt_asset_count', ['count' => $assets->total()]) }}</p>
            </div>
            @if($canAddAsset)
                <button type="button" onclick="openShmsDrawer('addAssetDrawer')" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0B1F3A] hover:bg-[#132D52] text-white text-xs font-bold cursor-pointer">
                    + {{ __('shms.mnt_add_asset') }}
                </button>
            @endif
        </div>

        <form method="GET" action="{{ route('maintenance.index') }}" class="grid gap-2 sm:grid-cols-12 items-end text-xs">
            <div class="sm:col-span-5">
                <label for="assetQ" class="block font-semibold text-slate-600 mb-1">{{ __('shms.mnt_asset_search') }}</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input id="assetQ" type="search" name="asset_q" value="{{ $assetSearch }}" placeholder="{{ __('shms.mnt_asset_search') }}" class="w-full pl-8 pr-3 py-2 min-h-[38px] rounded-lg border border-slate-300 bg-white">
                </div>
            </div>
            <div class="sm:col-span-3">
                <label for="assetCondition" class="block font-semibold text-slate-600 mb-1">{{ __('shms.mnt_asset_condition') }}</label>
                <select id="assetCondition" name="asset_condition" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[38px] bg-white">
                    <option value="">{{ __('shms.mnt_all_conditions') }}</option>
                    @foreach(['good', 'needs_repair', 'out_of_service'] as $cond)
                        <option value="{{ $cond }}" @selected($assetCondition === $cond)>{{ __('shms.mnt_condition_' . $cond) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="assetCentre" class="block font-semibold text-slate-600 mb-1">{{ __('shms.centre') }}</label>
                <select id="assetCentre" name="asset_centre" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[38px] bg-white">
                    <option value="">{{ __('shms.mnt_all_centres') }}</option>
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($assetCentre === $c->id)>{{ $c->code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="px-3 py-2 min-h-[38px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.mnt_filter_assets') }}</button>
                @if($assetSearch !== '' || $assetCondition !== '' || $assetCentre)
                    <a href="{{ route('maintenance.index') }}" class="px-2 py-2 min-h-[38px] inline-flex items-center text-slate-600 underline font-semibold">{{ __('shms.clear') }}</a>
                @endif
            </div>
        </form>

        @if($assets->isEmpty())
            <x-empty-state title="{{ __('shms.mnt_no_assets_found') }}" />
        @else
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2 text-xs">
                @foreach($assets as $a)
                    <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70 space-y-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-[#0B1F3A] truncate" title="{{ $a->name }}">{{ $a->name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $a->asset_code }} &bull; {{ $a->centre?->name }}</div>
                            </div>
                            <span class="shrink-0 px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $conditionTone($a->condition_status) }}">
                                {{ __('shms.mnt_condition_' . $a->condition_status) }}
                            </span>
                        </div>
                        <span class="inline-block px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-semibold text-slate-600">{{ __('shms.mnt_cat_' . $a->category) }}</span>
                    </div>
                @endforeach
            </div>
            @if($assets->hasPages())
                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span class="text-slate-500">{{ __('shms.showing') }} {{ $assets->firstItem() }}–{{ $assets->lastItem() }} {{ __('shms.set_of') }} {{ $assets->total() }}</span>
                    {{ $assets->links() }}
                </div>
            @endif
        @endif
    </section>
</div>

{{-- Per-ticket resolve drawers --}}
@if($canResolve)
    @foreach($tickets as $t)
        @continue($t->status === 'verified_closed')
        <div id="resolveTicketDrawer-{{ $t->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="resolveTicketDrawer-{{ $t->id }}-title">
            <div onclick="closeShmsDrawer('resolveTicketDrawer-{{ $t->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                    <h2 id="resolveTicketDrawer-{{ $t->id }}-title" class="text-sm font-bold text-slate-900">{{ __('shms.mnt_mark_fixed') }} — {{ $t->ticket_no }}</h2>
                    <button type="button" onclick="closeShmsDrawer('resolveTicketDrawer-{{ $t->id }}')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 shrink-0 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('maintenance.tickets.resolve', $t) }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs"
                      data-confirm="{{ __('shms.mnt_resolve_confirm_msg', ['no' => $t->ticket_no]) }}"
                      data-confirm-title="{{ __('shms.mnt_resolve_confirm_title') }}"
                      data-confirm-label="{{ __('shms.mnt_mark_fixed') }}"
                      data-confirm-variant="primary">
                    @csrf
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="font-bold text-slate-900">{{ $t->title }}</div>
                        <div class="text-[11px] text-slate-500">{{ $t->centre?->name }} &bull; {{ $t->ticket_no }}</div>
                    </div>
                    <p class="text-[11px] text-slate-600">{{ __('shms.mnt_resolve_hint') }}</p>
                    <div>
                        <label for="afterPhoto-{{ $t->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_after_photo_optional') }}</label>
                        <input id="afterPhoto-{{ $t->id }}" type="file" name="after_photo" accept=".jpg,.jpeg,.png" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold" onchange="previewMntPhoto(this, 'afterPhotoPreview-{{ $t->id }}')">
                        <img id="afterPhotoPreview-{{ $t->id }}" alt="{{ __('shms.mnt_after_photo') }}" class="hidden mt-2 max-h-40 rounded-lg border border-slate-200 object-contain">
                    </div>
                    <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('resolveTicketDrawer-{{ $t->id }}')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                        <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">{{ __('shms.mnt_mark_fixed') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif

{{-- New ticket drawer --}}
<div id="newTicketDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="newTicketDrawer-title">
    <div onclick="closeShmsDrawer('newTicketDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <h2 id="newTicketDrawer-title" class="text-sm font-bold text-[#0B1F3A]">{{ __('shms.mnt_log_facility_damage_maintenance_tick') }}</h2>
            <button type="button" onclick="closeShmsDrawer('newTicketDrawer')" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('maintenance.tickets.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <label for="ticketCentre" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.centre') }} *</label>
                <select id="ticketCentre" name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm bg-white">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ticketAsset" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_facility_asset_optional') }}</label>
                <select id="ticketAsset" name="asset_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm bg-white">
                    <option value="">{{ __('shms.mnt_general_building_unlisted') }}</option>
                    @foreach($allAssets as $asset)
                        <option value="{{ $asset->id }}">[{{ $asset->asset_code }}] {{ $asset->name }} ({{ $asset->centre?->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ticketTitle" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_issue_title') }}</label>
                <input id="ticketTitle" type="text" name="title" required placeholder="{{ __('shms.mnt_e_g_main_gate_hinge_broken') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm">
            </div>
            <div>
                <label for="ticketDescription" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_detailed_description') }}</label>
                <textarea id="ticketDescription" name="description" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="ticketUrgency" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_urgency') }}</label>
                    <select id="ticketUrgency" name="urgency" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm bg-white">
                        <option value="low">{{ __('shms.mnt_urgency_low') }}</option>
                        <option value="medium" selected>{{ __('shms.mnt_urgency_medium') }}</option>
                        <option value="critical">{{ __('shms.mnt_urgency_critical') }}</option>
                    </select>
                </div>
                <div>
                    <label for="ticketCost" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_est_cost_auto_req') }}</label>
                    <input id="ticketCost" type="number" name="estimated_cost" min="0" step="1000" placeholder="85000" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm font-mono">
                </div>
            </div>
            <div>
                <label for="ticketPhoto" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_before_repair_photo_proof_of_damage') }}</label>
                <input id="ticketPhoto" type="file" name="before_photo" accept=".jpg,.jpeg,.png" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold" onchange="previewMntPhoto(this, 'ticketPhotoPreview')">
                <img id="ticketPhotoPreview" alt="{{ __('shms.mnt_before_photo') }}" class="hidden mt-2 max-h-40 rounded-lg border border-slate-200 object-contain">
            </div>
            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newTicketDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0B1F3A] hover:bg-[#132D52] text-white font-semibold cursor-pointer">
                    {{ __('shms.mnt_submit_maintenance_ticket') }}
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Add Asset drawer --}}
@if($canAddAsset)
    <div id="addAssetDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addAssetDrawer-title">
        <div onclick="closeShmsDrawer('addAssetDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                <h2 id="addAssetDrawer-title" class="text-sm font-bold text-[#0B1F3A]">{{ __('shms.mnt_add_asset_title') }}</h2>
                <button type="button" onclick="closeShmsDrawer('addAssetDrawer')" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <form method="POST" action="{{ route('maintenance.assets.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label for="assetCentreSelect" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.centre') }} *</label>
                    <select id="assetCentreSelect" name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assetName" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_asset_name') }}</label>
                    <input id="assetName" type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm">
                </div>
                <div>
                    <label for="assetCategory" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_asset_category') }}</label>
                    <select id="assetCategory" name="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm bg-white">
                        @foreach(['gate_security', 'plumbing', 'electrical', 'furniture', 'kitchen_equip', 'medical', 'vehicle'] as $cat)
                            <option value="{{ $cat }}">{{ __('shms.mnt_cat_' . $cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assetConditionSelect" class="block text-xs font-semibold text-slate-600 mb-1">{{ __('shms.mnt_asset_condition') }}</label>
                    <select id="assetConditionSelect" name="condition_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] text-sm bg-white">
                        @foreach(['good', 'needs_repair', 'out_of_service'] as $cond)
                            <option value="{{ $cond }}">{{ __('shms.mnt_condition_' . $cond) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('addAssetDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0B1F3A] hover:bg-[#132D52] text-white font-bold cursor-pointer">+ {{ __('shms.mnt_add_asset') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Photo preview modal --}}
<div id="mntPhotoModal" class="fixed inset-0 z-[75] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="mntPhotoModalTitle">
    <div class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm" aria-hidden="true" onclick="closeMntPhoto()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="pointer-events-auto bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between gap-3">
                <h3 id="mntPhotoModalTitle" class="text-sm font-bold text-slate-900 truncate">{{ __('shms.mnt_photo_preview') }}</h3>
                <button type="button" onclick="closeMntPhoto()" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
            </div>
            <div class="p-4 bg-slate-50">
                <img id="mntPhotoModalImg" src="" alt="" class="max-h-[70vh] w-full object-contain rounded-lg">
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function previewMntPhoto(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!preview || !input.files || !input.files[0]) {
        if (preview) preview.classList.add('hidden');
        return;
    }
    const reader = new FileReader();
    reader.onload = function (e) {
        preview.src = e.target.result;
        preview.classList.remove('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}

function openMntPhoto(src, title) {
    const modal = document.getElementById('mntPhotoModal');
    const img = document.getElementById('mntPhotoModalImg');
    const heading = document.getElementById('mntPhotoModalTitle');
    if (!modal || !img) return;
    img.src = src;
    img.alt = title || @json(__('shms.mnt_photo_preview'));
    if (heading) heading.textContent = title || @json(__('shms.mnt_photo_preview'));
    modal.classList.remove('hidden');
    modal.querySelector('button')?.focus();
}

function closeMntPhoto() {
    const modal = document.getElementById('mntPhotoModal');
    if (modal) modal.classList.add('hidden');
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMntPhoto();
});
</script>
@endpush
