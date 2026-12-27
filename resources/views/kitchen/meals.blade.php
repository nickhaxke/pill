@extends('layouts.app')

@section('title', __('shms.nav_sub_kitchen_service') . ' — SHMS')

@section('content')
@php
    $selectedCarbon = \Carbon\Carbon::parse($date);
    $selectedDateLabel = $selectedCarbon->format('d M Y');
    $prevDate = $selectedCarbon->copy()->subDay()->toDateString();
    $nextDate = $selectedCarbon->copy()->addDay()->toDateString();
    $isToday = $selectedCarbon->isToday();

    $todayLogs = collect($mealSlots)->map(fn ($slot) => $todayMeals->get($slot->code))->filter();
    $latestLog = $todayLogs->sortByDesc('updated_at')->first();
    $totalPortions = (int) $todayLogs->sum('portions_served');

    $lowItems = $foodItems->filter(fn ($fi) => $fi->current_stock <= $fi->reorder_level);
    $lowPantryCount = $lowItems->count();
    $groupedFoodItems = $lowItems->concat($foodItems->reject(fn ($fi) => $fi->current_stock <= $fi->reorder_level));

    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">

    {{-- Clean Single Header (No duplicate centre dropdown; topbar handles centre switching) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">{{ __('shms.nav_sub_kitchen_service') }}</h1>
                @if($activeCentre)
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-700 font-mono text-[11px] font-bold">
                        {{ $activeCentre->code }}
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ app()->getLocale() === 'sw' ? 'Kurekodi milo ya kila siku, vyakula maalum, na utoaji wa bidhaa za jiko.' : 'Daily resident meal service, special diets, and kitchen pantry stock issue-out.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            {{-- Fast Date Stepper --}}
            <div class="inline-flex items-center bg-white border border-slate-200 rounded-lg overflow-hidden">
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $prevDate, 'tab' => $activeTab]) }}"
                   class="px-2.5 py-2 hover:bg-slate-50 text-slate-600 font-bold border-r border-slate-200" title="Previous Day">&larr;</a>
                <form method="GET" action="{{ route('kitchen.meals') }}" class="flex items-center">
                    <input type="hidden" name="centre_id" value="{{ $centreId }}">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <label for="mealDate" class="sr-only">{{ __('shms.date') }}</label>
                    <input id="mealDate" type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                           class="px-2.5 py-1.5 bg-white font-mono text-xs text-slate-800 focus:outline-none">
                </form>
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $nextDate, 'tab' => $activeTab]) }}"
                   class="px-2.5 py-2 hover:bg-slate-50 text-slate-600 font-bold border-l border-slate-200" title="Next Day">&rarr;</a>
            </div>

            @if(!$isToday)
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => today()->toDateString(), 'tab' => $activeTab]) }}"
                   class="px-2.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold">
                    {{ app()->getLocale() === 'sw' ? 'Leo' : 'Today' }}
                </a>
            @endif

            @if($canManageInventory)
                <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}"
                   class="px-3 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold transition">
                    {{ __('shms.kit_kitchen_store') }} &rarr;
                </a>
            @endif
        </div>
    </div>

    {{-- Low Pantry Alert Strip --}}
    @if($lowPantryCount > 0)
        <div role="alert" class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 font-semibold">
                <svg class="w-4 h-4 shrink-0 text-[#D97706]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                {{ __('shms.kit_low_pantry_alert', ['count' => $lowPantryCount]) }}
            </span>
            <div class="flex items-center gap-2">
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'pantry']) }}"
                   class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 hover:bg-amber-100 text-amber-900 font-semibold">
                    {{ app()->getLocale() === 'sw' ? 'Angalia Stoo' : 'View Pantry' }}
                </a>
                @if($canManageInventory)
                    <a href="{{ route('inventory.index', ['category' => 'kitchen_food', 'low_stock' => 1]) }}"
                       class="px-2.5 py-1 rounded-lg bg-[#D97706] hover:bg-amber-700 text-white font-bold">
                        {{ __('shms.kit_restock_now') }}
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- 4 Clean KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">{{ __('shms.kit_active_headcount') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $activeHeadcount }}</span>
                <span class="text-[11px] text-slate-500">{{ __('shms.kit_residents') }}</span>
            </div>
        </div>

        <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'meals']) }}"
           class="bg-white border {{ $activeTab === 'meals' ? 'border-[#0D9488] ring-1 ring-[#0D9488]/15' : 'border-slate-200 hover:border-slate-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold text-[#0D9488] uppercase tracking-wide">{{ __('shms.kit_meals_logged') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0D9488]">{{ $todayMeals->count() }} / {{ $mealSlots->count() }}</span>
                <span class="text-[11px] text-slate-500">{{ $selectedDateLabel }}</span>
            </div>
        </a>

        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">{{ __('shms.kit_total_portions') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $totalPortions }}</span>
                <span class="text-[11px] text-slate-500">{{ $todayIssues->count() }} {{ app()->getLocale() === 'sw' ? 'zimetolewa' : 'issues today' }}</span>
            </div>
        </div>

        <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'pantry']) }}"
           class="bg-white border {{ $activeTab === 'pantry' ? 'border-[#D97706] ring-1 ring-[#D97706]/20' : 'border-slate-200 hover:border-amber-300' }} rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold {{ $lowPantryCount > 0 ? 'text-[#D97706]' : 'text-slate-500' }} uppercase tracking-wide">{{ __('shms.kit_low_pantry_items') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $lowPantryCount > 0 ? 'text-[#D97706]' : 'text-[#0D9488]' }}">{{ $lowPantryCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $foodItems->count() }} {{ app()->getLocale() === 'sw' ? 'bidhaa' : 'total items' }}</span>
            </div>
        </a>
    </div>

    {{-- Full-Width Tabbed Workspace (Zero Horizontal Clipping!) --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1">
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'meals']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'meals' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ app()->getLocale() === 'sw' ? 'Milo ya Siku' : 'Daily Meals' }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ $activeTab === 'meals' ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-600' }}">{{ $todayMeals->count() }}/{{ $mealSlots->count() }}</span>
                </a>
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'pantry']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'pantry' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ app()->getLocale() === 'sw' ? 'Stoo ya Jiko & Utoaji' : 'Pantry Stock & Issue-Out' }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ $lowPantryCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">{{ $foodItems->count() }}</span>
                </a>
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'history']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'history' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ __('shms.kit_week_history') }}
                </a>
            </div>

            @if($activeTab === 'meals' && $latestLog?->updated_at)
                <span class="text-[11px] text-slate-500 pb-2">{{ __('shms.kit_recent_log') }}: <strong class="font-mono text-slate-700">{{ $latestLog->updated_at->format('d M Y H:i') }}</strong></span>
            @elseif($activeTab === 'pantry')
                <div class="flex items-center gap-2 pb-2">
                    <input type="text" id="pantrySearchInput" oninput="filterPantryRows()"
                           placeholder="{{ app()->getLocale() === 'sw' ? 'Tafuta bidhaa ya jiko...' : 'Search pantry item...' }}"
                           class="w-52 rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-[#0D9488] focus:outline-none">
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer select-none">
                        <input type="checkbox" id="pantryLowOnly" onchange="filterPantryRows()" class="rounded border-slate-300 text-[#D97706]">
                        <span>{{ app()->getLocale() === 'sw' ? 'Zilizopungua tu' : 'Low only' }}</span>
                    </label>
                </div>
            @endif
        </div>

        {{-- TAB 1: DAILY MEALS (Full-Width 4-Row Schedule) --}}
        @if($activeTab === 'meals')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.kit_daily_meal_service_log') }}</caption>
                    <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-3 px-4">{{ __('shms.kit_meal_slot') }}</th>
                            <th scope="col" class="py-3 px-3">{{ __('shms.status') }}</th>
                            <th scope="col" class="py-3 px-3">{{ __('shms.kit_menu_served') }}</th>
                            <th scope="col" class="py-3 px-3 text-right">{{ __('shms.kit_portions') }}</th>
                            <th scope="col" class="py-3 px-3">{{ __('shms.kit_special_diet') }}</th>
                            <th scope="col" class="py-3 px-4 text-right">{{ __('shms.kit_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($mealSlots as $ms)
                            @php
                                $slotKey = $ms->code;
                                $slotLabel = $ms->label(app()->getLocale());
                                $logged = $todayMeals->get($slotKey);
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4 font-bold text-[#0F172A] whitespace-nowrap">{{ $slotLabel }}</td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    @if($logged)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-teal-50 text-[#0D9488] border border-teal-200 uppercase">
                                            &#10003; {{ __('shms.kit_logged') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-bold bg-slate-100 text-slate-600 uppercase">
                                            {{ __('shms.kit_pending') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-slate-800 font-medium">
                                    {{ $logged?->menu_description ?? '—' }}
                                </td>
                                <td class="py-3.5 px-3 text-right font-mono whitespace-nowrap">
                                    @if($logged)
                                        <span class="font-bold text-[#0D9488]">{{ $logged->portions_served }}</span>
                                        <span class="text-slate-400 text-[11px]">/ {{ $activeHeadcount }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-slate-600">
                                    @if($logged?->special_diet_notes)
                                        <span class="inline-block px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 text-[11px]">{{ $logged->special_diet_notes }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <button type="button"
                                            data-slot="{{ $slotKey }}"
                                            data-label="{{ $slotLabel }}"
                                            data-menu="{{ $logged?->menu_description ?? '' }}"
                                            data-portions="{{ $logged?->portions_served ?? $activeHeadcount }}"
                                            data-diet="{{ $logged?->special_diet_notes ?? '' }}"
                                            data-logged="{{ $logged ? '1' : '0' }}"
                                            onclick="openMealLogDrawer(this)"
                                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition {{ $logged ? 'border border-slate-300 bg-white hover:bg-slate-50 text-slate-800' : 'bg-[#0D9488] hover:bg-[#0F766E] text-white' }}">
                                        {{ $logged ? __('shms.edit') : __('shms.kit_log_meal') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        {{-- TAB 2: PANTRY STOCK & QUICK ISSUE-OUT (Full-Width — Zero Clipping!) --}}
        @elseif($activeTab === 'pantry')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.kit_kitchen_pantry_stock') }}</caption>
                    <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-3 px-4">{{ __('shms.kit_item') }}</th>
                            <th scope="col" class="py-3 px-3 text-right">{{ __('shms.kit_current_stock') }}</th>
                            <th scope="col" class="py-3 px-3 text-right">{{ __('shms.kit_reorder_level') }}</th>
                            <th scope="col" class="py-3 px-4 text-right">{{ __('shms.kit_quick_issue_out') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($groupedFoodItems as $fi)
                            @php $low = $fi->current_stock <= $fi->reorder_level; @endphp
                            <tr class="pantry-item-row hover:bg-slate-50/70 transition {{ $low ? 'bg-amber-50/50' : '' }}"
                                data-search="{{ strtolower($fi->item_name.' '.$fi->sku) }}"
                                data-low="{{ $low ? '1' : '0' }}">
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-[#0F172A]">{{ $fi->item_name }}</span>
                                        @if($low)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-bold uppercase">{{ __('shms.kit_low') }}</span>
                                            @if($canManageInventory)
                                                <a href="{{ route('inventory.index', ['category' => 'kitchen_food', 'low_stock' => 1, 'q' => $fi->item_name]) }}" class="text-[11px] font-bold text-[#0D9488] hover:underline">{{ __('shms.inv_restock') }}</a>
                                            @endif
                                        @endif
                                    </div>
                                    <div class="text-[10.5px] text-slate-400 font-mono mt-0.5">{{ $fi->sku }}</div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-bold whitespace-nowrap {{ $low ? 'text-[#D97706]' : 'text-[#0D9488]' }}">
                                    {{ number_format($fi->current_stock, 1) }} {{ $fi->unit }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-500 whitespace-nowrap">
                                    {{ number_format($fi->reorder_level, 1) }} {{ $fi->unit }}
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    @if($fi->current_stock > 0 && $canManageInventory)
                                        <form method="POST" action="{{ route('inventory.movements.store', $fi) }}"
                                              class="inline-flex items-center justify-end gap-2"
                                              data-confirm="{{ __('shms.kit_issue_confirm_msg', ['item' => $fi->item_name]) }}"
                                              data-confirm-title="{{ __('shms.kit_issue_confirm_title') }}"
                                              data-confirm-label="{{ __('shms.kit_confirm_issue') }}"
                                              data-confirm-variant="primary">
                                            @csrf
                                            <input type="hidden" name="movement_type" value="meal_issue_out">
                                            <label class="sr-only" for="issueQty-{{ $fi->id }}">{{ __('shms.kit_issue') }} {{ $fi->item_name }}</label>
                                            <input id="issueQty-{{ $fi->id }}" type="number" name="quantity" step="0.5" min="0.5" max="{{ $fi->current_stock }}" required placeholder="{{ $fi->unit }}"
                                                   class="w-24 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono bg-white text-xs">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                                                {{ __('shms.kit_issue') }}
                                            </button>
                                        </form>
                                    @elseif($fi->current_stock <= 0)
                                        <span class="px-2 py-0.5 rounded bg-red-50 text-[#DC2626] text-[10.5px] font-bold uppercase">{{ app()->getLocale() === 'sw' ? 'Imeisha' : 'Out of Stock' }}</span>
                                    @else
                                        <span class="text-[11px] text-slate-400">Read-only</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 px-4 text-center text-slate-400">{{ __('shms.kit_no_kitchen_stock_items_recorded_for_') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Today's Kitchen Issue-Out Log --}}
            @if($todayIssues->isNotEmpty())
                <div class="border-t border-slate-200 bg-slate-50/60 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-slate-600 mb-2">
                        {{ app()->getLocale() === 'sw' ? 'Bidhaa Zilizotolewa Jikoni' : 'Issued Out for Cooking' }} ({{ $selectedDateLabel }})
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($todayIssues as $iss)
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px]">
                                <span class="font-bold text-slate-800">{{ $iss->item?->item_name }}</span>
                                <span class="font-mono font-bold text-[#0D9488]">-{{ number_format((float) $iss->quantity, 1) }} {{ $iss->item?->unit }}</span>
                                <span class="text-slate-400">· {{ $iss->moved_at?->format('H:i') }} ({{ $iss->recorder?->name ?? 'Staff' }})</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        {{-- TAB 3: 7-DAY MEAL HISTORY --}}
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.kit_week_history') }}</caption>
                    <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-3 px-4">{{ __('shms.date') }}</th>
                            <th scope="col" class="py-3 px-3">{{ __('shms.kit_meals_logged') }}</th>
                            <th scope="col" class="py-3 px-3 text-right">{{ __('shms.kit_portions') }}</th>
                            <th scope="col" class="py-3 px-4 text-right">{{ __('shms.kit_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($weekHistory as $day)
                            @php
                                $pct = $mealSlots->count() > 0 ? round(($day['logged'] / $mealSlots->count()) * 100) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/70 {{ $day['date'] === $date ? 'bg-teal-50/40' : '' }}">
                                <td class="py-3 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                    {{ $day['label'] }}
                                    @if($day['date'] === $date)
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-teal-100 text-[#0D9488] text-[10px] font-sans font-bold uppercase">{{ app()->getLocale() === 'sw' ? 'Imechaguliwa' : 'Selected' }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-28 h-2 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                            <div class="h-full rounded-full {{ $day['logged'] >= $mealSlots->count() ? 'bg-[#0D9488]' : ($day['logged'] > 0 ? 'bg-[#D97706]' : 'bg-slate-200') }}" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <span class="font-mono font-bold text-slate-700">{{ $day['logged'] }}/{{ $mealSlots->count() }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-slate-800">{{ $day['portions'] }}</td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $day['date'], 'tab' => 'meals']) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold">
                                        {{ __('shms.kit_view_day') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

{{-- Slide-Over: Log / Edit Meal Drawer --}}
<div id="logMealDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="mealDrawerTitle">
    <div onclick="closeShmsDrawer('logMealDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between gap-3 shrink-0">
            <div>
                <h2 class="text-sm font-extrabold" id="mealDrawerTitle">{{ __('shms.kit_log_meal_service') }}</h2>
                <p class="text-[11px] text-slate-300 mt-0.5 font-mono">
                    <span id="mealDrawerSlotLabel"></span> &middot; {{ $selectedDateLabel }}
                </p>
            </div>
            <button type="button" onclick="closeShmsDrawer('logMealDrawer')" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>

        <form id="mealLogForm" method="POST" action="{{ route('kitchen.meals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="meal_date" value="{{ $date }}">
            <input type="hidden" name="meal_slot" id="mealDrawerSlot" value="">

            <div id="mealDraftNotice" class="hidden p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-semibold flex items-center justify-between gap-2">
                <span>{{ __('shms.kit_draft_restored') }}</span>
                <button type="button" onclick="clearMealDraft()" class="underline font-bold cursor-pointer">{{ __('shms.clear') }}</button>
            </div>

            <div>
                <label for="mealDrawerMenu" class="block font-bold text-slate-800 mb-1">{{ __('shms.kit_menu_description') }}</label>
                <input type="text" id="mealDrawerMenu" name="menu_description" required
                       placeholder="{{ app()->getLocale() === 'sw' ? 'Mfano: Wali, maharage, mboga za majani na matunda...' : 'e.g. Rice, beans, greens & fresh fruit...' }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-[#0D9488] focus:outline-none">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="mealDrawerPortions" class="block font-bold text-slate-800">{{ __('shms.kit_portions_served') }}</label>
                    <button type="button" onclick="document.getElementById('mealDrawerPortions').value='{{ $activeHeadcount }}'"
                            class="text-[11px] font-bold text-[#0D9488] hover:underline cursor-pointer">
                        {{ app()->getLocale() === 'sw' ? 'Weka Idadi ya Wakazi' : 'Match Headcount' }} ({{ $activeHeadcount }})
                    </button>
                </div>
                <input type="number" id="mealDrawerPortions" name="portions_served" min="0" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 font-mono focus:border-[#0D9488] focus:outline-none">
            </div>

            <div>
                <label for="mealDrawerDiet" class="block font-bold text-slate-800 mb-1">{{ __('shms.kit_special_diet_notes') }}</label>
                <input type="text" id="mealDrawerDiet" name="special_diet_notes"
                       placeholder="{{ __('shms.kit_low_sugar_soft_diet') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 focus:border-[#0D9488] focus:outline-none">
            </div>

            @if($canManageInventory && $foodItems->where('current_stock', '>', 0)->isNotEmpty())
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wide text-[#0F172A]">
                                {{ app()->getLocale() === 'sw' ? 'Vyakula Vilivyotumika (Kukata Stoo)' : 'Ingredients Used (Auto-Deduct)' }}
                            </div>
                            <div class="text-[10.5px] text-slate-500">
                                {{ app()->getLocale() === 'sw' ? 'Hiari: Chagua bidhaa zilizopikwa zikatwe moja kwa moja kwenye stoo.' : 'Optional: Deduct pantry ingredients automatically when saving this meal.' }}
                            </div>
                        </div>
                        <button type="button" onclick="addMealIngredientRow()"
                                class="px-2.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-[11px] font-bold cursor-pointer whitespace-nowrap">
                            + {{ app()->getLocale() === 'sw' ? 'Ongeza' : 'Add Item' }}
                        </button>
                    </div>
                    <div id="mealIngredientsList" class="space-y-2"></div>
                </div>
            @endif

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logMealDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50 cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" id="mealDrawerSubmit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@php
    $pantryOptionsJs = $foodItems->where('current_stock', '>', 0)->map(fn ($fi) => [
        'id' => $fi->id,
        'name' => $fi->item_name,
        'unit' => $fi->unit,
        'stock' => (float) $fi->current_stock,
    ])->values()->all();
@endphp
<script>
(function () {
    const pantryOptions = @json($pantryOptionsJs);
    let mealIngIdx = 0;

    window.addMealIngredientRow = function () {
        const list = document.getElementById('mealIngredientsList');
        if (!list) return;
        const idx = mealIngIdx++;
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2 bg-white border border-slate-200 rounded-lg p-2';

        const sel = document.createElement('select');
        sel.name = 'ingredients[' + idx + '][inventory_item_id]';
        sel.required = true;
        sel.className = 'flex-1 min-w-0 rounded-md border border-slate-300 px-2 py-1.5 text-xs bg-white';
        const opt0 = document.createElement('option');
        opt0.value = '';
        opt0.textContent = 'Select pantry item...';
        sel.appendChild(opt0);
        pantryOptions.forEach(item => {
            const opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item.name + ' (' + item.stock.toFixed(1) + ' ' + item.unit + ')';
            opt.dataset.max = String(item.stock);
            opt.dataset.unit = item.unit;
            sel.appendChild(opt);
        });

        const qty = document.createElement('input');
        qty.type = 'number';
        qty.name = 'ingredients[' + idx + '][quantity]';
        qty.step = '0.5';
        qty.min = '0.1';
        qty.required = true;
        qty.placeholder = 'Qty';
        qty.className = 'w-20 rounded-md border border-slate-300 px-2 py-1.5 text-xs font-mono';

        sel.addEventListener('change', function () {
            const chosen = sel.options[sel.selectedIndex];
            if (chosen && chosen.dataset.max) {
                qty.max = chosen.dataset.max;
                qty.placeholder = chosen.dataset.unit || 'Qty';
            }
        });

        const del = document.createElement('button');
        del.type = 'button';
        del.textContent = '✕';
        del.className = 'px-2 py-1 rounded text-slate-400 hover:text-red-600 font-bold cursor-pointer';
        del.onclick = function () { row.remove(); };

        row.appendChild(sel);
        row.appendChild(qty);
        row.appendChild(del);
        list.appendChild(row);
    };

    const centreId = @json((string) $centreId);
    const mealDate = @json($date);
    const titleEdit = @json(__('shms.kit_slot_update_title'));
    const titleLog = @json(__('shms.kit_log_meal_service'));
    const confirmOverwrite = @json(__('shms.kit_confirm_overwrite'));
    const saveLabel = @json(__('shms.save'));
    const draftKeyBase = 'meal-draft-' + centreId + '-' + mealDate + '-';

    const form = document.getElementById('mealLogForm');
    const slotInput = document.getElementById('mealDrawerSlot');
    const menuInput = document.getElementById('mealDrawerMenu');
    const portionsInput = document.getElementById('mealDrawerPortions');
    const dietInput = document.getElementById('mealDrawerDiet');
    const submitBtn = document.getElementById('mealDrawerSubmit');
    const draftNotice = document.getElementById('mealDraftNotice');
    let currentSlot = '';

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
        const loggedState = btn.dataset.logged === '1';
        slotInput.value = currentSlot;
        document.getElementById('mealDrawerSlotLabel').textContent = btn.dataset.label || '';
        document.getElementById('mealDrawerTitle').textContent = loggedState ? titleEdit : titleLog;
        menuInput.value = btn.dataset.menu || '';
        portionsInput.value = btn.dataset.portions || '0';
        dietInput.value = btn.dataset.diet || '';

        if (loggedState) {
            submitBtn.setAttribute('data-confirm-title', titleEdit);
            submitBtn.setAttribute('data-confirm', confirmOverwrite);
            submitBtn.setAttribute('data-confirm-label', saveLabel);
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
        const ingList = document.getElementById('mealIngredientsList');
        if (ingList) ingList.innerHTML = '';
    };

    window.filterPantryRows = function () {
        const q = (document.getElementById('pantrySearchInput')?.value || '').toLowerCase().trim();
        const lowOnly = Boolean(document.getElementById('pantryLowOnly')?.checked);
        document.querySelectorAll('.pantry-item-row').forEach(row => {
            const matchesText = q === '' || (row.dataset.search || '').includes(q);
            const matchesLow = !lowOnly || row.dataset.low === '1';
            row.classList.toggle('hidden', !(matchesText && matchesLow));
        });
    };

    [menuInput, portionsInput, dietInput].forEach(el => {
        el?.addEventListener('input', saveMealDraft);
    });

    form?.addEventListener('submit', function () {
        clearMealDraft();
    });
})();
</script>
@endpush
