@extends('layouts.app')

@section('title', __('shms.nav_meals') . ' — SHMS')

@section('content')
@php
    $lowPantryCount = $foodItems->filter(fn ($fi) => $fi->current_stock <= $fi->reorder_level)->count();
    $selectedDateLabel = \Carbon\Carbon::parse($date)->format('d M Y');
    $todayLogs = collect($mealSlots)->map(fn ($slot) => $todayMeals->get($slot->code))->filter();
    $latestLog = $todayLogs->sortByDesc('updated_at')->first();
    $lowItems = $foodItems->filter(fn ($fi) => $fi->current_stock <= $fi->reorder_level);
    $groupedFoodItems = $lowItems->concat($foodItems->reject(fn ($fi) => $fi->current_stock <= $fi->reorder_level));
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
@endphp

<div class="space-y-4 pb-16 lg:pb-6">
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_meals') }}</h1>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                {{ $todayMeals->count() }}/{{ $mealSlots->count() }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('kitchen.meals') }}" class="flex flex-wrap items-center gap-2">
                <label for="mealCentre" class="sr-only">{{ __('shms.centre') }}</label>
                <select id="mealCentre" name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <label for="mealDate" class="sr-only">{{ __('shms.date') }}</label>
                <input id="mealDate" type="date" name="date" value="{{ $date }}" lang="{{ app()->getLocale() }}" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-mono">
                <span class="text-slate-500 font-semibold hidden sm:inline">{{ $selectedDateLabel }}</span>
            </form>
            <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold">
                {{ __('shms.kit_kitchen_store') }} &rarr;
            </a>
        </div>
    </div>

    @if($lowPantryCount > 0)
        <div role="alert" class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 font-semibold">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                {{ __('shms.kit_low_pantry_alert', ['count' => $lowPantryCount]) }}
            </span>
            <a href="{{ route('inventory.index', ['category' => 'kitchen_food', 'low_stock' => 1]) }}" class="px-2.5 py-1 min-h-[30px] inline-flex items-center rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold">{{ __('shms.kit_restock_now') }}</a>
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.kit_active_headcount') }}</div>
            <div class="text-xl font-bold font-mono text-slate-900 mt-0.5">{{ $activeHeadcount }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.kit_meals_logged') }}</div>
            <div class="text-xl font-bold font-mono text-[#0F766E] mt-0.5">{{ $todayMeals->count() }} / {{ $mealSlots->count() }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.kit_total_portions') }}</div>
            <div class="text-xl font-bold font-mono text-slate-900 mt-0.5">{{ (int) $todayLogs->sum('portions_served') }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ __('shms.kit_low_pantry_items') }}</div>
            <div class="text-xl font-bold font-mono {{ $lowPantryCount > 0 ? 'text-amber-600' : 'text-emerald-700' }} mt-0.5">{{ $lowPantryCount }}</div>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2 lg:items-start">
        {{-- Meal Schedule --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div>
                    <span class="font-bold text-slate-900">{{ __('shms.kit_daily_meal_service_log') }} &mdash; {{ $selectedDateLabel }}</span>
                    @if($latestLog?->updated_at)
                        <span class="block text-[10px] text-slate-500">{{ __('shms.kit_recent_log') }}: {{ $latestLog->updated_at->format('d M Y H:i') }}</span>
                    @endif
                </div>
                <span class="text-slate-500 font-mono">{{ $activeHeadcount }} {{ __('shms.kit_residents') }}</span>
            </div>

            {{-- Meal slot tabs --}}
            <div class="px-3 py-2 border-b border-slate-100 flex items-center gap-1 overflow-x-auto" role="tablist" aria-label="{{ __('shms.kit_meal_slot') }}">
                <button type="button" role="tab" aria-selected="true" data-meal-filter="all" class="meal-filter-btn px-2.5 py-1 min-h-[32px] rounded-lg text-[11px] font-semibold bg-[#0F172A] text-white whitespace-nowrap cursor-pointer">{{ __('shms.kit_slot_tab_all') }}</button>
                @foreach($mealSlots as $slot)
                    <button type="button" role="tab" aria-selected="false" data-meal-filter="{{ $slot->code }}" class="meal-filter-btn px-2.5 py-1 min-h-[32px] rounded-lg text-[11px] font-semibold text-slate-600 hover:bg-slate-100 whitespace-nowrap cursor-pointer">{{ $slot->label(app()->getLocale()) }}</button>
                @endforeach
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-xs text-left">
                    <caption class="sr-only">{{ __('shms.kit_daily_meal_service_log') }}</caption>
                    <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th scope="col" class="py-2.5 px-3">{{ __('shms.kit_meal_slot') }}</th>
                            <th scope="col" class="py-2.5 px-3">{{ __('shms.status') }}</th>
                            <th scope="col" class="py-2.5 px-3">{{ __('shms.kit_menu_served') }}</th>
                            <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.kit_portions') }}</th>
                            <th scope="col" class="py-2.5 px-3">{{ __('shms.kit_special_diet') }}</th>
                            <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.kit_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($mealSlots as $ms)
                            @php
                                $slotKey = $ms->code;
                                $slotLabel = $ms->label(app()->getLocale());
                                $logged = $todayMeals->get($slotKey);
                            @endphp
                            <tr class="meal-slot-row hover:bg-slate-50/70" data-slot="{{ $slotKey }}">
                                <td class="py-2.5 px-3 font-bold text-slate-900 whitespace-nowrap">{{ $slotLabel }}</td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    @if($logged)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">
                                            &#10003; {{ __('shms.kit_logged') }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 uppercase">
                                            {{ __('shms.kit_pending') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-700">{{ $logged?->menu_description ?? '—' }}</td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold text-[#0F766E]">
                                    {{ $logged ? $logged->portions_served : '—' }}
                                </td>
                                <td class="py-2.5 px-3 text-slate-500">{{ $logged?->special_diet_notes ?: '—' }}</td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    <button type="button"
                                            data-slot="{{ $slotKey }}"
                                            data-label="{{ $slotLabel }}"
                                            data-menu="{{ $logged?->menu_description ?? '' }}"
                                            data-portions="{{ $logged?->portions_served ?? $activeHeadcount }}"
                                            data-diet="{{ $logged?->special_diet_notes ?? '' }}"
                                            data-logged="{{ $logged ? '1' : '0' }}"
                                            onclick="openMealLogDrawer(this)"
                                            class="px-3 py-1 min-h-[32px] rounded-lg text-xs font-semibold cursor-pointer {{ $logged ? 'border border-slate-300 bg-white hover:bg-slate-50 text-slate-800' : 'bg-[#0D9488] hover:bg-[#0F766E] text-white' }}">
                                        {{ $logged ? __('shms.edit') : __('shms.kit_log_meal') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pantry Stock --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-2 text-xs">
                <span class="font-bold text-slate-900">{{ __('shms.kit_kitchen_pantry_stock') }}</span>
                <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}" class="text-xs font-semibold text-[#0D9488] hover:underline">
                    {{ __('shms.kit_full_pantry_ledger') }} &rarr;
                </a>
            </div>
            <div class="overflow-x-auto max-h-[440px] overflow-y-auto">
                <table class="w-full min-w-[520px] text-xs text-left">
                    <caption class="sr-only">{{ __('shms.kit_kitchen_pantry_stock') }}</caption>
                    <thead class="sticky top-0 z-10 text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th scope="col" class="py-2.5 px-3">{{ __('shms.kit_item') }}</th>
                            <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.kit_current_stock') }}</th>
                            <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.kit_reorder_level') }}</th>
                            <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.kit_quick_issue_out') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($groupedFoodItems as $fi)
                            @php $low = $fi->current_stock <= $fi->reorder_level; @endphp
                            <tr class="hover:bg-slate-50/70 {{ $low ? 'bg-amber-50/60' : '' }}">
                                <td class="py-2.5 px-3 font-semibold text-slate-900">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span>{{ $fi->item_name }}</span>
                                        @if($low)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-bold uppercase">{{ __('shms.kit_low') }}</span>
                                            <a href="{{ route('inventory.index', ['category' => 'kitchen_food', 'low_stock' => 1, 'q' => $fi->item_name]) }}" class="text-[10px] font-bold text-[#0F766E] underline">{{ __('shms.inv_restock') }}</a>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $fi->sku }}</div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $low ? 'text-amber-700' : 'text-[#0F766E]' }}">
                                    {{ number_format($fi->current_stock, 1) }} {{ $fi->unit }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                    {{ number_format($fi->reorder_level, 1) }} {{ $fi->unit }}
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    @if($fi->current_stock > 0)
                                        <form method="POST" action="{{ route('inventory.movements.store', $fi) }}" class="inline-flex items-center justify-end gap-1.5"
                                              data-confirm="{{ __('shms.kit_issue_confirm_msg', ['item' => $fi->item_name]) }}"
                                              data-confirm-title="{{ __('shms.kit_issue_confirm_title') }}"
                                              data-confirm-label="{{ __('shms.kit_confirm_issue') }}"
                                              data-confirm-variant="primary">
                                            @csrf
                                            <input type="hidden" name="movement_type" value="meal_issue_out">
                                            <label class="sr-only" for="issueQty-{{ $fi->id }}">{{ __('shms.kit_issue') }} {{ $fi->item_name }}</label>
                                            <input id="issueQty-{{ $fi->id }}" type="number" name="quantity" step="0.5" min="0.5" max="{{ $fi->current_stock }}" required placeholder="{{ $fi->unit }}" class="w-20 rounded-lg border border-slate-300 px-2 py-1.5 min-h-[34px] font-mono bg-white text-xs">
                                            <button type="submit" class="px-2.5 py-1.5 min-h-[34px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer whitespace-nowrap">
                                                {{ __('shms.kit_issue') }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-400">{{ __('shms.kit_pending') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 px-3 text-center text-slate-400">{{ __('shms.kit_no_kitchen_stock_items_recorded_for_') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 7-Day History --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-slate-900">{{ __('shms.kit_week_history') }}</span>
            <span class="text-slate-500">{{ \Carbon\Carbon::parse($date)->subDays(6)->format('d M Y') }} &ndash; {{ $selectedDateLabel }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[520px] text-xs text-left">
                <caption class="sr-only">{{ __('shms.kit_week_history') }}</caption>
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.date') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.kit_meals_logged') }}</th>
                        <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.kit_portions') }}</th>
                        <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.kit_action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($weekHistory as $day)
                        <tr class="hover:bg-slate-50/70 {{ $day['date'] === $date ? 'bg-teal-50/40' : '' }}">
                            <td class="py-2.5 px-3 font-mono font-semibold text-slate-800 whitespace-nowrap">{{ $day['label'] }}</td>
                            <td class="py-2.5 px-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-24 h-1.5 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                        <div class="h-full rounded-full {{ $day['logged'] >= $mealSlots->count() ? 'bg-emerald-500' : ($day['logged'] > 0 ? 'bg-amber-400' : 'bg-slate-200') }}" style="width: {{ $mealSlots->count() > 0 ? round(($day['logged'] / $mealSlots->count()) * 100) : 0 }}%"></div>
                                    </div>
                                    <span class="font-mono font-bold text-slate-700">{{ $day['logged'] }}/{{ $mealSlots->count() }}</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800">{{ $day['portions'] }}</td>
                            <td class="py-2.5 px-3 text-right">
                                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $day['date']]) }}" class="inline-flex items-center px-2.5 py-1 min-h-[30px] rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold">{{ __('shms.kit_view_day') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Log / Edit Meal Drawer --}}
<div id="logMealDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="mealDrawerTitle">
    <div onclick="closeShmsDrawer('logMealDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <h2 class="text-sm font-bold text-slate-900" id="mealDrawerTitle">{{ __('shms.kit_log_meal_service') }}</h2>
            <button type="button" onclick="closeShmsDrawer('logMealDrawer')" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form id="mealLogForm" method="POST" action="{{ route('kitchen.meals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="meal_date" value="{{ $date }}">
            <input type="hidden" name="meal_slot" id="mealDrawerSlot" value="">

            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between font-mono text-[11px] text-slate-600">
                <span id="mealDrawerSlotLabel"></span>
                <span>{{ $selectedDateLabel }}</span>
            </div>

            <div id="mealDraftNotice" class="hidden p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-semibold flex items-center justify-between gap-2">
                <span>{{ __('shms.kit_draft_restored') }}</span>
                <button type="button" onclick="clearMealDraft()" class="underline font-bold cursor-pointer">{{ __('shms.clear') }}</button>
            </div>

            <div>
                <label for="mealDrawerMenu" class="block font-semibold text-slate-700 mb-1">{{ __('shms.kit_menu_description') }}</label>
                <input type="text" id="mealDrawerMenu" name="menu_description" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
            </div>

            <div>
                <label for="mealDrawerPortions" class="block font-semibold text-slate-700 mb-1">{{ __('shms.kit_portions_served') }}</label>
                <input type="number" id="mealDrawerPortions" name="portions_served" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
            </div>

            <div>
                <label for="mealDrawerDiet" class="block font-semibold text-slate-700 mb-1">{{ __('shms.kit_special_diet_notes') }}</label>
                <input type="text" id="mealDrawerDiet" name="special_diet_notes" placeholder="{{ __('shms.kit_low_sugar_soft_diet') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2 sticky bottom-0 bg-white">
                <button type="button" onclick="closeShmsDrawer('logMealDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" id="mealDrawerSubmit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const centreId = @json((string) $centreId);
    const mealDate = @json($date);
    const draftKeyBase = 'meal-draft-' + centreId + '-' + mealDate + '-';
    const form = document.getElementById('mealLogForm');
    const slotInput = document.getElementById('mealDrawerSlot');
    const menuInput = document.getElementById('mealDrawerMenu');
    const portionsInput = document.getElementById('mealDrawerPortions');
    const dietInput = document.getElementById('mealDrawerDiet');
    const submitBtn = document.getElementById('mealDrawerSubmit');
    const draftNotice = document.getElementById('mealDraftNotice');
    let currentSlot = '';
    let loggedState = false;

    function currentDraftKey() {
        return draftKeyBase + currentSlot;
    }

    function saveMealDraft() {
        if (!currentSlot) return;
        try {
            localStorage.setItem(currentDraftKey(), JSON.stringify({
                menu: menuInput.value,
                portions: portionsInput.value,
                diet: dietInput.value,
                savedAt: Date.now()
            }));
        } catch (err) { /* storage unavailable */ }
    }

    function clearMealDraft() {
        if (!currentSlot) return;
        try { localStorage.removeItem(currentDraftKey()); } catch (err) { /* ignore */ }
        if (draftNotice) draftNotice.classList.add('hidden');
    }

    window.clearMealDraft = clearMealDraft;

    window.openMealLogDrawer = function (btn) {
        currentSlot = btn.dataset.slot || '';
        loggedState = btn.dataset.logged === '1';
        slotInput.value = currentSlot;
        document.getElementById('mealDrawerSlotLabel').textContent = btn.dataset.label || '';
        document.getElementById('mealDrawerTitle').textContent = loggedState
            ? @json(__('shms.kit_slot_update_title'))
            : @json(__('shms.kit_log_meal_service'));
        menuInput.value = btn.dataset.menu || '';
        portionsInput.value = btn.dataset.portions || '0';
        dietInput.value = btn.dataset.diet || '';

        if (loggedState) {
            submitBtn.setAttribute('data-confirm-title', @json(__('shms.kit_slot_update_title')));
            submitBtn.setAttribute('data-confirm', @json(__('shms.kit_confirm_overwrite')));
            submitBtn.setAttribute('data-confirm-label', @json(__('shms.save')));
            submitBtn.setAttribute('data-confirm-variant', 'primary');
        } else {
            submitBtn.removeAttribute('data-confirm-title');
            submitBtn.removeAttribute('data-confirm');
            submitBtn.removeAttribute('data-confirm-label');
            submitBtn.removeAttribute('data-confirm-variant');
        }

        let draft = null;
        try {
            const raw = localStorage.getItem(currentDraftKey());
            if (raw) draft = JSON.parse(raw);
        } catch (err) { draft = null; }

        if (draft && (draft.menu || draft.diet || (draft.portions && draft.portions !== btn.dataset.portions))) {
            menuInput.value = draft.menu || '';
            portionsInput.value = draft.portions || '';
            dietInput.value = draft.diet || '';
            if (draftNotice) draftNotice.classList.remove('hidden');
        } else if (draftNotice) {
            draftNotice.classList.add('hidden');
        }

        openShmsDrawer('logMealDrawer');
    };

    [menuInput, portionsInput, dietInput].forEach(el => {
        el?.addEventListener('input', saveMealDraft);
    });

    form?.addEventListener('submit', function () {
        clearMealDraft();
    });

    // Meal slot tabs filter the schedule table
    document.querySelectorAll('.meal-filter-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.meal-filter-btn').forEach(b => {
                b.setAttribute('aria-selected', 'false');
                b.className = 'meal-filter-btn px-2.5 py-1 min-h-[32px] rounded-lg text-[11px] font-semibold text-slate-600 hover:bg-slate-100 whitespace-nowrap cursor-pointer';
            });
            this.setAttribute('aria-selected', 'true');
            this.className = 'meal-filter-btn px-2.5 py-1 min-h-[32px] rounded-lg text-[11px] font-semibold bg-[#0F172A] text-white whitespace-nowrap cursor-pointer';
            const filter = this.dataset.mealFilter;
            document.querySelectorAll('.meal-slot-row').forEach(row => {
                row.classList.toggle('hidden', filter !== 'all' && row.dataset.slot !== filter);
            });
        });
    });

    // Offline indicator for draft saving
    const offlineBadge = document.getElementById('mealOfflineBadge');
    function syncOnline() {
        if (!offlineBadge) return;
        offlineBadge.classList.toggle('hidden', navigator.onLine);
    }
    window.addEventListener('online', syncOnline);
    window.addEventListener('offline', syncOnline);
    syncOnline();
})();
</script>
@endpush
