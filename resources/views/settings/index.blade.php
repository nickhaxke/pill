@extends('layouts.app')

@section('title', __('shms.nav_settings') . ' — SHMS')

@section('content')
@php $sw = app()->getLocale() === 'sw'; @endphp
<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#0B1F3A]">{{ __('shms.nav_settings') }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('settings.index', ['tab' => 'lookups', 'group' => $activeGroup]) }}" class="px-3.5 py-2 rounded-lg text-xs font-bold border {{ $tab === 'lookups' ? 'bg-[#0B1F3A] text-white border-[#0B1F3A]' : 'bg-white text-slate-700 border-slate-200' }}">
                {{ $sw ? 'Orodha za Msingi' : 'Master Lookups' }}
            </a>
            <a href="{{ route('settings.index', ['tab' => 'centres']) }}" class="px-3.5 py-2 rounded-lg text-xs font-bold border {{ $tab === 'centres' ? 'bg-[#0B1F3A] text-white border-[#0B1F3A]' : 'bg-white text-slate-700 border-slate-200' }}">
                {{ $sw ? 'Vituo & Vitanda' : 'Centres & Beds' }}
            </a>
            <a href="{{ route('settings.index', ['tab' => 'policies']) }}" class="px-3.5 py-2 rounded-lg text-xs font-bold border {{ $tab === 'policies' ? 'bg-[#0B1F3A] text-white border-[#0B1F3A]' : 'bg-white text-slate-700 border-slate-200' }}">
                {{ $sw ? 'Ada & Sheria' : 'Fees & Policies' }}
            </a>
        </div>
    </div>

    @if($tab === 'lookups')
        <div class="grid lg:grid-cols-4 gap-5">
            {{-- Lookup Category Menu --}}
            <div class="bg-white border border-slate-200 rounded-xl p-2 lg:p-3 flex lg:flex-col gap-1 lg:space-y-1 h-fit overflow-x-auto">
                @foreach($groups as $key => $labels)
                    <a href="{{ route('settings.index', ['tab' => 'lookups', 'group' => $key]) }}"
                       class="shrink-0 whitespace-nowrap px-3 py-2 rounded-lg text-xs font-semibold {{ $activeGroup === $key ? 'bg-[#0D9488] text-white' : 'text-slate-700 hover:bg-slate-50' }}">
                        {{ $sw ? $labels['sw'] : $labels['en'] }}
                    </a>
                @endforeach
            </div>

            {{-- Active Lookup Table & Creator --}}
            <div class="lg:col-span-3 space-y-4">
                <form method="POST" action="{{ route('settings.lookups.store') }}" class="bg-white border border-slate-200 rounded-xl p-4 grid sm:grid-cols-6 gap-2.5 items-end text-xs">
                    @csrf
                    <input type="hidden" name="group_key" value="{{ $activeGroup }}">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-600 mb-1">English Label *</label>
                        <input type="text" name="label_en" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-600 mb-1">Kiswahili Label</label>
                        <input type="text" name="label_sw" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>

                    @if($activeGroup === 'stay_program')
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Months *</label>
                            <input type="number" name="months" value="3" min="1" max="36" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    @elseif($activeGroup === 'screening_test')
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Timing *</label>
                            <select name="timing" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="same_day">Same-Day (On-Site)</option>
                                <option value="follow_up">Essential Lab</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Gender Scope</label>
                            <select name="gender_scope" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="all">All Clients</option>
                                <option value="male">Male Only</option>
                                <option value="female">Female Only</option>
                            </select>
                        </div>
                    @else
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Order</label>
                            <input type="number" name="sort_order" value="10" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    @endif

                    <button type="submit" class="py-2 px-4 rounded-lg bg-[#0B1F3A] text-white font-bold cursor-pointer">
                        + {{ $sw ? 'Ongeza' : 'Add Item' }}
                    </button>
                </form>

                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-4">Code</th>
                                <th class="py-2.5 px-4">English</th>
                                <th class="py-2.5 px-4">Kiswahili</th>
                                @if(in_array($activeGroup, ['stay_program', 'screening_test'], true))
                                    <th class="py-2.5 px-4">Rule</th>
                                @endif
                                <th class="py-2.5 px-4 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($lookups as $item)
                                <tr>
                                    <td class="py-2.5 px-4 font-mono text-slate-500">{{ $item->code }}</td>
                                    <td class="py-2.5 px-4 font-semibold text-[#0B1F3A]">{{ $item->label_en }}</td>
                                    <td class="py-2.5 px-4 text-slate-600">{{ $item->label_sw }}</td>
                                    @if($activeGroup === 'stay_program')
                                        <td class="py-2.5 px-4 font-mono font-bold text-[#0F766E]">{{ $item->meta['months'] ?? 3 }} months</td>
                                    @elseif($activeGroup === 'screening_test')
                                        <td class="py-2.5 px-4 uppercase font-mono">
                                            <span class="px-2 py-0.5 rounded {{ ($item->meta['timing'] ?? '') === 'same_day' ? 'bg-teal-50 text-[#0F766E]' : 'bg-amber-50 text-amber-800' }}">
                                                {{ ($item->meta['timing'] ?? 'same_day') === 'same_day' ? 'Same-Day' : 'Follow-Up Lab' }}
                                            </span>
                                        </td>
                                    @endif
                                    <td class="py-2.5 px-4 text-right">
                                        <form method="POST" action="{{ route('settings.lookups.toggle', $item) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded font-bold uppercase cursor-pointer {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                                {{ $item->is_active ? 'Active' : 'Disabled' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    @elseif($tab === 'centres')
        <div class="grid lg:grid-cols-3 gap-5">
            <form method="POST" action="{{ route('settings.centres.store') }}" class="bg-white border border-slate-200 rounded-xl p-5 space-y-3 h-fit text-xs">
                @csrf
                <h2 class="font-bold text-[#0B1F3A] text-sm uppercase border-b border-slate-100 pb-2">+ {{ $sw ? 'Kituo / Kitengo Kipya' : 'New Centre / Unit' }}</h2>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Code *</label>
                        <input type="text" name="code" required placeholder="ARUSHA-01" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Region *</label>
                        <input type="text" name="region" required placeholder="Arusha" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Name *</label>
                    <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Tier / Kitengo *</label>
                        <select name="tier" required class="w-full rounded-lg border border-slate-300 px-2 py-2 bg-white">
                            <option value="standard_men">Standard (Wanaume / Men)</option>
                            <option value="standard_women">Standard (Wanawake / Women)</option>
                            <option value="vip">VIP Suite</option>
                            <option value="mixed">Mixed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Bed Capacity *</label>
                        <input type="number" name="bed_capacity" value="20" min="1" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono">
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Save Centre</button>
            </form>

            <div class="lg:col-span-2 space-y-3">
                @foreach($centres as $c)
                    <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono font-bold px-2 py-0.5 rounded bg-[#0B1F3A] text-white">{{ $c->code }}</span>
                                <span class="font-bold text-sm text-[#0B1F3A] ml-1">{{ $c->name }}</span>
                            </div>
                            <span class="font-mono text-slate-500">{{ strtoupper($c->tier) }} &bull; Beds: {{ $c->beds->count() }}/{{ $c->bed_capacity }}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5 font-mono">
                            @foreach($c->beds as $bed)
                                <form method="POST" action="{{ route('settings.beds.toggle', $bed) }}" class="inline">
                                    @csrf
                                    <button type="submit" title="{{ $bed->status === 'occupied' ? 'Occupied' : 'Click to toggle Available / Maintenance' }}"
                                            class="px-2 py-1 rounded border cursor-pointer {{ $bed->status === 'available' ? 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100' : ($bed->status === 'maintenance' ? 'bg-amber-50 border-amber-300 text-amber-800 hover:bg-amber-100' : 'bg-slate-100 border-slate-200 text-slate-600') }}">
                                        {{ $bed->bed_label }} ({{ $bed->room_name }}) {{ $bed->status === 'maintenance' ? '[MAINT]' : ($bed->status === 'occupied' ? '[OCC]' : '') }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                        <form method="POST" action="{{ route('settings.beds.store', $c) }}" class="flex gap-2 pt-2 border-t border-slate-100">
                            @csrf
                            <input type="text" name="room_name" required placeholder="Room Name (e.g. Room B)" class="rounded border border-slate-300 px-2.5 py-1.5 flex-1">
                            <input type="text" name="bed_label" required placeholder="Bed Label (e.g. Bed A)" class="rounded border border-slate-300 px-2.5 py-1.5 font-mono w-36">
                            <button type="submit" class="px-3 py-1.5 rounded bg-[#0B1F3A] text-white font-bold cursor-pointer">+ Add Bed</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('settings.policies.update') }}" class="space-y-5">
            @csrf
            <div class="grid lg:grid-cols-2 gap-5">
                <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                    <h2 class="font-bold text-[#0B1F3A] text-sm uppercase border-b border-slate-100 pb-2">{{ $sw ? 'Sheria za Mfumo' : 'System Gate Policies' }}</h2>
                    @foreach($policies as $pol)
                        <div class="flex items-center justify-between gap-3 py-2 border-b border-slate-100 text-xs">
                            <span class="font-semibold text-slate-700">{{ $pol->label }}</span>
                            @if($pol->value_type === 'bool')
                                <input type="checkbox" name="policies[{{ $pol->key }}]" value="1" @checked($pol->value === '1') class="rounded text-[#0D9488] w-4 h-4">
                            @else
                                <input type="text" name="policies[{{ $pol->key }}]" value="{{ $pol->value }}" class="w-24 rounded border border-slate-300 px-2.5 py-1 font-mono text-right">
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
                    <h2 class="font-bold text-[#0B1F3A] text-sm uppercase border-b border-slate-100 pb-2">{{ $sw ? 'Bei Kuu za Huduma (TZS)' : 'Default Service Fees (TZS)' }}</h2>
                    @foreach($tariffs as $t)
                        <div class="flex items-center justify-between gap-3 py-1.5 border-b border-slate-100 text-xs">
                            <div>
                                <span class="font-mono font-bold text-[#0B1F3A]">{{ $t->code }}</span>
                                <span class="text-slate-700 ml-1">{{ $t->name }}</span>
                            </div>
                            <input type="number" name="tariff_prices[{{ $t->id }}]" value="{{ (int) $t->default_price }}" min="0" step="1000" class="w-32 rounded border border-slate-300 px-2.5 py-1 font-mono text-right">
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Per-Centre Fee Overrides --}}
            <div class="bg-white border border-slate-200 rounded-xl p-5 space-y-3 overflow-x-auto">
                <h2 class="font-bold text-[#0B1F3A] text-sm uppercase border-b border-slate-100 pb-2">
                    {{ $sw ? 'Bei Maalum kwa Kila Kituo (Per-Centre Overrides)' : 'Per-Centre Price Overrides (Leave Blank to Use Default)' }}
                </h2>
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase">
                        <tr>
                            <th class="py-2 px-3">Tariff</th>
                            <th class="py-2 px-3 text-right">Default</th>
                            @foreach($centres as $c)
                                <th class="py-2 px-3 text-right">{{ $c->code }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($tariffs as $t)
                            <tr>
                                <td class="py-2 px-3 font-semibold text-[#0B1F3A]"><span class="font-mono">{{ $t->code }}</span> &bull; {{ $t->name }}</td>
                                <td class="py-2 px-3 text-right font-mono text-slate-500">{{ number_format($t->default_price) }}</td>
                                @foreach($centres as $c)
                                    @php $ov = $t->centreOverrides->firstWhere('centre_id', $c->id); @endphp
                                    <td class="py-2 px-3 text-right">
                                        <input type="number" name="centre_tariffs[{{ $t->id }}][{{ $c->id }}]" value="{{ $ov ? (int) $ov->price : '' }}" min="0" step="1000" placeholder="{{ (int) $t->default_price }}" class="w-24 rounded border border-slate-300 px-2 py-1 font-mono text-right">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-bold cursor-pointer">
                {{ $sw ? 'Hifadhi Mipangilio Yote' : 'Save Settings & Tariffs' }}
            </button>
        </form>
    @endif
</div>
@endsection
