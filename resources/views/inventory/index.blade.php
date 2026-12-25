@extends('layouts.app')

@section('title', __('shms.nav_inventory') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $catLabels = [
        'all' => __('shms.inv_all_stores'),
        'kitchen_food' => __('shms.inv_kitchen_food'),
        'pharmacy_medical' => __('shms.inv_pharmacy_medical'),
        'housekeeping_supplies' => __('shms.inv_housekeeping'),
        'maintenance_spares' => __('shms.inv_maintenance_spares'),
    ];
    $catTones = [
        'kitchen_food' => 'amber',
        'pharmacy_medical' => 'emerald',
        'housekeeping_supplies' => 'slate',
        'maintenance_spares' => 'violet',
    ];
    $movementLabels = [
        'purchase_in' => __('shms.inv_mv_purchase_in'),
        'donation_in' => __('shms.inv_mv_donation_in'),
        'hq_transfer_in' => __('shms.inv_mv_hq_transfer_in'),
        'meal_issue_out' => __('shms.inv_mv_meal_issue_out'),
        'clinical_issue_out' => __('shms.inv_mv_clinical_issue_out'),
        'housekeeping_out' => __('shms.inv_mv_housekeeping_out'),
        'expired_writeoff' => __('shms.inv_mv_expired_writeoff'),
    ];
    $movementLabel = fn ($type) => $movementLabels[$type] ?? ucfirst(str_replace('_', ' ', (string) $type));
    $scopedExpiring = $expiringBatches->filter(function ($eb) use ($allowedCategories, $category) {
        $itemCat = $eb->item?->store_category;
        if (! $itemCat || ! in_array($itemCat, $allowedCategories, true)) {
            return false;
        }
        return $category === 'all' || $itemCat === $category;
    });
    $lowCount = $items->filter(fn ($i) => $i->current_stock <= $i->reorder_level)->count();
    $sortAsc = $dir === 'asc';
    $sortUrl = fn ($column) => route('inventory.index', array_merge(request()->except('page', 'sort', 'dir'), [
        'category' => $category,
        'low_stock' => $lowStockOnly ? '1' : '',
        'q' => $search,
        'sort' => $column,
        'dir' => ($sort === $column && $sortAsc) ? 'desc' : 'asc',
    ]));
    $isSorted = fn ($column) => $sort === $column;
@endphp

<div class="space-y-4">
    {{-- Page header: counts + low-stock + expiring badges --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_inventory') }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs font-semibold">
                {{ $items->total() }} {{ __('shms.inv_items') }}
            </span>
            @if($lowCount > 0)
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-mono text-xs font-bold">
                    &#9888; {{ $lowCount }} {{ __('shms.inv_low') }}
                </span>
            @endif
            @if($expiringCount > 0)
                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-mono text-xs font-bold">
                    &#9888; {{ $expiringCount }} {{ __('shms.inv_expiring_soon') }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
            @if(auth()->user()->hasPermission('finance.billing') && $items->where('current_stock', '>', 0)->isNotEmpty())
                <button type="button" onclick="openShmsDrawer('transferStockDrawer')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold cursor-pointer">
                    {{ __('shms.inv_transfer_stock') }}
                </button>
            @endif
            <button type="button" onclick="openShmsDrawer('newItemDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                + {{ __('shms.inv_new_item') }}
            </button>
        </div>
    </div>

    {{-- Unified toolbar: search + category chips + low-stock filter + per-page --}}
    <form method="GET" action="{{ route('inventory.index') }}" class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs mb-2">
        <input type="hidden" name="category" value="{{ $category }}">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        @if($lowStockOnly) <input type="hidden" name="low_stock" value="1"> @endif

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
            {{-- Search --}}
            <div class="sm:col-span-5 relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('shms.inv_filter_item_or_sku') }}"
                       class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-200 bg-slate-50 text-[12px] focus:ring-2 focus:ring-[#0D9488] outline-none">
            </div>

            {{-- Category chips (horizontal scroll mobile) --}}
            <div class="sm:col-span-4">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.stage') }}</label>
                <div class="flex gap-1 overflow-x-auto pb-1">
                    @if(count($allowedCategories) > 1)
                        <a href="{{ route('inventory.index', array_merge(request()->except('page'), ['category' => 'all'])) }}"
                           class="px-2 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap border transition {{ $category === 'all' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }} shrink-0">
                            {{ $catLabels['all'] }}
                        </a>
                    @endif
                    @foreach($allowedCategories as $cat)
                        <a href="{{ route('inventory.index', array_merge(request()->except('page'), ['category' => $cat])) }}"
                           class="px-2 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap border transition {{ $category === $cat ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }} shrink-0">
                            {{ $catLabels[$cat] ?? ucfirst(str_replace('_', ' ', $cat)) }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Low-stock only + per page --}}
            <div class="sm:col-span-3 self-end sm:flex sm:items-end sm:justify-end gap-2">
                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-600 cursor-pointer">
                    <input type="checkbox" name="low_stock" value="1" @checked($lowStockOnly)
                           class="rounded text-[#0D9488] focus:ring-2 focus:ring-[#0D9488]">
                    <span>{{ __('shms.inv_low_stock_only') }}</span>
                </label>

                <select name="__per_page" onchange="this.form.submit()" class="rounded-md border border-slate-200 px-2.5 py-1.5 text-[11px] bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-[#0D9488]">
                    @foreach([25 => 25, 50 => 50, 100 => 100] as $size => $lbl)
                        <option value="{{ $size }}" @selected($items->perPage() == $size)>{{ $lbl }} {{ __('shms.page_size') }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="page" value="1">

                @if($search !== '' || $category !== 'all' || $lowStockOnly)
                    <a href="{{ route('inventory.index', ['sort' => $sort, 'dir' => $dir]) }}"
                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] font-semibold text-slate-500 hover:text-slate-800 shrink-0">
                        {{ __('shms.inv_clear') }}
                    </a>
                @endif

                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-[11px] font-semibold cursor-pointer shrink-0">
                    {{ __('shms.filter') }}
                </button>
            </div>
        </div>
    </form>

    {{-- Expiry alert banner (scoped to relevant store category) --}}
    @if($scopedExpiring->isNotEmpty())
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 space-y-2 text-xs mb-2">
            <div class="font-bold text-rose-900 flex items-center gap-2">
                <span>&#9888;</span>
                <span>{{ __('shms.inv_expiry_monitor_dispensing_lock') }} ({{ $scopedExpiring->count() }})</span>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach($scopedExpiring as $eb)
                    @php $expired = $eb->is_expired_locked || ($eb->expiry_date && $eb->expiry_date->isPast()); @endphp
                    <div class="p-2.5 rounded-lg bg-white border {{ $expired ? 'border-rose-300' : 'border-amber-200' }} flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">{{ $eb->item?->item_name }}</div>
                            <div class="font-mono text-[11px] text-slate-500">{{ $eb->batch_no }} &bull; {{ __('shms.inv_exp') }} {{ $eb->expiry_date?->format('d M Y') }} &bull; {{ number_format($eb->qty_remaining, 1) }}</div>
                        </div>
                        @if($expired && $eb->item)
                            <form method="POST" action="{{ route('inventory.movements.store', $eb->item) }}" class="shrink-0">
                                @csrf
                                <input type="hidden" name="movement_type" value="expired_writeoff">
                                <input type="hidden" name="quantity" value="{{ min((float)$eb->qty_remaining, (float)$eb->item->current_stock) }}">
                                <input type="hidden" name="note" value="Expired batch write-off ({{ $eb->batch_no }})">
                                <button type="submit" class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-bold text-[10px] cursor-pointer">{{ __('shms.inv_write_off') }}</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Stock Register Table (sticky header, pagination, semantic badges) --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto relative">
            <table class="w-full text-[11px] text-left">
                <caption class="sr-only">{{ __('shms.inv_stock_register') }}</caption>
                <thead class="sticky top-0 z-20 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th scope="col" aria-sort="{{ $isSorted('item_name') ? ($sortAsc ? 'ascending' : 'descending') : 'none' }}" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider cursor-pointer hover:bg-slate-100" onclick="location.href='{{ $sortUrl('item_name') }}'">
                            {{ __('shms.inv_item_sku') }} {{ $isSorted('item_name') ? ($sortAsc ? '&#8593;' : '&#8595;') : '' }}
                        </th>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.inv_centre_store') }}</th>
                        <th scope="col" aria-sort="{{ $isSorted('current_stock') ? ($sortAsc ? 'ascending' : 'descending') : 'none' }}" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-right cursor-pointer hover:bg-slate-100" onclick="location.href='{{ $sortUrl('current_stock') }}'">
                            {{ __('shms.inv_stock') }} {{ $isSorted('current_stock') ? ($sortAsc ? '&#8593;' : '&#8595;') : '' }}
                        </th>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-right">{{ __('shms.inv_min') }}</th>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-right">{{ __('shms.inv_value_tzs') }}</th>
                        <th scope="col" class="py-3 px-4 font-semibold text-slate-500 uppercase tracking-wider text-right">{{ __('shms.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50/50">
                    @forelse($items as $item)
                        @php
                            $isLow = $item->current_stock <= $item->reorder_level;
                            $defaultOut = match($item->store_category) {
                                'kitchen_food' => 'meal_issue_out',
                                'pharmacy_medical' => 'clinical_issue_out',
                                default => 'housekeeping_out',
                            };
                            $reqCat = match($item->store_category) {
                                'kitchen_food' => 'kitchen_food',
                                'pharmacy_medical' => 'medical_pharmacy',
                                'maintenance_spares' => 'maintenance',
                                default => 'operations',
                            };
                            $catTone = $catTones[$item->store_category] ?? 'slate';
                        @endphp
                        <tr data-search="{{ strtolower($item->sku . ' ' . $item->item_name . ' ' . ($item->centre?->code ?? '')) }}"
                            class="inv-item-row group hover:bg-slate-50/60 {{ $isLow ? 'bg-amber-50/30' : '' }} border-b border-slate-50/50">
                            <td class="py-3 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <div class="font-bold text-slate-900 truncate max-w-[150px]">{{ $item->item_name }}</div>
                                    @if($isLow)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase shrink-0">{{ __('shms.inv_low') }}</span>
                                    @endif
                                    <div class="font-mono text-[10px] text-slate-400 truncate max-w-[140px]">
                                        {{ $item->sku }}
                                        @if($item->batches->where('qty_remaining', '>', 0)->isNotEmpty())
                                            &bull; {{ $item->batches->where('qty_remaining', '>', 0)->count() }} {{ __('shms.inv_batches') }}
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-700 truncate max-w-[120px]">{{ $item->centre?->code ?? 'HQ' }}</div>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-{{ $catTone }}-50 text-{{ $catTone }}-700 text-[10px] font-bold border border-{{ $catTone }}-200">
                                    {{ $catLabels[$item->store_category] ?? str_replace('_', ' ', $item->store_category) }}
                                </span>
                            </td>

                            <td class="py-3 px-4 text-right font-mono whitespace-nowrap">
                                <div class="font-bold {{ $isLow ? 'text-amber-700' : 'text-[#0F766E]' }}">
                                    {{ number_format($item->current_stock, 1) }} {{ $item->unit }}
                                </div>
                            </td>

                            <td class="py-3 px-4 text-right font-mono text-slate-500 whitespace-nowrap">
                                {{ number_format($item->reorder_level, 1) }} {{ $item->unit }}
                            </td>

                            <td class="py-3 px-4 text-right font-mono font-semibold text-slate-700 whitespace-nowrap">
                                {{ number_format($item->current_stock * $item->unit_avg_cost) }}
                            </td>

                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            onclick="openStockMoveDrawer('{{ route('inventory.movements.store', $item) }}', '{{ addslashes($item->item_name) }}', '{{ $defaultOut }}')"
                                            class="px-2.5 py-1 rounded bg-[#0D9488]/10 border border-[#0D9488]/30 text-[#0D9488] font-semibold hover:bg-[#0D9488] hover:text-white transition shrink-0">
                                        - {{ __('shms.inv_issue') }}
                                    </button>
                                    <button type="button"
                                            onclick="openStockMoveDrawer('{{ route('inventory.movements.store', $item) }}', '{{ addslashes($item->item_name) }}', 'purchase_in')"
                                            class="px-2.5 py-1 rounded border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-50 transition shrink-0">
                                        + {{ __('shms.inv_in') }}
                                    </button>
                                    @if($isLow)
                                        <a href="{{ route('requisitions.index', ['centre_id' => $item->centre_id, 'category' => $reqCat, 'title' => 'Restock: ' . $item->item_name, 'item_name' => $item->item_name]) }}"
                                           class="inline-flex items-center px-2.5 py-1 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold hover:bg-emerald-100 transition shrink-0">
                                            {{ __('shms.inv_restock') }}
                                        </a>
                                    @endif
                                    <button type="button"
                                            onclick="openStockTakeDrawer('{{ route('inventory.stock-take.store', $item) }}', '{{ addslashes($item->item_name) }}', '{{ number_format($item->current_stock, 1) }} {{ $item->unit }}')"
                                            class="ml-1 p-1 rounded border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition shrink-0" title="{{ __('shms.inv_audit') }}" aria-label="{{ __('shms.inv_audit_2') }}">
                                        <svg class="w-3.5 h-3.5 text-current" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 px-3 text-center text-slate-400">{{ __('shms.inv_no_stock_items_registered_in_this_st') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination (top) --}}
        @if($items->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <span class="text-[11px] text-slate-500">
                    {{ __('shms.inv_showing') }} {{ $items->firstItem() ?? 0 }}-{{ $items->lastItem() ?? 0 }} {{ __('shms.inv_of') }} {{ $items->total() }}
                </span>
                {{ $items->links() }}
            </div>
        @endif
    </div>

    {{-- Recent Movements & Stock-Takes (unchanged sections) --}}
    <div class="grid lg:grid-cols-2 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-900">
                {{ __('shms.inv_recent_stock_movements') }}
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.inv_recent_stock_movements') }}</caption>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentMovements as $mv)
                            <tr>
                                <td class="py-2 px-3">
                                    <div class="font-semibold text-slate-900">{{ $mv->item?->item_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $movementLabel($mv->movement_type) }} &bull; {{ $mv->moved_at?->format('d M H:i') }}</div>
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold {{ str_contains($mv->movement_type, '_in') ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ str_contains($mv->movement_type, '_in') ? '+' : '-' }}{{ number_format($mv->quantity, 1) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-6 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-900">
                {{ __('shms.inv_physical_stock_takes') }}
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.inv_physical_stock_takes') }}</caption>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stockTakes as $st)
                            <tr>
                                <td class="py-2 px-3">
                                    <div class="font-semibold text-slate-900">{{ $st->item?->item_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $st->reason }}</div>
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold {{ (float)$st->variance_qty < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                    <div>{{ (float)$st->variance_qty >= 0 ? '+' : '' }}{{ number_format($st->variance_qty, 1) }}</div>
                                    @if($st->status === 'submitted' && auth()->user()->hasPermission('finance.requisitions.approve'))
                                        <form method="POST" action="{{ route('inventory.stock-take.approve', $st) }}" class="mt-1">
                                            @csrf
                                            <button type="submit" class="px-2 py-0.5 rounded bg-[#0D9488] text-white text-[10px] font-bold cursor-pointer">Approve</button>
                                        </form>
                                    @else
                                        <span class="text-[10px] uppercase text-slate-400">{{ $st->status }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-6 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Inter-Centre Stock Transfers --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-900">
            Inter-Centre Stock Transfers
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">Inter-Centre Stock Transfers</caption>
                <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                    <tr>
                        <th scope="col" class="px-4 py-2">Transfer No &amp; Item</th>
                        <th scope="col" class="px-3 py-2">Route</th>
                        <th scope="col" class="px-3 py-2 text-right">Qty</th>
                        <th scope="col" class="px-3 py-2">Status</th>
                        <th scope="col" class="px-3 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transfers as $tr)
                        <tr>
                            <td class="px-4 py-2">
                                <div class="font-mono font-bold text-slate-900">{{ $tr->transfer_no }}</div>
                                <div class="text-[11px] text-slate-600">{{ $tr->item?->item_name }}</div>
                            </td>
                            <td class="px-3 py-2 text-slate-600">{{ $tr->fromCentre?->code ?? 'HQ' }} &rarr; {{ $tr->toCentre?->code }}</td>
                            <td class="px-3 py-2 text-right font-mono font-bold">{{ number_format((float) $tr->quantity, 1) }}</td>
                            <td class="px-3 py-2"><span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $tr->status === 'received_verified' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $tr->status }}</span></td>
                            <td class="px-3 py-2 text-right">
                                @if($tr->status === 'dispatched' && auth()->user()->canAccessCentre((int) $tr->to_centre_id))
                                    <form method="POST" action="{{ route('inventory.transfers.receive', $tr) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-[#0D9488] hover:bg-[#0F766E] text-white text-[11px] font-bold cursor-pointer">Receive &amp; Verify</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Drawers (New Item, Stock Movement, Stock-Take, Transfer) --}}
<div id="newItemDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="newItemDrawer-title">
    <div onclick="closeShmsDrawer('newItemDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 id="newItemDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.inv_register_new_inventory_item') }}</h2>
            <button type="button" onclick="closeShmsDrawer('newItemDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
        </div>
        <form method="POST" action="{{ route('inventory.items.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_store_category') }}</label>
                    <select name="store_category" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($allowedCategories as $cat)
                            @if($cat !== 'all')
                                <option value="{{ $cat }}">{{ $catLabels[$cat] ?? $cat }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_item_name') }}</label>
                <input type="text" name="item_name" required placeholder="{{ __('shms.inv_item_name_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_unit') }}</label>
                    <select name="unit" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($units as $un)
                            <option value="{{ $un->code }}">{{ $un->label(app()->getLocale()) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_reorder_min') }}</label>
                    <input type="number" name="reorder_level" value="10" min="0" step="0.5" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_avg_cost') }}</label>
                    <input type="number" name="unit_avg_cost" value="2500" min="0" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                </div>
            </div>
            <label class="flex items-center gap-2 text-slate-700 font-medium">
                <input type="checkbox" name="tracks_expiry" value="1" class="rounded">
                <span>{{ __('shms.inv_track_batch_expiry_date') }}</span>
            </label>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newItemDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<div id="stockMovementDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="moveDrawerTitle">
    <div onclick="closeShmsDrawer('stockMovementDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900" id="moveDrawerTitle">{{ __('shms.inv_stock_movement') }}</h2>
            <button type="button" onclick="closeShmsDrawer('stockMovementDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
        </div>
        <form id="stockMovementForm" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_movement_type') }}</label>
                <select id="moveDrawerType" name="movement_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                    <option value="purchase_in">{{ __('shms.inv_mv_purchase_in') }}</option>
                    <option value="donation_in">{{ __('shms.inv_mv_donation_in') }}</option>
                    <option value="meal_issue_out">{{ __('shms.inv_mv_meal_issue_out') }}</option>
                    <option value="clinical_issue_out">{{ __('shms.inv_mv_clinical_issue_out') }}</option>
                    <option value="housekeeping_out">{{ __('shms.inv_mv_housekeeping_out') }}</option>
                    <option value="expired_writeoff">{{ __('shms.inv_mv_expired_writeoff') }}</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_quantity') }}</label>
                    <input type="number" name="quantity" step="0.1" min="0.1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_unit_cost_tzs') }}</label>
                    <input type="number" name="unit_cost" step="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_batch_no') }}</label>
                    <input type="text" name="batch_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_expiry_date') }}</label>
                    <input type="date" name="expiry_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_donor_name_optional') }}</label>
                <input type="text" name="donor_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_note_reference') }}</label>
                <input type="text" name="note" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('stockMovementDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<div id="stockTakeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="auditDrawerTitle">
    <div onclick="closeShmsDrawer('stockTakeDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900" id="auditDrawerTitle">{{ __('shms.inv_physical_stock_take') }}</h2>
            <button type="button" onclick="closeShmsDrawer('stockTakeDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
        </div>
        <form id="stockTakeForm" method="POST" action="" class="p-5 space-y-3.5 text-xs">
            @csrf
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between font-mono text-slate-700">
                <span>{{ __('shms.inv_system_balance') }}</span>
                <strong id="auditSystemQty"></strong>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_actual_physical_count') }}</label>
                <input type="number" name="physical_qty" step="0.1" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_audit_note_reason') }}</label>
                <input type="text" name="reason" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('stockTakeDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

@if(auth()->user()->hasPermission('finance.billing') && $items->where('current_stock', '>', 0)->isNotEmpty())
    <div id="transferStockDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="transferStockDrawer-title">
        <div onclick="closeShmsDrawer('transferStockDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="transferStockDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.inv_inter_centre_stock_transfer') }}</h2>
                <button type="button" onclick="closeShmsDrawer('transferStockDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
            </div>
            <form method="POST" action="{{ route('inventory.transfers.dispatch') }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_source_item') }}</label>
                    <select name="inventory_item_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($items->where('current_stock', '>', 0) as $src)
                            <option value="{{ $src->id }}">{{ $src->centre?->code ?? 'HQ' }}: {{ $src->item_name }} ({{ number_format($src->current_stock, 1) }} {{ $src->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_destination_centre') }}</label>
                    <select name="to_centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($allCentres as $ac)
                            <option value="{{ $ac->id }}">{{ $ac->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_quantity_2') }}</label>
                    <input type="number" name="quantity" step="0.1" min="0.1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('transferStockDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">{{ __('shms.inv_dispatch_transfer') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
function openStockMoveDrawer(actionUrl, itemName, defaultType) {
    document.getElementById('stockMovementForm').action = actionUrl;
    document.getElementById('moveDrawerTitle').textContent = itemName;
    document.getElementById('moveDrawerType').value = defaultType;
    openShmsDrawer('stockMovementDrawer');
}

function openStockTakeDrawer(actionUrl, itemName, sysQty) {
    document.getElementById('stockTakeForm').action = actionUrl;
    document.getElementById('auditDrawerTitle').textContent = itemName;
    document.getElementById('auditSystemQty').textContent = sysQty;
    openShmsDrawer('stockTakeDrawer');
}

(function () {
    const f = document.getElementById('inv-item-filter');
    if (f) {
        f.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.inv-item-row').forEach(tr => {
                tr.classList.toggle('hidden', !!q && !(tr.dataset.search || '').includes(q));
            });
        });
    }
})();
</script>
@endsection
