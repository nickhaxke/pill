@extends('layouts.app')

@section('title', __('shms.nav_meals') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $lowPantryCount = $foodItems->filter(fn ($fi) => $fi->current_stock <= $fi->reorder_level)->count();
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_meals') }}</h1>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                {{ $todayMeals->count() }}/{{ $mealSlots->count() }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('kitchen.meals') }}" class="flex items-center gap-2">
                <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-mono">
            </form>
            <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold">
                {{ $sw ? 'Stoo ya Jiko' : 'Kitchen Store' }} &rarr;
            </a>
        </div>
    </div>

    {{-- Compact Kitchen KPI Strip --}}
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Idadi ya Wateja' : 'Active Headcount' }}</div>
            <div class="text-xl font-bold font-mono text-slate-900 mt-0.5">{{ $activeHeadcount }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Milo Iliyorekodiwa' : 'Meals Logged' }}</div>
            <div class="text-xl font-bold font-mono text-[#0F766E] mt-0.5">{{ $todayMeals->count() }} / {{ $mealSlots->count() }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Chakula Kinachopungua' : 'Low Pantry Items' }}</div>
            <div class="text-xl font-bold font-mono {{ $lowPantryCount > 0 ? 'text-amber-600' : 'text-emerald-700' }} mt-0.5">{{ $lowPantryCount }}</div>
        </div>
    </div>

    {{-- Table 1: Daily Meal Schedule --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Ratiba ya Milo ya Siku' : 'Daily Meal Service Log' }} &mdash; {{ $date }}</span>
            <span class="text-slate-500 font-mono">{{ $activeHeadcount }} {{ $sw ? 'wateja' : 'residents' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5 px-3">{{ $sw ? 'Muda wa Mlo' : 'Meal Slot' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Hali' : 'Status' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Menyu' : 'Menu Served' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Sahani' : 'Portions' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Mlo Maalum' : 'Special Diet' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Hatua' : 'Action' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($mealSlots as $ms)
                        @php
                            $slotKey = $ms->code;
                            $slotLabel = $ms->label(app()->getLocale());
                            $logged = $todayMeals->get($slotKey);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 font-bold text-slate-900 whitespace-nowrap">{{ $slotLabel }}</td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                @if($logged)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">
                                        &#10003; {{ $sw ? 'Tayari' : 'Logged' }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 uppercase">
                                        {{ $sw ? 'Bado' : 'Pending' }}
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
                                        onclick="openMealLogDrawer(this)"
                                        class="px-3 py-1 rounded-lg text-xs font-semibold cursor-pointer {{ $logged ? 'border border-slate-300 bg-white hover:bg-slate-50 text-slate-800' : 'bg-[#0D9488] hover:bg-[#0F766E] text-white' }}">
                                    {{ $logged ? ($sw ? 'Hariri' : 'Edit') : ($sw ? 'Rekodi' : 'Log Meal') }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Table 2: Kitchen Pantry Stock --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Stoo ya Chakula Jikoni' : 'Kitchen Pantry Stock' }}</span>
            <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}" class="text-xs font-semibold text-[#0D9488] hover:underline">
                {{ $sw ? 'Dhibiti Stoo' : 'Full Pantry Ledger' }} &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5 px-3">{{ $sw ? 'Bidhaa' : 'Item' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Kiasi Kilichopo' : 'Current Stock' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Kiwango cha Chini' : 'Reorder Level' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Toa Kwa Kupikia' : 'Quick Issue Out' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($foodItems as $fi)
                        @php $low = $fi->current_stock <= $fi->reorder_level; @endphp
                        <tr class="hover:bg-slate-50/70 {{ $low ? 'bg-amber-50/40' : '' }}">
                            <td class="py-2.5 px-3 font-semibold text-slate-900">
                                {{ $fi->item_name }}
                                @if($low)
                                    <span class="ml-1.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">{{ $sw ? 'Inapungua' : 'Low' }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold {{ $low ? 'text-amber-700' : 'text-[#0F766E]' }}">
                                {{ number_format($fi->current_stock, 1) }} {{ $fi->unit }}
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono text-slate-500">
                                {{ number_format($fi->reorder_level, 1) }} {{ $fi->unit }}
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <form method="POST" action="{{ route('inventory.movements.store', $fi) }}" class="inline-flex items-center justify-end gap-1.5">
                                    @csrf
                                    <input type="hidden" name="movement_type" value="meal_issue_out">
                                    <input type="number" name="quantity" step="0.5" min="0.5" max="{{ $fi->current_stock }}" required placeholder="{{ $fi->unit }}" class="w-20 rounded border border-slate-300 px-2 py-1 font-mono bg-white text-xs">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                        - {{ $sw ? 'Toa' : 'Issue' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna bidhaa za chakula kwenye stoo ya kituo hiki bado.' : 'No kitchen stock items recorded for this centre yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Reusable Slide-Over Drawer: Log / Edit Meal Service --}}
<div id="logMealDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('logMealDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900" id="mealDrawerTitle">{{ $sw ? 'Rekodi Mlo' : 'Log Meal Service' }}</h2>
            <button type="button" onclick="closeShmsDrawer('logMealDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('kitchen.meals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="meal_date" value="{{ $date }}">
            <input type="hidden" name="meal_slot" id="mealDrawerSlot" value="">

            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between font-mono text-[11px] text-slate-600">
                <span id="mealDrawerSlotLabel"></span>
                <span>{{ $date }}</span>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Menyu Iliyopikwa *' : 'Menu Description *' }}</label>
                <input type="text" id="mealDrawerMenu" name="menu_description" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Idadi ya Sahani *' : 'Portions Served *' }}</label>
                <input type="number" id="mealDrawerPortions" name="portions_served" min="0" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelezo ya Mlo Maalum' : 'Special Diet Notes' }}</label>
                <input type="text" id="mealDrawerDiet" name="special_diet_notes" placeholder="{{ $sw ? 'Mf. Bila chumvi / sukari' : 'Low sugar / soft diet...' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logMealDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
function openMealLogDrawer(btn) {
    document.getElementById('mealDrawerSlot').value = btn.dataset.slot || '';
    document.getElementById('mealDrawerSlotLabel').textContent = btn.dataset.label || '';
    document.getElementById('mealDrawerTitle').textContent = btn.dataset.label || '';
    document.getElementById('mealDrawerMenu').value = btn.dataset.menu || '';
    document.getElementById('mealDrawerPortions').value = btn.dataset.portions || '0';
    document.getElementById('mealDrawerDiet').value = btn.dataset.diet || '';
    openShmsDrawer('logMealDrawer');
}
</script>
@endsection
