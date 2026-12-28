@extends('layouts.app')

@section('title', __('shms.nav_maintenance') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canAddAsset = auth()->user()->hasPermission('admissions.manage');
    $canResolve = auth()->user()->hasPermission('operations.override');
    $activeTab = in_array(request('tab'), ['tickets', 'assets'], true)
        ? request('tab')
        : (($assetSearch !== '' || $assetCondition !== '' || $assetCentre) ? 'assets' : 'tickets');

    $assetsRepairCount = $allAssets->where('condition_status', 'needs_repair')->count();
    $urgencyTone = fn ($u) => match ($u) {
        'critical' => 'bg-[#DC2626] text-white',
        'medium' => 'bg-amber-100 text-amber-800 border border-amber-200',
        default => 'bg-slate-100 text-slate-700 border border-slate-200',
    };
    $conditionTone = fn ($c) => match ($c) {
        'good' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
        'needs_repair' => 'bg-red-100 text-[#DC2626] border border-red-200',
        default => 'bg-amber-100 text-amber-800 border border-amber-200',
    };
    $ticketStatusKey = fn ($s) => \Illuminate\Support\Facades\Lang::has('shms.mnt_status_' . $s)
        ? __('shms.mnt_status_' . $s)
        : ucfirst(str_replace('_', ' ', (string) $s));
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-16 lg:pb-6">
    {{-- Compact ERP Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap">
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">{{ __('shms.nav_maintenance') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">{{ $tickets->count() }} {{ $sw ? 'Tiketi' : 'Tickets' }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('requisitions.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold hover:bg-slate-50">
                {{ __('shms.mnt_requisitions_retirement') }} &rarr;
            </a>
            @if($canAddAsset)
                <button type="button" onclick="openMntModal('addAssetModal')" class="px-3 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">
                    + {{ __('shms.mnt_add_asset') }}
                </button>
            @endif
            <button type="button" onclick="openMntModal('newTicketModal')" class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                + {{ __('shms.mnt_report_damage') }}
            </button>
        </div>
    </div>

    {{-- 4 Actionable KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('maintenance.index', ['tab' => 'tickets']) }}"
           class="bg-white border {{ $activeTab === 'tickets' ? 'border-[#0F172A] ring-1 ring-[#0F172A]/10' : 'border-slate-200 hover:border-slate-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ __('shms.mnt_open_tickets') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $openTicketCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $tickets->count() }} {{ $sw ? 'jumla' : 'total' }}</span>
            </div>
        </a>

        <a href="{{ route('maintenance.index', ['tab' => 'tickets']) }}"
           class="bg-white border {{ $criticalTicketCount > 0 ? 'border-red-300 bg-red-50/20' : 'border-slate-200' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $criticalTicketCount > 0 ? 'text-[#DC2626]' : 'text-slate-500' }}">{{ __('shms.mnt_critical_open') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $criticalTicketCount > 0 ? 'text-[#DC2626]' : 'text-emerald-600' }}">{{ $criticalTicketCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $criticalTicketCount > 0 ? ($sw ? 'Dharura' : 'Urgent') : ($sw ? 'Sawa' : 'Clear') }}</span>
            </div>
        </a>

        <a href="{{ route('maintenance.index', ['tab' => 'assets', 'asset_condition' => 'needs_repair']) }}"
           class="bg-white border {{ $assetsRepairCount > 0 ? 'border-amber-300' : 'border-slate-200' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $assetsRepairCount > 0 ? 'text-[#D97706]' : 'text-slate-500' }}">{{ $sw ? 'Vifaa Vibovu' : 'Needs Repair' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $assetsRepairCount > 0 ? 'text-[#D97706]' : 'text-[#0D9488]' }}">{{ $assetsRepairCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $sw ? 'Vifaa' : 'Assets' }}</span>
            </div>
        </a>

        <a href="{{ route('maintenance.index', ['tab' => 'assets']) }}"
           class="bg-white border {{ $activeTab === 'assets' ? 'border-[#0D9488] ring-1 ring-[#0D9488]/20' : 'border-slate-200 hover:border-teal-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0D9488]">{{ $sw ? 'Jumla ya Vifaa' : 'Total Assets' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $allAssets->count() }}</span>
                <span class="text-[11px] text-slate-500">{{ $accessibleCentres->count() }} {{ __('shms.active_centres') }}</span>
            </div>
        </a>
    </div>

    {{-- Clean 2-Tab Workspace: Maintenance Tickets | Facility Assets --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1">
                <a href="{{ route('maintenance.index', ['tab' => 'tickets']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'tickets' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ __('shms.mnt_maintenance_tickets_evidence_trail') }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full font-mono text-[10px] {{ $activeTab === 'tickets' ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-600' }}">{{ $tickets->count() }}</span>
                </a>
                <a href="{{ route('maintenance.index', ['tab' => 'assets']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'assets' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ __('shms.mnt_registered_facility_assets') }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full font-mono text-[10px] {{ $activeTab === 'assets' ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-600' }}">{{ $allAssets->count() }}</span>
                </a>
            </div>
        </div>

        @if($activeTab === 'tickets')
            <div class="p-4 space-y-3">
                @forelse($tickets as $t)
                    @php $isClosed = $t->status === 'verified_closed'; @endphp
                    <article class="p-4 rounded-xl border {{ $t->urgency === 'critical' && ! $isClosed ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} space-y-2 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono font-bold text-[#0F172A]">{{ $t->ticket_no }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $urgencyTone($t->urgency) }}">{{ __('shms.mnt_urgency_' . $t->urgency) }}</span>
                                <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase {{ $isClosed ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-teal-50 text-[#0F766E] border-teal-200' }}">{{ $ticketStatusKey($t->status) }}</span>
                            </div>
                            <span class="text-slate-500">{{ $t->centre?->name }} &bull; {{ $t->reporter?->name }} &bull; {{ $t->created_at?->format('d M Y') }}</span>
                        </div>

                        <div class="font-bold text-sm text-[#0F172A]">{{ $t->title }}</div>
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
                                        class="inline-flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[#0F172A] font-semibold cursor-pointer">
                                    <img src="{{ route('files.maintenance.photo', [$t, 'before']) }}" alt="{{ __('shms.mnt_before_photo') }}" class="w-6 h-6 rounded object-cover" loading="lazy">
                                    {{ __('shms.mnt_before_photo') }}
                                </button>
                            @endif
                            @if($t->after_photo_path)
                                <button type="button" onclick="openMntPhoto(@js(route('files.maintenance.photo', [$t, 'after'])), @js($t->ticket_no . ' — ' . __('shms.mnt_after_photo')))"
                                        class="inline-flex items-center gap-2 pl-1 pr-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold cursor-pointer">
                                    <img src="{{ route('files.maintenance.photo', [$t, 'after']) }}" alt="{{ __('shms.mnt_after_photo') }}" class="w-6 h-6 rounded object-cover" loading="lazy">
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
                                   class="px-3 py-1.5 inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                                    + {{ __('shms.mnt_request_funds') }}
                                </a>
                                @if($canResolve)
                                    <button type="button"
                                            onclick="openResolveModal(@js(route('maintenance.tickets.resolve', $t)), @js($t->ticket_no), @js($t->title), @js($t->centre?->name ?? ''))"
                                            class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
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
        @else
            {{-- TAB 2: FACILITY ASSETS --}}
            <div class="p-4 space-y-4">
                <form method="GET" action="{{ route('maintenance.index') }}" class="grid gap-2 sm:grid-cols-12 items-end text-xs">
                    <input type="hidden" name="tab" value="assets">
                    <div class="sm:col-span-5">
                        <label for="assetQ" class="block font-semibold text-slate-600 mb-1">{{ __('shms.mnt_asset_search') }}</label>
                        <input id="assetQ" type="search" name="asset_q" value="{{ $assetSearch }}" placeholder="{{ __('shms.mnt_asset_search') }}"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="assetCondition" class="block font-semibold text-slate-600 mb-1">{{ __('shms.mnt_asset_condition') }}</label>
                        <select id="assetCondition" name="asset_condition" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="">{{ __('shms.mnt_all_conditions') }}</option>
                            @foreach(['good', 'needs_repair', 'out_of_service'] as $cond)
                                <option value="{{ $cond }}" @selected($assetCondition === $cond)>{{ __('shms.mnt_condition_' . $cond) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="assetCentre" class="block font-semibold text-slate-600 mb-1">{{ __('shms.centre') }}</label>
                        <select id="assetCentre" name="asset_centre" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                            <option value="">{{ __('shms.mnt_all_centres') }}</option>
                            @foreach($accessibleCentres as $c)
                                <option value="{{ $c->id }}" @selected($assetCentre === $c->id)>{{ $c->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-2">
                        <button type="submit" class="px-3.5 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
                        @if($assetSearch !== '' || $assetCondition !== '' || $assetCentre)
                            <a href="{{ route('maintenance.index', ['tab' => 'assets']) }}" class="px-2 py-2 text-slate-600 underline font-semibold">{{ __('shms.clear') }}</a>
                        @endif
                    </div>
                </form>

                <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2.5 text-xs">
                    @forelse($assets as $a)
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-bold text-[#0F172A] truncate" title="{{ $a->name }}">{{ $a->name }}</div>
                                    <div class="text-[11px] font-mono text-slate-500">{{ $a->asset_code }} &bull; {{ $a->centre?->name }}</div>
                                </div>
                                <span class="shrink-0 px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $conditionTone($a->condition_status) }}">{{ __('shms.mnt_condition_' . $a->condition_status) }}</span>
                            </div>
                            <span class="inline-block px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-semibold text-slate-600">{{ __('shms.mnt_cat_' . $a->category) }}</span>
                        </div>
                    @empty
                        <div class="sm:col-span-2 xl:col-span-3">
                            <x-empty-state title="{{ __('shms.no_data') }}" />
                        </div>
                    @endforelse
                </div>

                @if($assets->hasPages())
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500">{{ __('shms.showing') }} {{ $assets->firstItem() }}-{{ $assets->lastItem() }} {{ __('shms.set_of') }} {{ $assets->total() }}</span>
                        {{ $assets->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- Centered Pop-Up Modal: New Maintenance Ticket --}}
<div id="newTicketModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="newTicketModalTitle">
    <div onclick="closeMntModal('newTicketModal')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
    <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
        <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between gap-3">
            <h2 id="newTicketModalTitle" class="text-sm font-extrabold">{{ __('shms.mnt_report_damage') }}</h2>
            <button type="button" onclick="closeMntModal('newTicketModal')" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">&times;</button>
        </div>
        <form method="POST" action="{{ route('maintenance.tickets.store') }}" enctype="multipart/form-data" class="overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label for="ticketCentre" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select id="ticketCentre" name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ticketUrgency" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_urgency') }} *</label>
                    <select id="ticketUrgency" name="urgency" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="low">{{ __('shms.mnt_urgency_low') }}</option>
                        <option value="medium" selected>{{ __('shms.mnt_urgency_medium') }}</option>
                        <option value="critical">{{ __('shms.mnt_urgency_critical') }}</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="ticketAsset" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_facility_asset_optional') }}</label>
                <select id="ticketAsset" name="asset_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="">{{ __('shms.mnt_general_building_unlisted') }}</option>
                    @foreach($allAssets as $asset)
                        <option value="{{ $asset->id }}">[{{ $asset->asset_code }}] {{ $asset->name }} ({{ $asset->centre?->code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ticketTitle" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_issue_title') }} *</label>
                <input id="ticketTitle" type="text" name="title" required placeholder="{{ __('shms.mnt_e_g_main_gate_hinge_broken') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label for="ticketDescription" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_detailed_description') }} *</label>
                <textarea id="ticketDescription" name="description" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div>
                <label for="ticketPhoto" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_before_photo') }}</label>
                <input id="ticketPhoto" type="file" name="before_photo" accept=".jpg,.jpeg,.png" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold">
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeMntModal('newTicketModal')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.submit') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Centered Pop-Up Modal: Add Facility Asset --}}
@if($canAddAsset)
<div id="addAssetModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="addAssetModalTitle">
    <div onclick="closeMntModal('addAssetModal')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
    <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between gap-3">
            <h2 id="addAssetModalTitle" class="text-sm font-extrabold">{{ __('shms.mnt_add_asset') }}</h2>
            <button type="button" onclick="closeMntModal('addAssetModal')" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">&times;</button>
        </div>
        <form method="POST" action="{{ route('maintenance.assets.store') }}" class="p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <label for="assetCentreNew" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                <select id="assetCentreNew" name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="assetNameNew" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_asset_name') }} *</label>
                <input id="assetNameNew" type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="assetCatNew" class="block font-semibold text-slate-700 mb-1">{{ __('shms.category') }} *</label>
                    <select id="assetCatNew" name="category" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach(['gate_security', 'plumbing', 'electrical', 'furniture', 'kitchen_equip', 'medical', 'vehicle'] as $cat)
                            <option value="{{ $cat }}">{{ __('shms.mnt_cat_' . $cat) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assetCondNew" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_asset_condition') }} *</label>
                    <select id="assetCondNew" name="condition_status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach(['good', 'needs_repair', 'out_of_service'] as $cond)
                            <option value="{{ $cond }}">{{ __('shms.mnt_condition_' . $cond) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeMntModal('addAssetModal')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Reusable Centered Pop-Up Modal: Resolve Ticket (1 modal for all rows!) --}}
@if($canResolve)
<div id="resolveTicketModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="resolveTicketModalTitle">
    <div onclick="closeMntModal('resolveTicketModal')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
    <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between gap-3">
            <h2 id="resolveTicketModalTitle" class="text-sm font-extrabold">{{ __('shms.mnt_mark_fixed') }}</h2>
            <button type="button" onclick="closeMntModal('resolveTicketModal')" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">&times;</button>
        </div>
        <form id="resolveTicketForm" method="POST" action="" enctype="multipart/form-data" class="p-5 space-y-3.5 text-xs">
            @csrf
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                <div id="resolveTicketSummaryTitle" class="font-bold text-[#0F172A]"></div>
                <div id="resolveTicketSummaryMeta" class="text-[11px] text-slate-500 font-mono mt-0.5"></div>
            </div>
            <div>
                <label for="resolveAfterPhoto" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mnt_after_photo_optional') }}</label>
                <input id="resolveAfterPhoto" type="file" name="after_photo" accept=".jpg,.jpeg,.png" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slate-100 file:font-semibold">
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeMntModal('resolveTicketModal')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">{{ __('shms.mnt_mark_fixed') }}</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Photo Preview Modal --}}
<div id="mntPhotoModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div onclick="closeMntModal('mntPhotoModal')" class="fixed inset-0 bg-slate-900/75"></div>
    <div class="relative max-w-2xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl">
        <div class="px-4 py-3 bg-[#0F172A] text-white flex items-center justify-between">
            <span id="mntPhotoTitle" class="text-xs font-bold"></span>
            <button type="button" onclick="closeMntModal('mntPhotoModal')" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer">&times;</button>
        </div>
        <div class="p-4 flex justify-center bg-slate-50">
            <img id="mntPhotoImg" src="" alt="Maintenance Evidence" class="max-h-[70vh] rounded-lg object-contain">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openMntModal(id) {
    document.getElementById(id)?.classList.remove('hidden');
}
function closeMntModal(id) {
    document.getElementById(id)?.classList.add('hidden');
}
function openResolveModal(actionUrl, ticketNo, title, centreName) {
    const form = document.getElementById('resolveTicketForm');
    if (form) form.action = actionUrl;
    const tEl = document.getElementById('resolveTicketSummaryTitle');
    if (tEl) tEl.textContent = title;
    const mEl = document.getElementById('resolveTicketSummaryMeta');
    if (mEl) mEl.textContent = ticketNo + (centreName ? ' · ' + centreName : '');
    openMntModal('resolveTicketModal');
}
function openMntPhoto(url, title) {
    const img = document.getElementById('mntPhotoImg');
    const lbl = document.getElementById('mntPhotoTitle');
    if (img) img.src = url;
    if (lbl) lbl.textContent = title;
    openMntModal('mntPhotoModal');
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        ['newTicketModal', 'addAssetModal', 'resolveTicketModal', 'mntPhotoModal'].forEach(closeMntModal);
    }
});
</script>
@endpush
