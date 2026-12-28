@extends('layouts.app')

@section('title', __('shms.nav_sub_kitchen_service') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $selectedCarbon = \Carbon\Carbon::parse($date);
    $selectedDateLabel = $selectedCarbon->format('d M Y');
    $prevDate = $selectedCarbon->copy()->subDay()->toDateString();
    $nextDate = $selectedCarbon->copy()->addDay()->toDateString();
    $isToday = $selectedCarbon->isToday();

    $todayLogs = collect($mealSlots)->map(fn ($slot) => $todayMeals->get($slot->code))->filter();
    $latestLog = $todayLogs->sortByDesc('updated_at')->first();
    $totalPortions = (int) $todayLogs->sum('portions_served');

    $lowPantryCount = $foodItems->filter(fn ($fi) => $fi->current_stock <= $fi->reorder_level)->count();

    $pantryOptionsJs = $foodItems->where('current_stock', '>', 0)->map(fn ($fi) => [
        'id' => $fi->id,
        'name' => $fi->item_name,
        'unit' => $fi->unit,
        'stock' => (float) $fi->current_stock,
    ])->values()->all();

    $slotIssuedJs = [];
    foreach ($issuesBySlot as $sKey => $mvs) {
        $slotIssuedJs[$sKey] = $mvs->map(fn ($m) => [
            'name' => $m->item?->item_name ?? 'Item',
            'qty' => (float) $m->quantity,
            'unit' => $m->item?->unit ?? '',
            'time' => $m->moved_at?->format('H:i') ?? '',
        ])->values()->all();
    }
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">

    {{-- Compact ERP Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">{{ __('shms.nav_sub_kitchen_service') }}</h1>
            @if($activeCentre)
                <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-700 font-mono text-[11px] font-bold">
                    {{ $activeCentre->code }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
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
                    {{ $sw ? 'Leo' : 'Today' }}
                </a>
            @endif

            @if($canManageInventory)
                <button type="button" onclick="openKitchenUsageModal('lunch')"
                        class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold shadow-xs cursor-pointer transition">
                    + {{ $sw ? 'Matumizi' : 'Add Usage' }}
                </button>
                <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}"
                   class="px-3 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold transition">
                    {{ $sw ? 'Stoo ya Jiko' : 'Kitchen Store' }} &rarr;
                </a>
            @endif
        </div>
    </div>

    {{-- Low Pantry Alert --}}
    @if($lowPantryCount > 0)
        <div role="alert" class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 font-semibold">
                <svg class="w-4 h-4 shrink-0 text-[#D97706]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                {{ __('shms.kit_low_pantry_alert', ['count' => $lowPantryCount]) }}
            </span>
            @if($canManageInventory)
                <a href="{{ route('inventory.index', ['category' => 'kitchen_food', 'low_stock' => 1]) }}"
                   class="px-2.5 py-1 rounded-lg bg-[#D97706] hover:bg-amber-700 text-white font-bold">
                    {{ __('shms.kit_restock_now') }}
                </a>
            @endif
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

        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] font-semibold text-[#0D9488] uppercase tracking-wide">{{ __('shms.kit_meals_logged') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0D9488]">{{ $todayMeals->count() }} / {{ $mealSlots->count() }}</span>
                <span class="text-[11px] text-slate-500">{{ $selectedDateLabel }}</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">{{ $sw ? 'Matumizi Leo' : 'Items Used Today' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $todayUsageSummary->count() }}</span>
                <span class="text-[11px] text-slate-500">{{ $totalPortions }} {{ $sw ? 'sahani' : 'portions' }}</span>
            </div>
        </div>

        <a href="{{ route('inventory.index', ['category' => 'kitchen_food', 'low_stock' => 1]) }}"
           class="bg-white border {{ $lowPantryCount > 0 ? 'border-amber-300 bg-amber-50/20' : 'border-slate-200' }} hover:border-amber-400 rounded-xl p-4 transition">
            <div class="text-[11px] font-semibold {{ $lowPantryCount > 0 ? 'text-[#D97706]' : 'text-slate-500' }} uppercase tracking-wide">{{ __('shms.kit_low_pantry_items') }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $lowPantryCount > 0 ? 'text-[#D97706]' : 'text-[#0D9488]' }}">{{ $lowPantryCount }}</span>
                <span class="text-[11px] text-slate-500">{{ $foodItems->count() }} {{ $sw ? 'bidhaa stoo' : 'in store' }}</span>
            </div>
        </a>
    </div>

    {{-- Clean 2-Tab Full-Width Workspace --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1">
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'meals']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'meals' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ $sw ? 'Milo & Matumizi ya Leo' : 'Daily Meals & Usage' }}
                    <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ $activeTab === 'meals' ? 'bg-teal-50 text-[#0D9488]' : 'bg-slate-100 text-slate-600' }}">{{ $todayMeals->count() }}/{{ $mealSlots->count() }}</span>
                </a>
                <a href="{{ route('kitchen.meals', ['centre_id' => $centreId, 'date' => $date, 'tab' => 'history']) }}"
                   class="px-3.5 py-2 text-xs font-bold border-b-2 transition {{ $activeTab === 'history' ? 'border-[#0D9488] text-[#0F172A]' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ __('shms.kit_week_history') }}
                </a>
            </div>

            @if($activeTab === 'meals' && $latestLog?->updated_at)
                <span class="text-[11px] text-slate-500 pb-2">{{ __('shms.kit_recent_log') }}: <strong class="font-mono text-slate-700">{{ $latestLog->updated_at->format('d M Y H:i') }}</strong></span>
            @endif
        </div>

        @if($activeTab === 'meals')
            {{-- Daily Meals Table (Shows Menu + Ingredients Used per Meal!) --}}
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.kit_daily_meal_service_log') }}</caption>
                    <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-3 px-4">{{ __('shms.kit_meal_slot') }}</th>
                            <th scope="col" class="py-3 px-3">{{ __('shms.status') }}</th>
                            <th scope="col" class="py-3 px-3">{{ $sw ? 'Mlo & Vyakula Vilivyotumika' : 'Menu & Ingredients Used' }}</th>
                            <th scope="col" class="py-3 px-3 text-right">{{ __('shms.kit_portions') }}</th>
                            <th scope="col" class="py-3 px-4 text-right">{{ __('shms.kit_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($mealSlots as $ms)
                            @php
                                $slotKey = $ms->code;
                                $slotLabel = $ms->label(app()->getLocale());
                                $logged = $todayMeals->get($slotKey);
                                $slotMvs = $issuesBySlot[$slotKey] ?? collect();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4 align-top font-bold text-[#0F172A] whitespace-nowrap">{{ $slotLabel }}</td>
                                <td class="py-3.5 px-3 align-top whitespace-nowrap">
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
                                <td class="py-3.5 px-3 align-top space-y-1.5">
                                    <div class="font-semibold text-slate-800">{{ $logged?->menu_description ?? '—' }}</div>
                                    @if($logged?->special_diet_notes)
                                        <div class="inline-block px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-900 text-[10.5px]">
                                            {{ __('shms.kit_special_diet') }}: {{ $logged->special_diet_notes }}
                                        </div>
                                    @endif
                                    @if($slotMvs->isNotEmpty())
                                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                            <span class="text-[10px] font-bold uppercase text-slate-400">{{ $sw ? 'Matumizi:' : 'Used:' }}</span>
                                            @foreach($slotMvs as $sm)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-700 font-mono text-[10.5px]">
                                                    <strong class="font-sans font-semibold text-slate-800">{{ $sm->item?->item_name }}</strong>
                                                    <span class="text-[#0D9488] font-bold">-{{ number_format((float) $sm->quantity, 1) }} {{ $sm->item?->unit }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 align-top text-right font-mono whitespace-nowrap">
                                    @if($logged)
                                        <span class="font-bold text-[#0D9488]">{{ $logged->portions_served }}</span>
                                        <span class="text-slate-400 text-[11px]">/ {{ $activeHeadcount }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                                    <button type="button"
                                            data-slot="{{ $slotKey }}"
                                            data-label="{{ $slotLabel }}"
                                            data-menu="{{ $logged?->menu_description ?? '' }}"
                                            data-portions="{{ $logged?->portions_served ?? $activeHeadcount }}"
                                            data-diet="{{ $logged?->special_diet_notes ?? '' }}"
                                            data-logged="{{ $logged ? '1' : '0' }}"
                                            onclick="openMealModal(this)"
                                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition {{ $logged ? 'border border-slate-300 bg-white hover:bg-slate-50 text-slate-800' : 'bg-[#0D9488] hover:bg-[#0F766E] text-white' }}">
                                        {{ $logged ? ($sw ? 'Hariri / Ongeza Matumizi' : 'Edit / Add Usage') : ($sw ? 'Rekodi Mlo & Matumizi' : 'Log Meal & Usage') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Today's Kitchen Usage Log & Summary --}}
            <div class="border-t border-slate-200 bg-slate-50/70 px-4 py-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs font-extrabold text-[#0F172A] uppercase tracking-wide">
                        {{ $sw ? 'Matumizi Yote ya Jiko Leo' : "Today's Kitchen Usage Log" }} ({{ $selectedDateLabel }})
                    </div>
                    <div class="flex items-center gap-2">
                        @if($canManageInventory)
                            <button type="button" onclick="openKitchenUsageModal('general')"
                                    class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-[11px] font-bold cursor-pointer">
                                + {{ $sw ? 'Ongeza Matumizi' : 'Add Usage' }}
                            </button>
                            <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}" class="text-[11px] font-bold text-[#0F172A] hover:underline">
                                {{ $sw ? 'Stoo & Reconcile' : 'Store & Reconcile' }} &rarr;
                            </a>
                        @endif
                    </div>
                </div>

                @if($todayIssues->isNotEmpty())
                    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-[10.5px] uppercase text-slate-500 border-b border-slate-200">
                                    <tr>
                                        <th class="py-2 px-3">{{ $sw ? 'Muda' : 'Time' }}</th>
                                        <th class="py-2 px-3">{{ $sw ? 'Bidhaa' : 'Item' }}</th>
                                        <th class="py-2 px-3">{{ $sw ? 'Matumizi / Mlo' : 'Used For' }}</th>
                                        <th class="py-2 px-3 text-right">{{ $sw ? 'Kiasi Kilichotumika' : 'Qty Used' }}</th>
                                        <th class="py-2 px-3 text-right">{{ $sw ? 'Salio Stoo' : 'Store Balance' }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($todayIssues as $iss)
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="py-2 px-3 font-mono text-slate-500 whitespace-nowrap">{{ $iss->moved_at?->format('H:i') }}</td>
                                            <td class="py-2 px-3 font-bold text-[#0F172A]">{{ $iss->item?->item_name }}</td>
                                            <td class="py-2 px-3 text-slate-600">{{ $iss->note ?: 'Kitchen Issue' }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-bold text-[#DC2626] whitespace-nowrap">-{{ number_format((float) $iss->quantity, 1) }} {{ $iss->item?->unit }}</td>
                                            <td class="py-2 px-3 text-right font-mono font-semibold text-[#0D9488] whitespace-nowrap">{{ number_format((float) ($iss->item?->current_stock ?? 0), 1) }} {{ $iss->item?->unit }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="rounded-lg border border-dashed border-slate-300 bg-white px-4 py-5 text-center text-xs text-slate-400">
                        {{ $sw ? 'Hakuna matumizi ya jiko yaliyorekodiwa leo. Bofya "+ Weka Matumizi ya Leo" kuanza.' : 'No kitchen usage logged yet today. Click "+ Record Kitchen Usage" to add items used.' }}
                    </div>
                @endif
            </div>

        @else
            {{-- TAB 2: 7-DAY HISTORY + Chart #7a (7-Day Portions Bar) --}}
            @php
                $portionBars = collect($weekHistory)->reverse()->map(fn ($d) => [
                    'label' => \Carbon\Carbon::parse($d['date'])->format('D'),
                    'value' => (int) ($d['portions'] ?? 0),
                    'tone' => ($d['logged'] ?? 0) >= max(1, $mealSlots->count()) ? 'teal' : 'amber',
                ])->values()->all();
            @endphp
            @if(!empty($portionBars))
                <div class="p-4 border-b border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ __('shms.dash_chart_portions') }}</h2>
                        <span class="font-mono text-[11px] text-slate-400">7d</span>
                    </div>
                    <x-charts.bar-group :items="$portionBars" mode="vertical" :height="104" />
                </div>
            @endif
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
                            @php $pct = $mealSlots->count() > 0 ? round(($day['logged'] / $mealSlots->count()) * 100) : 0; @endphp
                            <tr class="hover:bg-slate-50/70 {{ $day['date'] === $date ? 'bg-teal-50/40' : '' }}">
                                <td class="py-3 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                    {{ $day['label'] }}
                                    @if($day['date'] === $date)
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded bg-teal-100 text-[#0D9488] text-[10px] font-sans font-bold uppercase">{{ $sw ? 'Imechaguliwa' : 'Selected' }}</span>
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

{{-- ===================================================================== --}}
{{-- CENTERED POP-UP MODAL: LOG MEAL & KITCHEN USAGE (MATUMIZI)            --}}
{{-- ===================================================================== --}}
<div id="logMealModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="mealModalTitle">
    <div onclick="closeMealModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>

    <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
        {{-- Modal Header --}}
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between gap-3 shrink-0">
            <div>
                <h2 class="text-sm font-extrabold" id="mealModalTitle">{{ __('shms.kit_log_meal_service') }}</h2>
                <p class="text-[11px] text-slate-300 mt-0.5 font-mono">
                    <span id="mealModalSlotLabel"></span> &middot; {{ $selectedDateLabel }} &middot; {{ $activeHeadcount }} {{ __('shms.kit_residents') }}
                </p>
            </div>
            <button type="button" onclick="closeMealModal()" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">✕</button>
        </div>

        {{-- Modal Body --}}
        <form id="mealLogForm" method="POST" action="{{ route('kitchen.meals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-5 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="meal_date" value="{{ $date }}">
            <input type="hidden" name="meal_slot" id="mealModalSlot" value="">

            {{-- Section 1: Meal Info --}}
            <div class="grid sm:grid-cols-12 gap-3">
                <div class="sm:col-span-8">
                    <label for="mealModalMenu" class="block font-bold text-slate-800 mb-1">{{ __('shms.kit_menu_description') }}</label>
                    <input type="text" id="mealModalMenu" name="menu_description" required
                           placeholder="{{ $sw ? 'Mfano: Wali, maharage, mboga za majani na matunda...' : 'e.g. Rice, beans, greens & fresh fruit...' }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:outline-none">
                </div>
                <div class="sm:col-span-4">
                    <div class="flex items-center justify-between mb-1">
                        <label for="mealModalPortions" class="block font-bold text-slate-800">{{ __('shms.kit_portions_served') }}</label>
                        <button type="button" onclick="document.getElementById('mealModalPortions').value='{{ $activeHeadcount }}'"
                                class="text-[10.5px] font-bold text-[#0D9488] hover:underline cursor-pointer">
                            ={{ $activeHeadcount }}
                        </button>
                    </div>
                    <input type="number" id="mealModalPortions" name="portions_served" min="0" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] focus:outline-none">
                </div>
                <div class="sm:col-span-12">
                    <label for="mealModalDiet" class="block font-semibold text-slate-700 mb-1">{{ __('shms.kit_special_diet_notes') }}</label>
                    <input type="text" id="mealModalDiet" name="special_diet_notes"
                           placeholder="{{ __('shms.kit_low_sugar_soft_diet') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-[#0D9488] focus:outline-none">
                </div>
            </div>

            {{-- Section 2: Matumizi ya Mlo Huu (Interactive Add-to-List Pop-Up Section) --}}
            @if($canManageInventory)
                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-extrabold text-[#0F172A] uppercase tracking-wide">
                            {{ $sw ? 'Matumizi ya Vyakula (Auto-Deduct)' : 'Ingredients Used (Auto-Deduct)' }}
                        </h3>
                    </div>

                    {{-- Already-issued items for this slot (when editing an existing meal) --}}
                    <div id="alreadyIssuedBox" class="hidden rounded-lg bg-teal-50/70 border border-teal-200 p-2.5 space-y-1">
                        <div class="text-[10.5px] font-bold text-[#0D9488] uppercase">{{ $sw ? 'Matumizi Tayari Yameshatolewa Kwa Mlo Huu:' : 'Already Issued for This Meal Today:' }}</div>
                        <div id="alreadyIssuedList" class="flex flex-wrap gap-1.5"></div>
                    </div>

                    @if(count($pantryOptionsJs) > 0)
                        {{-- Fast Add Bar --}}
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                            <select id="usagePickerItem" onchange="syncUsagePickerUnit()"
                                    class="flex-1 min-w-[180px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium focus:border-[#0D9488] focus:outline-none">
                                <option value="">-- {{ $sw ? 'Chagua bidhaa kutoka stoo...' : 'Select kitchen store item...' }} --</option>
                                @foreach($pantryOptionsJs as $po)
                                    <option value="{{ $po['id'] }}" data-name="{{ $po['name'] }}" data-unit="{{ $po['unit'] }}" data-stock="{{ $po['stock'] }}">
                                        {{ $po['name'] }} ({{ number_format($po['stock'], 1) }} {{ $po['unit'] }} available)
                                    </option>
                                @endforeach
                            </select>

                            <div class="relative w-28 shrink-0">
                                <input type="number" id="usagePickerQty" step="0.5" min="0.1" placeholder="Qty"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();addUsageItemToList();}"
                                       class="w-full rounded-lg border border-slate-300 bg-white pl-2.5 pr-9 py-2 text-xs font-mono focus:border-[#0D9488] focus:outline-none">
                                <span id="usagePickerUnit" class="absolute right-2.5 top-2 text-[10.5px] font-mono text-slate-400"></span>
                            </div>

                            <button type="button" onclick="addUsageItemToList()"
                                    class="px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-bold cursor-pointer whitespace-nowrap shrink-0">
                                + {{ $sw ? 'Ongeza' : 'Add' }}
                            </button>
                        </div>

                        <div id="usagePickerError" class="hidden text-[11px] font-semibold text-[#DC2626]"></div>

                        {{-- Live Added Usage List --}}
                        <div id="usageTableWrap" class="hidden rounded-lg border border-slate-200 bg-white overflow-hidden">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-100 text-[10.5px] uppercase text-slate-500">
                                    <tr>
                                        <th class="py-2 px-3">{{ $sw ? 'Bidhaa' : 'Item' }}</th>
                                        <th class="py-2 px-3 text-right">{{ $sw ? 'Kiasi' : 'Qty Used' }}</th>
                                        <th class="py-2 px-3 text-right">{{ $sw ? 'Kitakachobaki' : 'Balance After' }}</th>
                                        <th class="py-2 px-2 text-right"></th>
                                    </tr>
                                </thead>
                                <tbody id="usageTableBody" class="divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                        <div id="usageHiddenInputs"></div>
                    @else
                        <div class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                            {{ $sw ? 'Hakuna bidhaa zenye salio kwenye Stoo ya Jiko kwa sasa.' : 'No kitchen store items currently have positive stock.' }}
                        </div>
                    @endif
                </div>
            @endif

            {{-- Modal Footer --}}
            <div class="pt-3 border-t border-slate-200 flex items-center justify-between gap-2">
                <span id="usageCountHint" class="text-[11px] font-semibold text-slate-500"></span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeMealModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50 cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" id="mealModalSubmit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                        {{ $sw ? 'Hifadhi Mlo & Kata Stoo' : 'Save Meal & Issue Stock' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ===================================================================== --}}
{{-- DEDICATED CENTERED POP-UP MODAL: RECORD ALL KITCHEN USAGE TODAY       --}}
{{-- ===================================================================== --}}
@if($canManageInventory)
<div id="kitchenUsageModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="kuModalTitle">
    <div onclick="closeKitchenUsageModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>

    <div class="relative w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between gap-3 shrink-0">
            <div>
                <h2 class="text-sm font-extrabold" id="kuModalTitle">{{ $sw ? 'Weka Matumizi ya Jiko Leo' : 'Record Kitchen Usage Today' }}</h2>
                <p class="text-[11px] text-slate-300 mt-0.5 font-mono">{{ $selectedDateLabel }} &middot; {{ $sw ? 'Vitu vitakatwa moja kwa moja kwenye Stoo ya Jiko' : 'Items added here are deducted directly from Kitchen Store' }}</p>
            </div>
            <button type="button" onclick="closeKitchenUsageModal()" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">✕</button>
        </div>

        <form id="kitchenUsageForm" method="POST" action="{{ route('kitchen.usage.store') }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs" onsubmit="return validateKuSubmit()">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="meal_date" value="{{ $date }}">

            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label for="kuMealSlot" class="block font-bold text-slate-800 mb-1">{{ $sw ? 'Kwa Ajili ya Mlo / Matumizi' : 'For Meal / Purpose' }}</label>
                    <select id="kuMealSlot" name="meal_slot" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                        <option value="breakfast">{{ $sw ? 'Chai / Asubuhi (Breakfast)' : 'Breakfast' }}</option>
                        <option value="lunch" selected>{{ $sw ? 'Chakula cha Mchana (Lunch)' : 'Lunch' }}</option>
                        <option value="dinner">{{ $sw ? 'Chakula cha Jioni (Dinner)' : 'Dinner' }}</option>
                        <option value="fruits_special">{{ $sw ? 'Matunda & Chakula Maalum' : 'Fruits & Special Diet' }}</option>
                        <option value="general">{{ $sw ? 'Matumizi ya Jumla Jikoni' : 'General Kitchen (Tea / Gas / Spices)' }}</option>
                    </select>
                </div>
                <div>
                    <label for="kuNote" class="block font-bold text-slate-800 mb-1">{{ $sw ? 'Maelezo Mafupi (Hiari)' : 'Short Note (Optional)' }}</label>
                    <input type="text" id="kuNote" name="note" placeholder="{{ $sw ? 'Mfano: Wali maharage mchana...' : 'e.g. Afternoon cooking...' }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 space-y-3">
                <div class="text-[11px] font-bold uppercase tracking-wide text-[#0F172A]">
                    {{ $sw ? 'Ongeza Bidhaa Zilizotumika' : 'Add Items Used' }}
                </div>

                @if(count($pantryOptionsJs) > 0)
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <select id="kuPickerItem" onchange="syncKuUnit()"
                                class="flex-1 min-w-[180px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium">
                            <option value="">-- {{ $sw ? 'Chagua bidhaa kutoka stoo...' : 'Select kitchen store item...' }} --</option>
                            @foreach($pantryOptionsJs as $po)
                                <option value="{{ $po['id'] }}" data-unit="{{ $po['unit'] }}" data-stock="{{ $po['stock'] }}">
                                    {{ $po['name'] }} ({{ number_format($po['stock'], 1) }} {{ $po['unit'] }} available)
                                </option>
                            @endforeach
                        </select>

                        <div class="relative w-28 shrink-0">
                            <input type="number" id="kuPickerQty" step="0.5" min="0.1" placeholder="Qty"
                                   onkeydown="if(event.key==='Enter'){event.preventDefault();addKuRow();}"
                                   class="w-full rounded-lg border border-slate-300 bg-white pl-2.5 pr-9 py-2 text-xs font-mono">
                            <span id="kuPickerUnit" class="absolute right-2.5 top-2 text-[10.5px] font-mono text-slate-400"></span>
                        </div>

                        <button type="button" onclick="addKuRow()"
                                class="px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-bold cursor-pointer whitespace-nowrap shrink-0">
                            + {{ $sw ? 'Ongeza' : 'Add' }}
                        </button>
                    </div>

                    <div id="kuError" class="hidden text-[11px] font-semibold text-[#DC2626]"></div>

                    <div id="kuTableWrap" class="hidden rounded-lg border border-slate-200 bg-white overflow-hidden">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-100 text-[10.5px] uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 px-3">{{ $sw ? 'Bidhaa' : 'Item' }}</th>
                                    <th class="py-2 px-3 text-right">{{ $sw ? 'Kiasi' : 'Qty Used' }}</th>
                                    <th class="py-2 px-3 text-right">{{ $sw ? 'Salio Baada' : 'Balance After' }}</th>
                                    <th class="py-2 px-2"></th>
                                </tr>
                            </thead>
                            <tbody id="kuTableBody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                    <div id="kuHiddenInputs"></div>
                @else
                    <div class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                        {{ $sw ? 'Hakuna bidhaa zenye salio kwenye stoo kwa sasa.' : 'No kitchen items currently have available stock.' }}
                    </div>
                @endif
            </div>

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" onclick="closeKitchenUsageModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50 cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                    {{ $sw ? 'Hifadhi & Kata Stoo' : 'Save & Deduct from Store' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const pantryItems = @json($pantryOptionsJs);
    const slotIssuedMap = @json($slotIssuedJs);
    const titleEdit = @json(__('shms.kit_slot_update_title'));
    const titleLog = @json(__('shms.kit_log_meal_service'));

    let pendingUsage = []; // [{id, name, unit, stock, qty}]

    function escHtml(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function renderUsageList() {
        const wrap = document.getElementById('usageTableWrap');
        const tbody = document.getElementById('usageTableBody');
        const hidden = document.getElementById('usageHiddenInputs');
        const hint = document.getElementById('usageCountHint');
        if (!wrap || !tbody || !hidden) return;

        if (pendingUsage.length === 0) {
            wrap.classList.add('hidden');
            tbody.innerHTML = '';
            hidden.innerHTML = '';
            if (hint) hint.textContent = '';
            return;
        }

        wrap.classList.remove('hidden');
        tbody.innerHTML = pendingUsage.map((row, idx) => {
            const after = Math.max(0, row.stock - row.qty);
            return '<tr>'
                + '<td class="py-2 px-3 font-bold text-[#0F172A]">' + escHtml(row.name) + '</td>'
                + '<td class="py-2 px-3 text-right font-mono font-bold text-[#DC2626]">-' + row.qty.toFixed(1) + ' ' + escHtml(row.unit) + '</td>'
                + '<td class="py-2 px-3 text-right font-mono text-slate-600">' + after.toFixed(1) + ' ' + escHtml(row.unit) + '</td>'
                + '<td class="py-2 px-2 text-right"><button type="button" onclick="removeUsageRow(' + idx + ')" class="px-1.5 py-0.5 rounded text-slate-400 hover:text-red-600 font-bold cursor-pointer">✕</button></td>'
                + '</tr>';
        }).join('');

        hidden.innerHTML = pendingUsage.map((row, idx) =>
            '<input type="hidden" name="ingredients[' + idx + '][inventory_item_id]" value="' + row.id + '">'
            + '<input type="hidden" name="ingredients[' + idx + '][quantity]" value="' + row.qty + '">'
        ).join('');

        if (hint) {
            hint.textContent = pendingUsage.length + ' item(s) will be deducted from Kitchen Store on Save.';
        }
    }

    window.syncUsagePickerUnit = function () {
        const sel = document.getElementById('usagePickerItem');
        const unitEl = document.getElementById('usagePickerUnit');
        const qtyEl = document.getElementById('usagePickerQty');
        if (!sel || !unitEl) return;
        const opt = sel.options[sel.selectedIndex];
        unitEl.textContent = opt?.dataset?.unit || '';
        if (qtyEl && opt?.dataset?.stock) {
            qtyEl.max = opt.dataset.stock;
            qtyEl.focus();
        }
    };

    window.addUsageItemToList = function () {
        const sel = document.getElementById('usagePickerItem');
        const qtyEl = document.getElementById('usagePickerQty');
        const errEl = document.getElementById('usagePickerError');
        if (!sel || !qtyEl) return;
        if (errEl) { errEl.classList.add('hidden'); errEl.textContent = ''; }

        const id = Number(sel.value);
        const qty = parseFloat(qtyEl.value || '0');
        const item = pantryItems.find(p => Number(p.id) === id);

        if (!item) {
            if (errEl) { errEl.textContent = 'Select a kitchen item first.'; errEl.classList.remove('hidden'); }
            return;
        }
        if (!(qty > 0)) {
            if (errEl) { errEl.textContent = 'Enter a valid quantity greater than 0.'; errEl.classList.remove('hidden'); }
            return;
        }

        const existing = pendingUsage.find(u => u.id === id);
        const combinedQty = (existing ? existing.qty : 0) + qty;
        if (combinedQty > item.stock) {
            if (errEl) {
                errEl.textContent = 'Insufficient stock for ' + item.name + ' (Available: ' + item.stock.toFixed(1) + ' ' + item.unit + ').';
                errEl.classList.remove('hidden');
            }
            return;
        }

        if (existing) {
            existing.qty = Math.round(combinedQty * 100) / 100;
        } else {
            pendingUsage.push({ id: item.id, name: item.name, unit: item.unit, stock: item.stock, qty: qty });
        }

        sel.value = '';
        qtyEl.value = '';
        const unitEl = document.getElementById('usagePickerUnit');
        if (unitEl) unitEl.textContent = '';
        renderUsageList();
    };

    window.removeUsageRow = function (idx) {
        pendingUsage.splice(idx, 1);
        renderUsageList();
    };

    window.openMealModal = function (btn) {
        const slot = btn.dataset.slot || '';
        const loggedState = btn.dataset.logged === '1';

        document.getElementById('mealModalSlot').value = slot;
        document.getElementById('mealModalSlotLabel').textContent = btn.dataset.label || '';
        document.getElementById('mealModalTitle').textContent = loggedState ? titleEdit : titleLog;
        document.getElementById('mealModalMenu').value = btn.dataset.menu || '';
        document.getElementById('mealModalPortions').value = btn.dataset.portions || '0';
        document.getElementById('mealModalDiet').value = btn.dataset.diet || '';

        // Reset pending list & show already-issued items for this slot
        pendingUsage = [];
        renderUsageList();
        const errEl = document.getElementById('usagePickerError');
        if (errEl) errEl.classList.add('hidden');

        const issued = slotIssuedMap[slot] || [];
        const issuedBox = document.getElementById('alreadyIssuedBox');
        const issuedList = document.getElementById('alreadyIssuedList');
        if (issuedBox && issuedList) {
            if (issued.length > 0) {
                issuedBox.classList.remove('hidden');
                issuedList.innerHTML = issued.map(i =>
                    '<span class="px-2 py-0.5 rounded bg-white border border-teal-200 text-slate-700 font-mono text-[10.5px]">'
                    + '<strong class="font-sans">' + escHtml(i.name) + '</strong> '
                    + '<span class="text-[#0D9488] font-bold">-' + Number(i.qty).toFixed(1) + ' ' + escHtml(i.unit) + '</span>'
                    + (i.time ? ' <span class="text-slate-400">(' + escHtml(i.time) + ')</span>' : '')
                    + '</span>'
                ).join('');
            } else {
                issuedBox.classList.add('hidden');
                issuedList.innerHTML = '';
            }
        }

        document.getElementById('logMealModal').classList.remove('hidden');
    };

    window.closeMealModal = function () {
        document.getElementById('logMealModal').classList.add('hidden');
    };

    // Dedicated Kitchen Usage Pop-Up Modal Logic
    let kuRows = [];

    function renderKuList() {
        const wrap = document.getElementById('kuTableWrap');
        const tbody = document.getElementById('kuTableBody');
        const hidden = document.getElementById('kuHiddenInputs');
        if (!wrap || !tbody || !hidden) return;
        if (kuRows.length === 0) {
            wrap.classList.add('hidden');
            tbody.innerHTML = '';
            hidden.innerHTML = '';
            return;
        }
        wrap.classList.remove('hidden');
        tbody.innerHTML = kuRows.map((row, idx) => {
            const after = Math.max(0, row.stock - row.qty);
            return '<tr>'
                + '<td class="py-2 px-3 font-bold text-[#0F172A]">' + escHtml(row.name) + '</td>'
                + '<td class="py-2 px-3 text-right font-mono font-bold text-[#DC2626]">-' + row.qty.toFixed(1) + ' ' + escHtml(row.unit) + '</td>'
                + '<td class="py-2 px-3 text-right font-mono text-slate-600">' + after.toFixed(1) + ' ' + escHtml(row.unit) + '</td>'
                + '<td class="py-2 px-2 text-right"><button type="button" onclick="removeKuRow(' + idx + ')" class="px-1.5 py-0.5 rounded text-slate-400 hover:text-red-600 font-bold cursor-pointer">✕</button></td>'
                + '</tr>';
        }).join('');
        hidden.innerHTML = kuRows.map((row, idx) =>
            '<input type="hidden" name="ingredients[' + idx + '][inventory_item_id]" value="' + row.id + '">'
            + '<input type="hidden" name="ingredients[' + idx + '][quantity]" value="' + row.qty + '">'
        ).join('');
    }

    window.openKitchenUsageModal = function (defaultSlot) {
        const modal = document.getElementById('kitchenUsageModal');
        if (!modal) return;
        const slotEl = document.getElementById('kuMealSlot');
        if (slotEl && defaultSlot) slotEl.value = defaultSlot;
        kuRows = [];
        renderKuList();
        const err = document.getElementById('kuError');
        if (err) err.classList.add('hidden');
        modal.classList.remove('hidden');
    };

    window.closeKitchenUsageModal = function () {
        const modal = document.getElementById('kitchenUsageModal');
        if (modal) modal.classList.add('hidden');
    };

    window.syncKuUnit = function () {
        const sel = document.getElementById('kuPickerItem');
        const unitEl = document.getElementById('kuPickerUnit');
        const qtyEl = document.getElementById('kuPickerQty');
        const opt = sel?.options[sel.selectedIndex];
        if (unitEl) unitEl.textContent = opt?.dataset?.unit || '';
        if (qtyEl && opt?.dataset?.stock) {
            qtyEl.max = opt.dataset.stock;
            qtyEl.focus();
        }
    };

    window.addKuRow = function () {
        const sel = document.getElementById('kuPickerItem');
        const qtyEl = document.getElementById('kuPickerQty');
        const err = document.getElementById('kuError');
        if (!sel || !qtyEl) return;
        if (err) { err.classList.add('hidden'); err.textContent = ''; }

        const id = Number(sel.value);
        const qty = parseFloat(qtyEl.value || '0');
        const item = pantryItems.find(p => Number(p.id) === id);
        if (!item) {
            if (err) { err.textContent = 'Please select an item from Kitchen Store.'; err.classList.remove('hidden'); }
            return;
        }
        if (!(qty > 0)) {
            if (err) { err.textContent = 'Enter a quantity greater than 0.'; err.classList.remove('hidden'); }
            return;
        }
        const existing = kuRows.find(r => r.id === id);
        const total = (existing ? existing.qty : 0) + qty;
        if (total > item.stock) {
            if (err) { err.textContent = 'Insufficient stock for ' + item.name + ' (Available: ' + item.stock.toFixed(1) + ' ' + item.unit + ').'; err.classList.remove('hidden'); }
            return;
        }
        if (existing) existing.qty = Math.round(total * 100) / 100;
        else kuRows.push({ id: item.id, name: item.name, unit: item.unit, stock: item.stock, qty: qty });

        sel.value = '';
        qtyEl.value = '';
        const unitEl = document.getElementById('kuPickerUnit');
        if (unitEl) unitEl.textContent = '';
        renderKuList();
    };

    window.removeKuRow = function (idx) {
        kuRows.splice(idx, 1);
        renderKuList();
    };

    window.validateKuSubmit = function () {
        if (kuRows.length === 0) {
            // Auto-add current picker selection if user forgot to click + Add
            const sel = document.getElementById('kuPickerItem');
            const qtyEl = document.getElementById('kuPickerQty');
            if (sel && sel.value && parseFloat(qtyEl?.value || '0') > 0) {
                addKuRow();
            }
        }
        if (kuRows.length === 0) {
            const err = document.getElementById('kuError');
            if (err) { err.textContent = 'Add at least one item used before saving.'; err.classList.remove('hidden'); }
            return false;
        }
        return true;
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeMealModal();
            closeKitchenUsageModal();
        }
    });
})();
</script>
@endpush
