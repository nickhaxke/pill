@extends('layouts.app')

@section('title', ($isPureCook ? (app()->getLocale() === 'sw' ? 'Stoo ya Jiko' : 'Kitchen Food Store') : __('shms.nav_inventory')) . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canTransfer = auth()->user()->hasPermission('finance.billing');
    $canApproveStockTake = auth()->user()->hasPermission('finance.requisitions.approve');

    $catLabels = [
        'all' => __('shms.inv_all_stores'),
        'kitchen_food' => __('shms.inv_kitchen_food'),
        'pharmacy_medical' => __('shms.inv_pharmacy_medical'),
        'housekeeping_supplies' => __('shms.inv_housekeeping'),
        'maintenance_spares' => __('shms.inv_maintenance_spares'),
    ];
    $catBadgeClasses = [
        'kitchen_food' => 'bg-amber-50 text-amber-800 border-amber-200',
        'pharmacy_medical' => 'bg-teal-50 text-[#0D9488] border-teal-200',
        'housekeeping_supplies' => 'bg-slate-100 text-slate-700 border-slate-200',
        'maintenance_spares' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
    ];
    $movementLabels = [
        'purchase_in' => __('shms.inv_mv_purchase_in'),
        'donation_in' => __('shms.inv_mv_donation_in'),
        'hq_transfer_in' => __('shms.inv_mv_hq_transfer_in'),
        'meal_issue_out' => __('shms.inv_mv_meal_issue_out'),
        'clinical_issue_out' => __('shms.inv_mv_clinical_issue_out'),
        'housekeeping_out' => __('shms.inv_mv_housekeeping_out'),
        'expired_writeoff' => __('shms.inv_mv_expired_writeoff'),
        'stock_take_adjustment' => 'Stock-Take Adjustment',
    ];
    $movementLabel = fn ($type) => $movementLabels[$type] ?? ucfirst(str_replace('_', ' ', (string) $type));

    $scopedExpiring = $expiringBatches->filter(function ($eb) use ($allowedCategories, $category) {
        $itemCat = $eb->item?->store_category;
        if (! $itemCat || ! in_array($itemCat, $allowedCategories, true)) {
            return false;
        }
        return $category === 'all' || $itemCat === $category;
    });

    $sortAsc = $dir === 'asc';
    $sortUrl = fn ($column) => route('inventory.index', array_merge(request()->except('page', 'sort', 'dir'), [
        'tab' => 'stock',
        'category' => $category,
        'low_stock' => $lowStockOnly ? '1' : '',
        'q' => $search,
        'per_page' => $perPage,
        'sort' => $column,
        'dir' => ($sort === $column && $sortAsc) ? 'desc' : 'asc',
    ]));
    $isSorted = fn ($column) => $sort === $column;
    $showTransfers = $canTransfer || $transfers->isNotEmpty();
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">

    {{-- Compact ERP Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">
                {{ $isPureCook ? ($sw ? 'Stoo ya Chakula (Jiko)' : 'Kitchen Food Store') : __('shms.nav_inventory') }}
            </h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700">{{ $totalItemsCount }}</span>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if($isPureCook)
                <a href="{{ route('kitchen.meals') }}" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold">
                    &larr; {{ __('shms.nav_sub_kitchen_service') }}
                </a>
                <a href="{{ route('requisitions.index') }}" class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                    {{ $sw ? 'Maombi ya Mahitaji' : 'Kitchen Requests' }} &rarr;
                </a>
            @else
                @if($canTransfer && $items->where('current_stock', '>', 0)->isNotEmpty())
                    <button type="button" onclick="openShmsDrawer('transferStockDrawer')" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold cursor-pointer">
                        {{ __('shms.inv_transfer_stock') }}
                    </button>
                @endif
                <button type="button" onclick="openShmsDrawer('newItemDrawer')" class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                    + {{ __('shms.inv_new_item') }}
                </button>
            @endif
        </div>
    </div>

    {{-- 4 Clean KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('inventory.index', ['tab' => 'stock', 'category' => $category]) }}"
           class="bg-white border {{ $activeTab === 'stock' && !$lowStockOnly ? 'border-[#0F172A] ring-1 ring-[#0F172A]/10' : 'border-slate-200 hover:border-slate-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $sw ? 'Jumla ya Bidhaa' : 'Total Items' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $totalItemsCount }}</span>
                <span class="text-[11px] text-slate-500">{{ count($allowedCategories) === 1 ? $catLabels[$allowedCategories[0]] : count($allowedCategories).' stores' }}</span>
            </div>
        </a>

        <a href="{{ route('inventory.index', ['tab' => 'stock', 'category' => $category, 'low_stock' => 1]) }}"
           class="bg-white border {{ $lowStockOnly ? 'border-[#D97706] ring-1 ring-[#D97706]/20' : 'border-slate-200 hover:border-amber-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $lowCount > 0 ? 'text-[#D97706]' : 'text-slate-500' }}">{{ $sw ? 'Zilizopungua (Low)' : 'Low Stock Items' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $lowCount > 0 ? 'text-[#D97706]' : 'text-[#0D9488]' }}">{{ $lowCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $lowCount > 0 ? ($sw ? 'Bofya kuona' : 'Click to filter') : ($sw ? 'Ziko sawa' : 'All healthy') }}</span>
            </div>
        </a>

        <div class="bg-white border {{ $expiringCount > 0 ? 'border-red-300 bg-red-50/20' : 'border-slate-200' }} rounded-xl p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $expiringCount > 0 ? 'text-[#DC2626]' : 'text-slate-500' }}">{{ __('shms.inv_expiring_soon') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $expiringCount > 0 ? 'text-[#DC2626]' : 'text-slate-400' }}">{{ $expiringCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $sw ? 'Siku 60 zijazo' : 'Next 60 days' }}</span>
            </div>
        </div>

        @if($isPureCook)
            <a href="{{ route('inventory.index', ['tab' => 'movements', 'category' => $category]) }}"
               class="bg-white border {{ $activeTab === 'movements' ? 'border-[#0D9488] ring-1 ring-[#0D9488]/20' : 'border-slate-200 hover:border-teal-300' }} rounded-xl p-4 transition">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0D9488]">{{ $sw ? 'Miamala ya Leo' : 'Movements Today' }}</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-2xl font-extrabold font-mono text-[#0D9488]">{{ $todayMovementsCount }}</span>
                    <span class="text-[11px] text-slate-500">{{ $stockTakes->count() }} {{ $sw ? 'ukaguzi' : 'audits' }}</span>
                </div>
            </a>
        @else
            <div class="bg-white border border-slate-200 rounded-xl p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0D9488]">{{ $sw ? 'Thamani ya Stoo (TZS)' : 'Total Stock Value' }}</div>
                <div class="mt-1 flex items-baseline justify-between">
                    <span class="text-xl font-extrabold font-mono text-[#0F172A]">TZS {{ number_format($totalStockValue, 0) }}</span>
                </div>
            </div>
        @endif
    </div>

    {{-- Chart #7b: Stock Health Bar (Healthy vs Low vs Out-of-Stock) --}}
    @php
        $outStockCnt = $items->filter(fn ($it) => (float) $it->current_stock <= 0)->count();
        $lowOnlyCnt = max(0, (int) $lowCount - $outStockCnt);
        $healthyCnt = max(0, (int) $totalItemsCount - (int) $lowCount);
        $stockHealthBars = [
            ['label' => $sw ? 'Sawa (Healthy)' : 'Healthy Stock', 'value' => $healthyCnt, 'max' => max(1, (int) $totalItemsCount), 'meta' => $healthyCnt . '/' . $totalItemsCount, 'tone' => 'teal'],
            ['label' => $sw ? 'Zimepungua (Low)' : 'Low Stock', 'value' => $lowOnlyCnt, 'max' => max(1, (int) $totalItemsCount), 'meta' => (string) $lowOnlyCnt, 'tone' => 'amber'],
            ['label' => $sw ? 'Zimeisha (Out)' : 'Out of Stock', 'value' => $outStockCnt, 'max' => max(1, (int) $totalItemsCount), 'meta' => (string) $outStockCnt, 'tone' => 'red'],
        ];
    @endphp
    @if($totalItemsCount > 0)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center justify-between mb-2.5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ $sw ? 'Afya ya Stoo' : 'Stock Health' }}</h2>
                <span class="font-mono text-[11px] text-slate-400">{{ $totalItemsCount }} {{ $sw ? 'bidhaa' : 'items' }}</span>
            </div>
            <x-charts.bar-group :items="$stockHealthBars" mode="horizontal" />
        </div>
    @endif

    {{-- Expiry Alert Banner (Only when expiring batches exist) --}}
    @if($scopedExpiring->isNotEmpty())
        <div class="bg-red-50 border border-red-200 rounded-xl p-3.5 space-y-2 text-xs">
            <div class="font-bold text-[#DC2626] flex items-center gap-2">
                <span>&#9888;</span>
                <span>{{ __('shms.inv_expiry_monitor_dispensing_lock') }} ({{ $scopedExpiring->count() }})</span>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach($scopedExpiring as $eb)
                    @php $expired = $eb->is_expired_locked || ($eb->expiry_date && $eb->expiry_date->isPast()); @endphp
                    <div class="p-2.5 rounded-lg bg-white border {{ $expired ? 'border-red-300' : 'border-amber-200' }} flex items-center justify-between gap-2">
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
                                <button type="submit" class="px-2 py-1 rounded bg-[#DC2626] hover:bg-red-700 text-white font-bold text-[10px] cursor-pointer">{{ __('shms.inv_write_off') }}</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Clean 3-Tab Full-Width Workspace --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1">
                <a href="{{ route('inventory.index', ['tab' => 'stock', 'category' => $category]) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'stock' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ $sw ? 'Orodha ya Stoo' : 'Stock Register' }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ $activeTab === 'stock' ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-600' }}">{{ $totalItemsCount }}</span>
                </a>
                <a href="{{ route('inventory.index', ['tab' => 'movements', 'category' => $category]) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'movements' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ __('shms.inv_recent_stock_movements') }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-slate-100 text-slate-600">{{ $recentMovements->count() }}</span>
                </a>
                <a href="{{ route('inventory.index', ['tab' => 'audits', 'category' => $category]) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'audits' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ $showTransfers ? ($sw ? 'Ukaguzi & Uhamisho' : 'Stock-Takes & Transfers') : __('shms.inv_physical_stock_takes') }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono bg-slate-100 text-slate-600">{{ $stockTakes->count() + ($showTransfers ? $transfers->count() : 0) }}</span>
                </a>
            </div>

            @if($activeTab === 'stock')
                <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-wrap items-center gap-2 pb-2.5 text-xs">
                    <input type="hidden" name="tab" value="stock">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="dir" value="{{ $dir }}">

                    <div class="relative">
                        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('shms.inv_filter_item_or_sku') }}"
                               class="w-48 sm:w-56 pl-8 pr-3 py-1.5 rounded-lg border border-slate-300 text-xs focus:border-[#0D9488] focus:outline-none">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer select-none">
                        <input type="checkbox" name="low_stock" value="1" @checked($lowStockOnly) onchange="this.form.submit()" class="rounded border-slate-300 text-[#D97706]">
                        <span>{{ __('shms.inv_low_stock_only') }}</span>
                    </label>

                    <select name="per_page" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white text-slate-700">
                        @foreach([25, 50, 100] as $size)
                            <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} / pg</option>
                        @endforeach
                    </select>

                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
                    @if($search !== '' || $lowStockOnly)
                        <a href="{{ route('inventory.index', ['tab' => 'stock', 'category' => $category]) }}" class="text-slate-500 hover:text-slate-800 underline">{{ __('shms.inv_clear') }}</a>
                    @endif
                </form>
            @endif
        </div>

        {{-- Store Category Filter Strip (ONLY when user has access to > 1 store) --}}
        @if($activeTab === 'stock' && count($allowedCategories) > 1)
            <div class="px-4 py-2.5 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center gap-1.5 text-[11px]">
                <a href="{{ route('inventory.index', ['tab' => 'stock', 'category' => 'all', 'low_stock' => $lowStockOnly ? 1 : null, 'q' => $search]) }}"
                   class="px-2.5 py-1 rounded-full font-semibold transition {{ $category === 'all' ? 'bg-[#0F172A] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                    {{ $catLabels['all'] }}
                </a>
                @foreach($allowedCategories as $cat)
                    <a href="{{ route('inventory.index', ['tab' => 'stock', 'category' => $cat, 'low_stock' => $lowStockOnly ? 1 : null, 'q' => $search]) }}"
                       class="px-2.5 py-1 rounded-full font-semibold transition {{ $category === $cat ? 'bg-[#0F172A] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                        {{ $catLabels[$cat] ?? ucfirst(str_replace('_', ' ', $cat)) }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- TAB 1: STOCK REGISTER --}}
        @if($activeTab === 'stock')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.inv_stock_register') }}</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-3 px-4 cursor-pointer hover:bg-slate-100" onclick="location.href='{{ $sortUrl('item_name') }}'">
                                {{ __('shms.inv_item_sku') }} {{ $isSorted('item_name') ? ($sortAsc ? '↑' : '↓') : '' }}
                            </th>
                            @if(count($allowedCategories) > 1)
                                <th scope="col" class="py-3 px-3">{{ __('shms.inv_centre_store') }}</th>
                            @endif
                            <th scope="col" class="py-3 px-3 text-right cursor-pointer hover:bg-slate-100" onclick="location.href='{{ $sortUrl('current_stock') }}'">
                                {{ __('shms.inv_stock') }} {{ $isSorted('current_stock') ? ($sortAsc ? '↑' : '↓') : '' }}
                            </th>
                            <th scope="col" class="py-3 px-3 text-right">{{ __('shms.inv_min') }}</th>
                            @if(!$isPureCook)
                                <th scope="col" class="py-3 px-3 text-right">{{ __('shms.inv_value_tzs') }}</th>
                            @endif
                            <th scope="col" class="py-3 px-4 text-right">{{ __('shms.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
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
                                $activeBatches = $item->batches->where('qty_remaining', '>', 0)->count();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition {{ $isLow ? 'bg-amber-50/40' : '' }}">
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-[#0F172A]">{{ $item->item_name }}</span>
                                        @if($isLow)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-bold uppercase">{{ __('shms.inv_low') }}</span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[10.5px] text-slate-400 mt-0.5">
                                        {{ $item->sku }}
                                        @if(count($allowedCategories) === 1 && $item->centre)
                                            &middot; {{ $item->centre->code }}
                                        @endif
                                        @if($activeBatches > 0)
                                            &middot; {{ $activeBatches }} {{ __('shms.inv_batches') }}
                                        @endif
                                    </div>
                                </td>

                                @if(count($allowedCategories) > 1)
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-slate-700">{{ $item->centre?->code ?? 'HQ' }}</div>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[10px] font-bold {{ $catBadgeClasses[$item->store_category] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                            {{ $catLabels[$item->store_category] ?? str_replace('_', ' ', $item->store_category) }}
                                        </span>
                                    </td>
                                @endif

                                <td class="py-3 px-3 text-right font-mono font-bold whitespace-nowrap {{ $isLow ? 'text-[#D97706]' : 'text-[#0D9488]' }}">
                                    {{ number_format($item->current_stock, 1) }} {{ $item->unit }}
                                </td>

                                <td class="py-3 px-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                    {{ number_format($item->reorder_level, 1) }} {{ $item->unit }}
                                </td>

                                @if(!$isPureCook)
                                    <td class="py-3 px-3 text-right font-mono font-semibold text-slate-700 whitespace-nowrap">
                                        {{ number_format($item->current_stock * $item->unit_avg_cost) }}
                                    </td>
                                @endif

                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if($isPureCook)
                                            @if($isLow)
                                                <a href="{{ route('requisitions.index', ['centre_id' => $item->centre_id, 'category' => $reqCat, 'title' => 'Restock: ' . $item->item_name, 'item_name' => $item->item_name]) }}"
                                                   class="px-2.5 py-1.5 rounded-lg bg-amber-100 border border-amber-300 text-amber-900 text-[11px] font-bold hover:bg-amber-200 transition">
                                                    {{ __('shms.inv_restock') }}
                                                </a>
                                            @endif
                                            <button type="button"
                                                    onclick="openStockTakeDrawer('{{ route('inventory.stock-take.store', $item) }}', '{{ addslashes($item->item_name) }}', '{{ number_format($item->current_stock, 1) }} {{ $item->unit }}')"
                                                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-[#0F172A] hover:text-white text-slate-800 text-[11px] font-bold cursor-pointer transition">
                                                {{ $sw ? 'Reconcile / Kagua' : 'Reconcile' }}
                                            </button>
                                        @else
                                            <button type="button"
                                                    onclick="openStockMoveDrawer('{{ route('inventory.movements.store', $item) }}', '{{ addslashes($item->item_name) }}', '{{ $defaultOut }}')"
                                                    class="px-2.5 py-1.5 rounded-lg bg-[#0D9488]/10 border border-[#0D9488]/30 text-[#0D9488] text-[11px] font-bold hover:bg-[#0D9488] hover:text-white cursor-pointer transition">
                                                - {{ __('shms.inv_issue') }}
                                            </button>
                                            <button type="button"
                                                    onclick="openStockMoveDrawer('{{ route('inventory.movements.store', $item) }}', '{{ addslashes($item->item_name) }}', 'purchase_in')"
                                                    class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-[11px] font-semibold hover:bg-slate-50 cursor-pointer transition">
                                                + {{ __('shms.inv_in') }}
                                            </button>
                                            @if($isLow)
                                                <a href="{{ route('requisitions.index', ['centre_id' => $item->centre_id, 'category' => $reqCat, 'title' => 'Restock: ' . $item->item_name, 'item_name' => $item->item_name]) }}"
                                                   class="px-2.5 py-1.5 rounded-lg bg-amber-100 border border-amber-300 text-amber-900 text-[11px] font-bold hover:bg-amber-200 transition">
                                                    {{ __('shms.inv_restock') }}
                                                </a>
                                            @endif
                                            <button type="button"
                                                    onclick="openStockTakeDrawer('{{ route('inventory.stock-take.store', $item) }}', '{{ addslashes($item->item_name) }}', '{{ number_format($item->current_stock, 1) }} {{ $item->unit }}')"
                                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 text-[11px] font-semibold cursor-pointer transition" title="{{ __('shms.inv_audit') }}">
                                                Reconcile
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 px-4 text-center text-slate-400">{{ __('shms.inv_no_stock_items_registered_in_this_st') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] text-slate-500">
                        {{ __('shms.inv_showing') }} {{ $items->firstItem() ?? 0 }}-{{ $items->lastItem() ?? 0 }} {{ __('shms.inv_of') }} {{ $items->total() }}
                    </span>
                    {{ $items->links() }}
                </div>
            @endif

        {{-- TAB 2: RECENT MOVEMENTS --}}
        @elseif($activeTab === 'movements')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.inv_recent_stock_movements') }}</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-3 px-4">{{ __('shms.date') }}</th>
                            <th scope="col" class="py-3 px-3">{{ __('shms.kit_item') }}</th>
                            <th scope="col" class="py-3 px-3">{{ __('shms.inv_movement_type') }}</th>
                            <th scope="col" class="py-3 px-3 text-right">{{ __('shms.col_qty') }}</th>
                            <th scope="col" class="py-3 px-4">{{ $sw ? 'Aliyerekodi & Maelezo' : 'Recorded By & Note' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentMovements as $mv)
                            @php $isIn = str_contains((string) $mv->movement_type, '_in'); @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap">{{ $mv->moved_at?->format('d M Y H:i') }}</td>
                                <td class="py-3 px-3 font-bold text-[#0F172A]">{{ $mv->item?->item_name }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold {{ $isIn ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $movementLabel($mv->movement_type) }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-bold whitespace-nowrap {{ $isIn ? 'text-[#0D9488]' : 'text-[#DC2626]' }}">
                                    {{ $isIn ? '+' : '-' }}{{ number_format((float) $mv->quantity, 1) }} {{ $mv->item?->unit }}
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    <span class="font-semibold text-slate-800">{{ $mv->recorder?->name ?? 'System' }}</span>
                                    @if($mv->note)
                                        <span class="text-slate-400"> · {{ $mv->note }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        {{-- TAB 3: STOCK-TAKES & TRANSFERS --}}
        @else
            <div class="divide-y divide-slate-200">
                <div>
                    <div class="px-4 py-2.5 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600">
                        {{ __('shms.inv_physical_stock_takes') }} ({{ $stockTakes->count() }})
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-white text-slate-500 text-[11px] uppercase border-b border-slate-100">
                                <tr>
                                    <th scope="col" class="py-2.5 px-4">Audit # &amp; Item</th>
                                    <th scope="col" class="py-2.5 px-3 text-right">System</th>
                                    <th scope="col" class="py-2.5 px-3 text-right">Physical</th>
                                    <th scope="col" class="py-2.5 px-3 text-right">Variance</th>
                                    <th scope="col" class="py-2.5 px-4 text-right">Status / Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($stockTakes as $st)
                                    <tr>
                                        <td class="py-3 px-4">
                                            <div class="font-bold text-[#0F172A]">{{ $st->item?->item_name }} <span class="font-mono text-[10.5px] font-normal text-slate-400">{{ $st->audit_no }}</span></div>
                                            <div class="text-[11px] text-slate-500">{{ $st->reason }} &middot; By {{ $st->conductor?->name ?? 'Staff' }}</div>
                                        </td>
                                        <td class="py-3 px-3 text-right font-mono text-slate-600">{{ number_format((float) $st->system_qty, 1) }}</td>
                                        <td class="py-3 px-3 text-right font-mono font-bold text-slate-900">{{ number_format((float) $st->physical_qty, 1) }}</td>
                                        <td class="py-3 px-3 text-right font-mono font-bold {{ (float)$st->variance_qty < 0 ? 'text-[#DC2626]' : 'text-[#0D9488]' }}">
                                            {{ (float)$st->variance_qty >= 0 ? '+' : '' }}{{ number_format((float) $st->variance_qty, 1) }}
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            @if($st->status === 'submitted' && $canApproveStockTake)
                                                <form method="POST" action="{{ route('inventory.stock-take.approve', $st) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-[11px] font-bold cursor-pointer">Approve</button>
                                                </form>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $st->status === 'approved_hq' ? 'bg-teal-50 text-[#0D9488]' : 'bg-amber-50 text-amber-800' }}">{{ str_replace('_', ' ', $st->status) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($showTransfers)
                    <div>
                        <div class="px-4 py-2.5 bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-600">
                            Inter-Centre Stock Transfers ({{ $transfers->count() }})
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-white text-slate-500 text-[11px] uppercase border-b border-slate-100">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5">Transfer No &amp; Item</th>
                                        <th scope="col" class="px-3 py-2.5">Route</th>
                                        <th scope="col" class="px-3 py-2.5 text-right">Qty</th>
                                        <th scope="col" class="px-3 py-2.5">Status</th>
                                        <th scope="col" class="px-4 py-2.5 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($transfers as $tr)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <div class="font-mono font-bold text-[#0F172A]">{{ $tr->transfer_no }}</div>
                                                <div class="text-[11px] text-slate-600">{{ $tr->item?->item_name }}</div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-600">{{ $tr->fromCentre?->code ?? 'HQ' }} &rarr; {{ $tr->toCentre?->code }}</td>
                                            <td class="px-3 py-3 text-right font-mono font-bold">{{ number_format((float) $tr->quantity, 1) }}</td>
                                            <td class="px-3 py-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $tr->status === 'received_verified' ? 'bg-teal-50 text-[#0D9488]' : 'bg-amber-50 text-amber-800' }}">{{ str_replace('_', ' ', $tr->status) }}</span></td>
                                            <td class="px-4 py-3 text-right">
                                                @if($tr->status === 'dispatched' && auth()->user()->canAccessCentre((int) $tr->to_centre_id))
                                                    <form method="POST" action="{{ route('inventory.transfers.receive', $tr) }}">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-[11px] font-bold cursor-pointer">Receive &amp; Verify</button>
                                                    </form>
                                                @else
                                                    <span class="text-slate-400">&mdash;</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- ===================================================================== --}}
{{-- DRAWER 1: NEW INVENTORY ITEM                                          --}}
{{-- ===================================================================== --}}
<div id="newItemDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="newItemDrawer-title">
    <div onclick="closeShmsDrawer('newItemDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between">
            <h2 id="newItemDrawer-title" class="text-sm font-extrabold">{{ __('shms.inv_register_new_inventory_item') }}</h2>
            <button type="button" onclick="closeShmsDrawer('newItemDrawer')" aria-label="{{ __('shms.close') }}" class="text-slate-300 hover:text-white cursor-pointer">&#10005;</button>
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
                            <option value="{{ $cat }}">{{ $catLabels[$cat] ?? $cat }}</option>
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
            <label class="flex items-center gap-2 text-slate-700 font-medium cursor-pointer">
                <input type="checkbox" name="tracks_expiry" value="1" class="rounded border-slate-300 text-[#0D9488]">
                <span>{{ __('shms.inv_track_batch_expiry_date') }}</span>
            </label>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newItemDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- DRAWER 2: STOCK MOVEMENT (ISSUE / RECEIVE)                            --}}
{{-- ===================================================================== --}}
<div id="stockMovementDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="moveDrawerTitle">
    <div onclick="closeShmsDrawer('stockMovementDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between">
            <h2 class="text-sm font-extrabold" id="moveDrawerTitle">{{ __('shms.inv_stock_movement') }}</h2>
            <button type="button" onclick="closeShmsDrawer('stockMovementDrawer')" aria-label="{{ __('shms.close') }}" class="text-slate-300 hover:text-white cursor-pointer">&#10005;</button>
        </div>
        <form id="stockMovementForm" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.inv_movement_type') }}</label>
                <select id="moveDrawerType" name="movement_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                    <option value="purchase_in">{{ __('shms.inv_mv_purchase_in') }}</option>
                    <option value="donation_in">{{ __('shms.inv_mv_donation_in') }}</option>
                    <option value="meal_issue_out">{{ __('shms.inv_mv_meal_issue_out') }}</option>
                    @if(!$isPureCook)
                        <option value="clinical_issue_out">{{ __('shms.inv_mv_clinical_issue_out') }}</option>
                        <option value="housekeeping_out">{{ __('shms.inv_mv_housekeeping_out') }}</option>
                    @endif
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
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('stockMovementDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- CENTERED POP-UP MODAL: PHYSICAL STOCK RECONCILIATION                  --}}
{{-- ===================================================================== --}}
<div id="stockTakeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="auditDrawerTitle">
    <div onclick="closeShmsDrawer('stockTakeDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
    <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold" id="auditDrawerTitle">{{ __('shms.inv_physical_stock_take') }}</h2>
                <p class="text-[11px] text-slate-300 mt-0.5">{{ $sw ? 'Linganisha salio la mfumo na mzigo uliopo stoo.' : 'Reconcile system stock balance against physical count.' }}</p>
            </div>
            <button type="button" onclick="closeShmsDrawer('stockTakeDrawer')" aria-label="{{ __('shms.close') }}" class="text-slate-300 hover:text-white cursor-pointer">&#10005;</button>
        </div>
        <form id="stockTakeForm" method="POST" action="" class="p-5 space-y-3.5 text-xs">
            @csrf
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between font-mono text-slate-700">
                <span>{{ __('shms.inv_system_balance') }}</span>
                <strong id="auditSystemQty"></strong>
            </div>
            <div>
                <label class="block font-bold text-slate-800 mb-1">{{ __('shms.inv_actual_physical_count') }}</label>
                <input type="number" name="physical_qty" step="0.1" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-800 mb-1">{{ __('shms.inv_audit_note_reason') }}</label>
                <input type="text" name="reason" required placeholder="{{ $sw ? 'Mfano: Hesabu ya mwisho wa wiki jikoni' : 'e.g. Weekly physical pantry count' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('stockTakeDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ $sw ? 'Hifadhi Reconcile' : 'Save Reconciliation' }}</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- DRAWER 4: INTER-CENTRE STOCK TRANSFER (Finance / HQ only)             --}}
{{-- ===================================================================== --}}
@if($canTransfer && $items->where('current_stock', '>', 0)->isNotEmpty())
    <div id="transferStockDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="transferStockDrawer-title">
        <div onclick="closeShmsDrawer('transferStockDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between">
                <h2 id="transferStockDrawer-title" class="text-sm font-extrabold">{{ __('shms.inv_inter_centre_stock_transfer') }}</h2>
                <button type="button" onclick="closeShmsDrawer('transferStockDrawer')" aria-label="{{ __('shms.close') }}" class="text-slate-300 hover:text-white cursor-pointer">&#10005;</button>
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
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('transferStockDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">{{ __('shms.inv_dispatch_transfer') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
function openStockMoveDrawer(actionUrl, itemName, defaultType) {
    document.getElementById('stockMovementForm').action = actionUrl;
    document.getElementById('moveDrawerTitle').textContent = itemName;
    const sel = document.getElementById('moveDrawerType');
    if (sel) sel.value = defaultType;
    openShmsDrawer('stockMovementDrawer');
}

function openStockTakeDrawer(actionUrl, itemName, sysQty) {
    document.getElementById('stockTakeForm').action = actionUrl;
    document.getElementById('auditDrawerTitle').textContent = itemName;
    document.getElementById('auditSystemQty').textContent = sysQty;
    openShmsDrawer('stockTakeDrawer');
}
</script>
@endsection
