@extends('layouts.app')

@section('title', __('shms.nav_inventory') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $catLabels = [
        'all' => $sw ? 'Stoo Zote' : 'All Stores',
        'kitchen_food' => $sw ? 'Chakula & Jiko' : 'Kitchen & Food',
        'pharmacy_medical' => $sw ? 'Dawa & Kliniki' : 'Pharmacy & Medical',
        'housekeeping_supplies' => $sw ? 'Usafi & Mabweni' : 'Housekeeping',
        'maintenance_spares' => $sw ? 'Ufundi & Spea' : 'Maintenance Spares',
    ];
    $scopedExpiring = $expiringBatches->filter(function ($eb) use ($allowedCategories, $category) {
        $itemCat = $eb->item?->store_category;
        if (! $itemCat || ! in_array($itemCat, $allowedCategories, true)) {
            return false;
        }
        return $category === 'all' || $itemCat === $category;
    });
    $lowCount = $items->filter(fn ($i) => $i->current_stock <= $i->reorder_level)->count();
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_inventory') }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs font-bold">{{ $items->count() }}</span>
            @if($lowCount > 0)
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-mono text-xs font-bold">
                    {{ $lowCount }} {{ $sw ? 'zinapungua' : 'low' }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if(auth()->user()->roleEnum()->canManageBilling() && $items->where('current_stock', '>', 0)->isNotEmpty())
                <button type="button" onclick="openShmsDrawer('transferStockDrawer')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold cursor-pointer">
                    {{ $sw ? 'Hamisha Stoo' : 'Transfer Stock' }}
                </button>
            @endif
            <button type="button" onclick="openShmsDrawer('newItemDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                + {{ $sw ? 'Bidhaa Mpya' : 'New Item' }}
            </button>
        </div>
    </div>

    {{-- Category Tabs + Live Search --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-1">
            @if(count($allowedCategories) > 1)
                <a href="{{ route('inventory.index', ['category' => 'all']) }}" class="px-3 py-1.5 rounded-lg font-semibold transition {{ $category === 'all' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $catLabels['all'] }}
                </a>
            @endif
            @foreach($allowedCategories as $cat)
                <a href="{{ route('inventory.index', ['category' => $cat]) }}" class="px-3 py-1.5 rounded-lg font-semibold transition {{ $category === $cat ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $catLabels[$cat] ?? ucfirst(str_replace('_', ' ', $cat)) }}
                </a>
            @endforeach
        </div>
        <input type="text" id="inv-item-filter" placeholder="{{ $sw ? 'Tafuta bidhaa au SKU...' : 'Filter item or SKU...' }}"
               class="rounded-lg border border-slate-200 bg-slate-50 focus:bg-white px-2.5 py-1.5 w-48 text-xs">
    </div>

    {{-- Scoped Expiry Alert Banner (Only for Relevant Store Category) --}}
    @if($scopedExpiring->isNotEmpty())
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 space-y-2 text-xs">
            <div class="font-bold text-rose-900 flex items-center gap-2">
                <span>&#9888;</span>
                <span>{{ $sw ? 'Tahadhari ya Muda wa Kuisha (Expiry Monitor)' : 'Expiry Monitor & Dispensing Lock' }} ({{ $scopedExpiring->count() }})</span>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach($scopedExpiring as $eb)
                    @php $expired = $eb->is_expired_locked || ($eb->expiry_date && $eb->expiry_date->isPast()); @endphp
                    <div class="p-2.5 rounded-lg bg-white border {{ $expired ? 'border-rose-300' : 'border-amber-200' }} flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">{{ $eb->item?->item_name }}</div>
                            <div class="font-mono text-[11px] text-slate-500">{{ $eb->batch_no }} &bull; Exp {{ $eb->expiry_date?->format('Y-m-d') }} &bull; {{ number_format($eb->qty_remaining, 1) }}</div>
                        </div>
                        @if($expired && $eb->item)
                            <form method="POST" action="{{ route('inventory.movements.store', $eb->item) }}" class="shrink-0">
                                @csrf
                                <input type="hidden" name="movement_type" value="expired_writeoff">
                                <input type="hidden" name="quantity" value="{{ min((float)$eb->qty_remaining, (float)$eb->item->current_stock) }}">
                                <input type="hidden" name="note" value="Expired batch write-off ({{ $eb->batch_no }})">
                                <button type="submit" class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-bold text-[10px] cursor-pointer">Write Off</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Clean Stock Register Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Orodha ya Stoo' : 'Live Stock Register' }}</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $items->count() }} {{ $sw ? 'bidhaa' : 'items' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5 px-3">{{ $sw ? 'Bidhaa & SKU' : 'Item & SKU' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Kituo & Stoo' : 'Centre & Store' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Kiasi Kilichopo' : 'Stock' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Thamani (TZS)' : 'Value (TZS)' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Hatua' : 'Actions' }}</th>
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
                        @endphp
                        <tr data-search="{{ strtolower($item->sku . ' ' . $item->item_name . ' ' . ($item->centre?->code ?? '')) }}"
                            class="inv-item-row hover:bg-slate-50/70 {{ $isLow ? 'bg-amber-50/30' : '' }}">
                            <td class="py-2.5 px-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-slate-900">{{ $item->item_name }}</span>
                                    @if($isLow)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">{{ $sw ? 'Chini' : 'Low' }}</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] text-slate-400">
                                    {{ $item->sku }}
                                    @if($item->batches->where('qty_remaining', '>', 0)->isNotEmpty())
                                        &bull; {{ $item->batches->where('qty_remaining', '>', 0)->count() }} {{ $sw ? 'batch' : 'batches' }}
                                    @endif
                                </div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-semibold text-slate-700">{{ $item->centre?->code ?? 'HQ' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $catLabels[$item->store_category] ?? str_replace('_', ' ', $item->store_category) }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap">
                                <div class="font-bold {{ $isLow ? 'text-amber-700' : 'text-[#0F766E]' }}">
                                    {{ number_format($item->current_stock, 1) }} {{ $item->unit }}
                                </div>
                                <div class="text-[10px] text-slate-400">{{ $sw ? 'Chini:' : 'Min:' }} {{ number_format($item->reorder_level, 1) }}</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-700 whitespace-nowrap">
                                {{ number_format($item->current_stock * $item->unit_avg_cost) }}
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                        onclick="openStockMoveDrawer('{{ route('inventory.movements.store', $item) }}', '{{ addslashes($item->item_name) }}', 'purchase_in')"
                                        class="px-2 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">
                                    + {{ $sw ? 'Ingiza' : 'In' }}
                                </button>
                                <button type="button"
                                        onclick="openStockMoveDrawer('{{ route('inventory.movements.store', $item) }}', '{{ addslashes($item->item_name) }}', '{{ $defaultOut }}')"
                                        class="px-2 py-1 rounded bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                    - {{ $sw ? 'Toa' : 'Issue' }}
                                </button>
                                <button type="button"
                                        onclick="openStockTakeDrawer('{{ route('inventory.stock-take.store', $item) }}', '{{ addslashes($item->item_name) }}', '{{ number_format($item->current_stock, 1) }} {{ $item->unit }}')"
                                        class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                                    {{ $sw ? 'Kagua' : 'Audit' }}
                                </button>
                                @if($isLow)
                                    <a href="{{ route('requisitions.index', ['centre_id' => $item->centre_id, 'category' => $reqCat, 'title' => 'Restock: ' . $item->item_name, 'item_name' => $item->item_name]) }}"
                                       class="inline-block px-2 py-1 rounded bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold">
                                        {{ $sw ? 'Agiza' : 'Restock' }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna bidhaa zilizosajiliwa kwenye stoo hii.' : 'No stock items registered in this store yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Movements & Stock-Takes --}}
    <div class="grid lg:grid-cols-2 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-900">
                {{ $sw ? 'Miamala ya Stoo ya Karibuni' : 'Recent Stock Movements' }}
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentMovements as $mv)
                            <tr>
                                <td class="py-2 px-3">
                                    <div class="font-semibold text-slate-900">{{ $mv->item?->item_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ str_replace('_', ' ', $mv->movement_type) }} &bull; {{ $mv->moved_at?->format('d M H:i') }}</div>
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
                {{ $sw ? 'Ukaguzi wa Stoo (Stock-Takes)' : 'Physical Stock-Takes' }}
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stockTakes as $st)
                            <tr>
                                <td class="py-2 px-3">
                                    <div class="font-semibold text-slate-900">{{ $st->item?->item_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $st->reason }}</div>
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold {{ (float)$st->variance_qty < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                    {{ (float)$st->variance_qty >= 0 ? '+' : '' }}{{ number_format($st->variance_qty, 1) }}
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
</div>

{{-- Drawer 1: New Inventory Item --}}
<div id="newItemDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('newItemDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Sajili Bidhaa Mpya' : 'Register New Inventory Item' }}</h2>
            <button type="button" onclick="closeShmsDrawer('newItemDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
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
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Stoo *' : 'Store Category *' }}</label>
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
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Bidhaa *' : 'Item Name *' }}</label>
                <input type="text" name="item_name" required placeholder="e.g. Rice / Paracetamol" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kipimo *' : 'Unit *' }}</label>
                    <select name="unit" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($units as $un)
                            <option value="{{ $un->code }}">{{ $un->label(app()->getLocale()) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiwango Chini' : 'Reorder Min' }}</label>
                    <input type="number" name="reorder_level" value="10" min="0" step="0.5" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Bei (TZS)' : 'Avg Cost' }}</label>
                    <input type="number" name="unit_avg_cost" value="2500" min="0" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                </div>
            </div>
            <label class="flex items-center gap-2 text-slate-700 font-medium">
                <input type="checkbox" name="tracks_expiry" value="1" class="rounded">
                <span>{{ $sw ? 'Fuatilia Tarehe ya Kuisha Muda (Expiry)' : 'Track Batch & Expiry Date' }}</span>
            </label>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newItemDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Drawer 2: Reusable Stock Movement (In / Out) --}}
<div id="stockMovementDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('stockMovementDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900" id="moveDrawerTitle">{{ $sw ? 'Muamala wa Stoo' : 'Stock Movement' }}</h2>
            <button type="button" onclick="closeShmsDrawer('stockMovementDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form id="stockMovementForm" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Aina ya Muamala *' : 'Movement Type *' }}</label>
                <select id="moveDrawerType" name="movement_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-semibold">
                    <option value="purchase_in">+ Purchase IN</option>
                    <option value="donation_in">+ Donation IN</option>
                    <option value="meal_issue_out">- Issue to Kitchen</option>
                    <option value="clinical_issue_out">- Dispense Clinical</option>
                    <option value="housekeeping_out">- Housekeeping Issue</option>
                    <option value="expired_writeoff">- Expired Write-off</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiasi *' : 'Quantity *' }}</label>
                    <input type="number" name="quantity" step="0.1" min="0.1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Bei (TZS)' : 'Unit Cost (TZS)' }}</label>
                    <input type="number" name="unit_cost" step="100" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Batch #</label>
                    <input type="text" name="batch_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tarehe ya Expiry' : 'Expiry Date' }}</label>
                    <input type="date" name="expiry_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mfadhili (Kama ni Msaada)' : 'Donor Name (Optional)' }}</label>
                <input type="text" name="donor_name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelezo / Kumbukumbu' : 'Note / Reference' }}</label>
                <input type="text" name="note" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('stockMovementDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Drawer 3: Reusable Physical Stock-Take --}}
<div id="stockTakeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('stockTakeDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900" id="auditDrawerTitle">{{ $sw ? 'Ukaguzi wa Stoo' : 'Physical Stock-Take' }}</h2>
            <button type="button" onclick="closeShmsDrawer('stockTakeDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form id="stockTakeForm" method="POST" action="" class="p-5 space-y-3.5 text-xs">
            @csrf
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between font-mono text-slate-700">
                <span>{{ $sw ? 'Salio Kwenye Mfumo:' : 'System Balance:' }}</span>
                <strong id="auditSystemQty"></strong>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Idadi Halisi Iliyohesabiwa *' : 'Actual Physical Count *' }}</label>
                <input type="number" name="physical_qty" step="0.1" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Sababu / Maelezo ya Ukaguzi *' : 'Audit Note / Reason *' }}</label>
                <input type="text" name="reason" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('stockTakeDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Drawer 4: Inter-Centre Transfer --}}
@if(auth()->user()->roleEnum()->canManageBilling() && $items->where('current_stock', '>', 0)->isNotEmpty())
    <div id="transferStockDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('transferStockDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Hamisha Stoo Kati ya Vituo' : 'Inter-Centre Stock Transfer' }}</h2>
                <button type="button" onclick="closeShmsDrawer('transferStockDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('inventory.transfers.dispatch') }}" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Bidhaa *' : 'Source Item *' }}</label>
                    <select name="inventory_item_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($items->where('current_stock', '>', 0) as $src)
                            <option value="{{ $src->id }}">{{ $src->centre?->code ?? 'HQ' }}: {{ $src->item_name }} ({{ number_format($src->current_stock, 1) }} {{ $src->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kituo Kinachopokea *' : 'Destination Centre *' }}</label>
                    <select name="to_centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($allCentres as $ac)
                            <option value="{{ $ac->id }}">{{ $ac->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiasi *' : 'Quantity *' }}</label>
                    <input type="number" name="quantity" step="0.1" min="0.1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('transferStockDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">{{ $sw ? 'Tuma' : 'Dispatch Transfer' }}</button>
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
