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

            {{-- Active Lookup Table --}}
            <div class="lg:col-span-3 space-y-4">
                {{-- Toolbar: search + add --}}
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                    <div class="relative flex-1 min-w-[200px]">
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="search" name="lookup_q" value="{{ $lookupSearch }}" placeholder="{{ $sw ? 'Tafuta orodha...' : 'Search lookups...' }}"
                               class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-[12px] focus:ring-2 focus:ring-[#0D9488] outline-none">
                    </div>
                    <button type="button" onclick="openShmsDrawer('addLookupDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer shrink-0">
                        + {{ $sw ? 'Ongeza' : 'Add Item' }}
                    </button>
                </div>

                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="sticky top-0 z-10 bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-4 font-semibold text-slate-500 uppercase tracking-wider">Code</th>
                                <th class="py-2.5 px-4 font-semibold text-slate-500 uppercase tracking-wider">English</th>
                                <th class="py-2.5 px-4 font-semibold text-slate-500 uppercase tracking-wider">Kiswahili</th>
                                @if(in_array($activeGroup, ['stay_program', 'screening_test'], true))
                                    <th class="py-2.5 px-4 font-semibold text-slate-500 uppercase tracking-wider">Rule</th>
                                @endif
                                <th class="py-2.5 px-4 text-right font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($lookups as $item)
                                <tr class="hover:bg-slate-50/50 border-b border-slate-50/50">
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
                                        <button type="button" class="px-2.5 py-1 rounded font-bold uppercase cursor-pointer {{ $item->is_active ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-200 text-slate-600 border border-slate-300' }}"
                                                onclick="openToggleLookupConfirm('{{ $item->id }}', '{{ $item->is_active ? 0 : 1 }}')"
                                                title="{{ $sw ? 'Badilisha hali' : 'Toggle status' }}">
                                            {{ $item->is_active ? __('shms.clear') : __('shms.disabled') }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna orodha.' : 'No lookups.' }}</td></tr>
                            @endforelse>
                        </tbody>
                    </table>
                    </div>
                </div>

                {{-- Pagination --}}
                @if($lookups->hasPages())
                    <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">{{ $sw ? 'Kuonyesha' : 'Showing' }} {{ $lookups->first() }}-{{ $lookups->last() }} {{ $sw ? 'ya' : 'of' }} {{ $lookups->total() }}</span>
                        {{ $lookups->links() }}
                    </div>
                @endif>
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

{{-- Drawer: Add Lookup Item --}}
<div id="addLookupDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('addLookupDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Ongeza Kipande cha Orodha' : 'Add Lookup Item' }}</h2>
            <button type="button" onclick="closeShmsDrawer('addLookupDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('settings.lookups.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="group_key" value="{{ $activeGroup }}">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Code *' : 'Code *' }}</label>
                <input type="text" name="code" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'English Label *' : 'English Label *' }}</label>
                <input type="text" name="label_en" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiswahili Label' : 'Kiswahili Label' }}</label>
                <input type="text" name="label_sw" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('addLookupDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Confirm: Toggle Lookup Status --}}
<x-confirm-dialog id="toggleLookupConfirm"
                  title="{{ $sw ? 'Badilisha Hali' : 'Toggle Status' }}"
                  message="{{ $sw ? 'Unabadilisha hali ya kipande hiki cha orodha.' : 'You are changing the status of this lookup item.' }}"
                  confirmLabel="{{ __('shms.confirm') }}"
                  cancelLabel="{{ __('shms.cancel') }}">
</x-confirm-dialog>

<script>
    function openToggleLookupConfirm(id) {
        const dlg = document.getElementById('toggleLookupConfirm');
        if (!dlg) return;
        dlg.classList.remove('hidden');
        const btn = dlg.querySelector('[data-shms-action="confirm"]');
        const fresh = btn.cloneNode(true);
        btn.parentNode.replaceChild(fresh, btn);
        fresh.onclick = function () {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('settings.lookups.toggle', 0) }}'.replace(/\/0\/toggle$/, '/' + id + '/toggle');
            form.innerHTML = '<input type="hidden" name="_token" value="{{ csrf_token() }}">';
            document.body.appendChild(form);
            form.submit();
            closeShmsConfirm('toggleLookupConfirm');
        };
    }
</script>
@endsection
