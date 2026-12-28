@extends('layouts.app')

@section('title', __('shms.nav_settings') . ' — SHMS')

@section('content')
@php
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $tierLabels = [
        'standard_men' => __('shms.set_tier_standard_men'),
        'standard_women' => __('shms.set_tier_standard_women'),
        'vip' => __('shms.set_tier_vip'),
        'mixed' => __('shms.set_tier_mixed'),
    ];
    $bedTone = fn ($s) => match ($s) {
        'available' => 'bg-emerald-50 border-emerald-200 text-emerald-800 hover:bg-emerald-100',
        'maintenance' => 'bg-amber-50 border-amber-300 text-amber-800 hover:bg-amber-100',
        default => 'bg-slate-100 border-slate-200 text-slate-600',
    };
    $bedStatusLabel = fn ($s) => match ($s) {
        'available' => __('shms.set_bed_status_available'),
        'maintenance' => __('shms.set_bed_status_maintenance'),
        default => __('shms.set_bed_status_occupied'),
    };
    $groupLabel = fn (string $key) => $groups[$key][app()->getLocale() === 'sw' ? 'sw' : 'en'] ?? $groups[$key]['en'] ?? ucfirst(str_replace('_', ' ', $key));
    $groupSubtitle = fn (string $key) => $groups[$key]['desc'] ?? null;
@endphp

<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#0F172A]">{{ __('shms.nav_settings') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.set_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.audit') }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                {{ __('shms.set_audit_trail') }}
            </a>
            @if(auth()->user()?->hasPermission('settings.general'))
            <button type="button" class="px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer" onclick="openShmsDrawer('passwordGeneratorDrawer'); generateNewPassword();">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253a5.75 5.75 0 01-2.544 1.063A5.258 5.258 0 015.5 8.785a5.262 5.262 0 010-5.06 5.75 5.75 0 011.06-.252 5.258 5.258 0 015.388-.095 5.262 5.262 0 015.308.182 5.75 5.75 0 011.028 1.045 5.258 5.258 0 01.206 3.968 5.258 5.258 0 01-.158 4.318 5.258 5.258 0 01-.182.198zM12 17.25a3 3 0 110-5.25 3 3 0 010 5.25zM12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
                {{ __('shms.set_password_generator') }}
            </button>
            @endif
        </div>
    </div>

    {{-- Tabs --}}
    <div class="bg-white border border-slate-200 rounded-xl p-1.5 flex flex-wrap items-center gap-1 text-xs" role="tablist" aria-label="{{ __('shms.nav_settings') }}">
        <a role="tab" aria-selected="{{ $tab === 'lookups' ? 'true' : 'false' }}" href="{{ route('settings.index', ['tab' => 'lookups', 'group' => $activeGroup]) }}" class="px-3.5 py-2 min-h-[36px] inline-flex items-center rounded-lg font-bold {{ $tab === 'lookups' ? 'bg-[#0F172A] text-white' : 'text-slate-700 hover:bg-slate-50' }}">
            {{ __('shms.set_master_lookups') }}
        </a>
        <a role="tab" aria-selected="{{ $tab === 'centres' ? 'true' : 'false' }}" href="{{ route('settings.index', ['tab' => 'centres']) }}" class="px-3.5 py-2 min-h-[36px] inline-flex items-center rounded-lg font-bold {{ $tab === 'centres' ? 'bg-[#0F172A] text-white' : 'text-slate-700 hover:bg-slate-50' }}">
            {{ __('shms.set_centres_beds') }}
        </a>
        <a role="tab" aria-selected="{{ $tab === 'policies' ? 'true' : 'false' }}" href="{{ route('settings.index', ['tab' => 'policies']) }}" class="px-3.5 py-2 min-h-[36px] inline-flex items-center rounded-lg font-bold {{ $tab === 'policies' ? 'bg-[#0F172A] text-white' : 'text-slate-700 hover:bg-slate-50' }}">
            {{ __('shms.set_fees_policies') }}
        </a>
    </div>

    @if($tab === 'lookups')
        <div class="grid lg:grid-cols-4 gap-5">
            {{-- Lookup Categories --}}
            <aside class="bg-white border border-slate-200 rounded-xl p-2 lg:p-3 lg:sticky lg:top-3 h-fit" aria-label="{{ __('shms.set_master_lookups') }}">
                <div class="px-2 py-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-400 hidden lg:block">{{ __('shms.set_lookup_categories') }}</div>
                <div class="flex lg:flex-col gap-1 overflow-x-auto lg:overflow-visible">
                    @foreach($groups as $key => $labels)
                        <a href="{{ route('settings.index', ['tab' => 'lookups', 'group' => $key]) }}"
                           class="shrink-0 whitespace-nowrap px-3 py-2 min-h-[34px] rounded-lg text-xs font-semibold {{ $activeGroup === $key ? 'bg-[#0D9488] text-white' : 'text-slate-700 hover:bg-slate-50' }}"
                           @if($activeGroup === $key) aria-current="true" @endif>
                            {{ $groupLabel($key) }}
                        </a>
                    @endforeach
                </div>
            </aside>

            {{-- Lookup Table --}}
            <div class="lg:col-span-3 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#0F172A]">{{ $groupLabel($activeGroup) }}</h2>
                        <p class="text-[11px] text-slate-500">{{ $lookups->total() }} {{ __('shms.inv_items') }}</p>
                    </div>
                    <button type="button" onclick="openLookupDrawer(null)" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer shrink-0">
                        + {{ __('shms.set_add_item') }}
                    </button>
                </div>

                <form method="GET" action="{{ route('settings.index') }}" class="flex flex-wrap items-center gap-2 text-xs" role="search">
                    <input type="hidden" name="tab" value="lookups">
                    <input type="hidden" name="group" value="{{ $activeGroup }}">
                    <div class="relative flex-1 min-w-[200px]">
                        <label for="lookupQ" class="sr-only">{{ __('shms.set_search_lookups') }}</label>
                        <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input id="lookupQ" type="search" name="lookup_q" value="{{ $lookupSearch }}" placeholder="{{ __('shms.set_search_lookups') }}" class="w-full pl-8 pr-3 py-2 min-h-[38px] rounded-lg border border-slate-300 bg-white text-xs">
                    </div>
                    <button type="submit" class="px-3 py-2 min-h-[38px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ app()->getLocale() === 'sw' ? 'Tafuta' : 'Search' }}</button>
                    @if($lookupSearch !== '')
                        <a href="{{ route('settings.index', ['tab' => 'lookups', 'group' => $activeGroup]) }}" class="px-2 py-2 min-h-[38px] inline-flex items-center text-slate-600 underline font-semibold">{{ __('shms.clear') }}</a>
                    @endif
                </form>

                <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] text-xs text-left">
                            <caption class="sr-only">{{ $groupLabel($activeGroup) }}</caption>
                            <thead class="sticky top-0 z-10 bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th scope="col" class="py-2.5 px-4 font-semibold">{{ __('shms.set_col_code') }}</th>
                                    <th scope="col" class="py-2.5 px-4 font-semibold">{{ __('shms.set_col_english') }}</th>
                                    <th scope="col" class="py-2.5 px-4 font-semibold">{{ __('shms.set_col_kiswahili') }}</th>
                                    @if(in_array($activeGroup, ['stay_program', 'screening_test'], true))
                                        <th scope="col" class="py-2.5 px-4 font-semibold">{{ __('shms.set_col_rule') }}</th>
                                    @endif
                                    <th scope="col" class="py-2.5 px-4 text-right font-semibold">{{ __('shms.set_col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($lookups as $item)
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-2.5 px-4 font-mono text-slate-500">{{ $item->code }}</td>
                                        <td class="py-2.5 px-4 font-semibold text-[#0F172A]">{{ $item->label_en }}</td>
                                        <td class="py-2.5 px-4 text-slate-600">{{ $item->label_sw }}</td>
                                        @if($activeGroup === 'stay_program')
                                            <td class="py-2.5 px-4 font-mono font-bold text-[#0F766E]">{{ __('shms.set_months_value', ['count' => $item->meta['months'] ?? 3]) }}</td>
                                        @elseif($activeGroup === 'screening_test')
                                            <td class="py-2.5 px-4 uppercase font-mono">
                                                <span class="px-2 py-0.5 rounded {{ ($item->meta['timing'] ?? '') === 'same_day' ? 'bg-teal-50 text-[#0F766E] border border-teal-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                                    {{ ($item->meta['timing'] ?? 'same_day') === 'same_day' ? __('shms.set_timing_same_day') : __('shms.set_timing_follow_up') }}
                                                </span>
                                            </td>
                                        @endif
                                        <td class="py-2.5 px-4">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button"
                                                        onclick="openLookupDrawer(this)"
                                                        data-code="{{ $item->code }}"
                                                        data-label-en="{{ $item->label_en }}"
                                                        data-label-sw="{{ $item->label_sw }}"
                                                        data-months="{{ $item->meta['months'] ?? '' }}"
                                                        data-timing="{{ $item->meta['timing'] ?? 'same_day' }}"
                                                        data-gender="{{ $item->meta['gender'] ?? 'all' }}"
                                                        data-sort="{{ $item->sort_order }}"
                                                        class="px-2.5 py-1.5 min-h-[32px] rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                                                    {{ __('shms.edit') }}
                                                </button>
                                                <form method="POST" action="{{ route('settings.lookups.toggle', $item) }}"
                                                      data-confirm="{{ $item->is_active ? __('shms.set_toggle_off_confirm', ['label' => $item->label_en]) : __('shms.set_toggle_on_confirm', ['label' => $item->label_en]) }}"
                                                      data-confirm-title="{{ __('shms.set_toggle_status_2') }}"
                                                      data-confirm-label="{{ __('shms.confirm') }}"
                                                      data-confirm-variant="{{ $item->is_active ? 'danger' : 'primary' }}">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1.5 min-h-[32px] rounded-lg font-bold uppercase cursor-pointer {{ $item->is_active ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-200 text-slate-600 border border-slate-300' }}"
                                                            title="{{ __('shms.set_toggle_status') }}">
                                                        {{ $item->is_active ? __('shms.active') : __('shms.disabled') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ in_array($activeGroup, ['stay_program', 'screening_test'], true) ? 5 : 4 }}" class="py-6 px-3 text-center text-slate-400">{{ __('shms.set_no_lookups') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($lookups->hasPages())
                    <div class="px-3 py-2 border border-slate-200 rounded-xl bg-white flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $lookups->firstItem() }}–{{ $lookups->lastItem() }} {{ __('shms.set_of') }} {{ $lookups->total() }}</span>
                        {{ $lookups->links() }}
                    </div>
                @endif
            </div>
        </div>
    @elseif($tab === 'centres')
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.set_centres_beds_matrix') }}</h2>
                    <p class="text-[11px] text-slate-500">{{ __('shms.set_centres_beds_hint') }}</p>
                </div>
                <button type="button" onclick="openShmsDrawer('addCentreDrawer')" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                    + {{ __('shms.set_add_centre') }}
                </button>
            </div>

            @forelse($centres as $c)
                @php
                    $totalBeds = $c->beds->count();
                    $occupied = $c->beds->where('status', 'occupied')->count();
                    $available = $c->beds->where('status', 'available')->count();
                    $maintenance = $c->beds->where('status', 'maintenance')->count();
                    $capacity = max(1, (int) $c->bed_capacity);
                    $capacityPct = min(100, (int) round(($totalBeds / $capacity) * 100));
                    $occupiedPct = $totalBeds > 0 ? min(100, (int) round(($occupied / $totalBeds) * 100)) : 0;
                    $rooms = $c->beds->groupBy(fn ($bed) => $bed->room_name ?: __('shms.set_room_unnamed'));
                @endphp
                <article class="bg-white border border-slate-200 rounded-xl p-4 space-y-3 text-xs">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono font-bold px-2 py-0.5 rounded bg-[#0F172A] text-white">{{ $c->code }}</span>
                                <h3 class="font-bold text-base text-[#0F172A]">{{ $c->name }}</h3>
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-bold uppercase text-slate-600">{{ $tierLabels[$c->tier] ?? strtoupper((string) $c->tier) }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">{{ $c->region }} &bull; {{ __('shms.set_beds_summary', ['occupied' => $occupied, 'available' => $available, 'maintenance' => $maintenance]) }}</div>
                        </div>
                        <button type="button" onclick="openAddBedDrawer(this)"
                                data-action="{{ route('settings.beds.store', $c) }}"
                                data-centre-name="{{ $c->name }}"
                                class="px-2.5 py-1.5 min-h-[34px] rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                            + {{ __('shms.set_add_bed') }}
                        </button>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <div class="flex justify-between text-[11px] font-semibold text-slate-600 mb-1">
                                <span>{{ __('shms.set_bed_capacity') }}</span>
                                <span class="font-mono">{{ $totalBeds }}/{{ $c->bed_capacity }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                <div class="h-full rounded-full bg-[#0D9488]" style="width: {{ $capacityPct }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-[11px] font-semibold text-slate-600 mb-1">
                                <span>{{ __('shms.set_occupancy') }}</span>
                                <span class="font-mono">{{ $occupied }} / {{ $totalBeds > 0 ? $totalBeds : 0 }} ({{ $occupiedPct }}%)</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                                <div class="h-full rounded-full bg-[#0F172A]" style="width: {{ $occupiedPct }}%"></div>
                            </div>
                        </div>
                    </div>

                    @if($totalBeds === 0)
                        <x-empty-state title="{{ __('shms.set_no_beds') }}" />
                    @else
                        <div class="space-y-2 border-t border-slate-100 pt-2">
                            @foreach($rooms as $roomName => $beds)
                                <div class="grid sm:grid-cols-[130px_1fr] gap-2 items-start">
                                    <div class="text-[11px] font-bold text-slate-600 truncate" title="{{ $roomName }}">{{ $roomName }}</div>
                                    <div class="flex flex-wrap gap-1.5 font-mono">
                                        @foreach($beds as $bed)
                                            @if($bed->status === 'occupied')
                                                <span class="px-2 py-1 rounded border cursor-not-allowed {{ $bedTone($bed->status) }}" title="{{ __('shms.set_bed_occupied_locked') }}">
                                                    {{ $bed->bed_label }} &bull; {{ $bedStatusLabel($bed->status) }}
                                                </span>
                                            @else
                                                <form method="POST" action="{{ route('settings.beds.toggle', $bed) }}"
                                                      data-confirm="{{ __('shms.set_bed_toggle_confirm_msg', ['bed' => $bed->displayLabel()]) }}"
                                                      data-confirm-title="{{ __('shms.set_bed_toggle_confirm_title') }}"
                                                      data-confirm-label="{{ __('shms.confirm') }}"
                                                      data-confirm-variant="{{ $bed->status === 'maintenance' ? 'primary' : 'warning' }}">
                                                    @csrf
                                                    <button type="submit" title="{{ __('shms.set_bed_toggle_confirm_title') }}"
                                                            class="px-2 py-1 min-h-[30px] rounded border cursor-pointer {{ $bedTone($bed->status) }}">
                                                        {{ $bed->bed_label }} &bull; {{ $bedStatusLabel($bed->status) }}
                                                    </button>
                                                </form>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            @empty
                <x-empty-state title="{{ __('shms.set_no_centres') }}" />
            @endforelse
        </div>
    @else
        <form method="POST" action="{{ route('settings.policies.update') }}" class="space-y-5">
            @csrf
            <div class="grid lg:grid-cols-2 gap-5">
                <section class="bg-white border border-slate-200 rounded-xl p-5 space-y-3" aria-labelledby="setPoliciesHeading">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 id="setPoliciesHeading" class="font-bold text-[#0F172A] text-sm uppercase">{{ __('shms.set_system_gate_policies') }}</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.set_policies_hint') }}</p>
                    </div>
                    @forelse($policies as $pol)
                        @php
                            $labelKey = 'set_policy_' . $pol->key;
                            $descKey = 'set_policy_' . $pol->key . '_desc';
                            $label = \Illuminate\Support\Facades\Lang::has('shms.' . $labelKey) ? __($labelKey) : $pol->label;
                            $desc = \Illuminate\Support\Facades\Lang::has('shms.' . $descKey) ? __($descKey) : null;
                        @endphp
                        <div class="py-2.5 border-b border-slate-100 last:border-0">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <label for="policy-{{ $pol->key }}" class="font-semibold text-slate-800 block">{{ $label }}</label>
                                    <div class="text-[10px] font-mono text-slate-400 mt-0.5">{{ $pol->key }}</div>
                                    @if($desc)
                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $desc }}</p>
                                    @endif
                                    <p class="text-[10px] text-slate-400 mt-1">
                                        @if($pol->updated_at)
                                            {{ __('shms.set_policy_last_updated', ['date' => $pol->updated_at->format('d M Y H:i'), 'name' => $policyUpdaters[$pol->updated_by] ?? __('shms.set_updated_by_system')]) }}
                                        @else
                                            {{ __('shms.set_policy_never_updated') }}
                                        @endif
                                    </p>
                                </div>
                                @if($pol->value_type === 'bool')
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-1">
                                        <input id="policy-{{ $pol->key }}" type="checkbox" name="policies[{{ $pol->key }}]" value="1" @checked($pol->value === '1') class="sr-only peer">
                                        <span class="w-10 h-6 rounded-full bg-slate-300 peer-checked:bg-[#0D9488] transition-colors relative after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-4 peer-focus-visible:ring-2 peer-focus-visible:ring-[#0D9488]"></span>
                                        <span class="sr-only">{{ $label }}</span>
                                    </label>
                                @else
                                    <input id="policy-{{ $pol->key }}" type="text" name="policies[{{ $pol->key }}]" value="{{ $pol->value }}" class="w-28 shrink-0 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono text-right bg-white">
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-4 text-center">{{ __('shms.no_data') }}</p>
                    @endforelse
                </section>

                <section class="bg-white border border-slate-200 rounded-xl p-5 space-y-3" aria-labelledby="setTariffsHeading">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 id="setTariffsHeading" class="font-bold text-[#0F172A] text-sm uppercase">{{ __('shms.set_default_service_fees_tzs') }}</h2>
                    </div>
                    @foreach($tariffs as $t)
                        @php $catKey = 'tar_cat_' . $t->category; @endphp
                        <div class="flex items-center justify-between gap-3 py-1.5 border-b border-slate-100 last:border-0 text-xs">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-mono font-bold text-[#0F172A]">{{ $t->code }}</span>
                                    <span class="text-slate-700">{{ $t->name }}</span>
                                </div>
                                <span class="text-[10px] text-slate-400">{{ \Illuminate\Support\Facades\Lang::has('shms.' . $catKey) ? __($catKey) : ucfirst(str_replace('_', ' ', (string) $t->category)) }}</span>
                            </div>
                            <label class="sr-only" for="tariffPrice-{{ $t->id }}">{{ $t->name }} (TZS)</label>
                            <input id="tariffPrice-{{ $t->id }}" type="number" name="tariff_prices[{{ $t->id }}]" value="{{ (int) $t->default_price }}" min="0" step="1000" class="w-32 shrink-0 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono text-right bg-white">
                        </div>
                    @endforeach
                </section>
            </div>

            {{-- Per-Centre Fee Overrides --}}
            <section class="bg-white border border-slate-200 rounded-xl p-5 space-y-3" aria-labelledby="setOverridesHeading">
                <div class="border-b border-slate-100 pb-2">
                    <h2 id="setOverridesHeading" class="font-bold text-[#0F172A] text-sm uppercase">{{ __('shms.set_per_centre_price_overrides_leave_bla') }}</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ __('shms.set_overrides_hint') }}</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-xs text-left">
                        <caption class="sr-only">{{ __('shms.set_per_centre_price_overrides_leave_bla') }}</caption>
                        <thead class="bg-slate-50 text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="py-2 px-3">{{ __('shms.tar_category') }}</th>
                                <th scope="col" class="py-2 px-3 text-right">{{ __('shms.tar_default_price') }}</th>
                                @foreach($centres as $c)
                                    <th scope="col" class="py-2 px-3 text-right">{{ $c->code }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($tariffs as $t)
                                <tr>
                                    <td class="py-2 px-3 font-semibold text-[#0F172A]"><span class="font-mono">{{ $t->code }}</span> &bull; {{ $t->name }}</td>
                                    <td class="py-2 px-3 text-right font-mono text-slate-500">{{ number_format($t->default_price) }}</td>
                                    @foreach($centres as $c)
                                        @php $ov = $t->centreOverrides->firstWhere('centre_id', $c->id); @endphp
                                        <td class="py-2 px-3 text-right">
                                            <label class="sr-only" for="override-{{ $t->id }}-{{ $c->id }}">{{ $t->name }} {{ $c->code }}</label>
                                            <input id="override-{{ $t->id }}-{{ $c->id }}" type="number" name="centre_tariffs[{{ $t->id }}][{{ $c->id }}]" value="{{ $ov ? (int) $ov->price : '' }}" min="0" step="1000" placeholder="{{ (int) $t->default_price }}" class="w-24 rounded-lg border border-slate-300 px-2 py-1 font-mono text-right bg-white">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 min-h-[42px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-bold cursor-pointer">
                    {{ __('shms.set_save_settings_tariffs') }}
                </button>
            </div>
        </form>
    @endif
</div>

{{-- Drawer: Add / Edit Lookup Item --}}
<div id="lookupDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="lookupDrawer-title">
    <div onclick="closeShmsDrawer('lookupDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <h2 id="lookupDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.set_add_lookup_item') }}</h2>
            <button type="button" onclick="closeShmsDrawer('lookupDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
        </div>
        <form id="lookupForm" method="POST" action="{{ route('settings.lookups.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="group_key" value="{{ $activeGroup }}">
            <div>
                <label for="lookupCode" class="block font-semibold text-slate-700 mb-1">{{ __('shms.set_code') }}</label>
                <input id="lookupCode" type="text" name="code" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                <p class="text-[10px] text-slate-500 mt-1">{{ __('shms.set_lookup_code_auto') }}</p>
            </div>
            <div>
                <label for="lookupLabelEn" class="block font-semibold text-slate-700 mb-1">{{ __('shms.set_english_label') }}</label>
                <input id="lookupLabelEn" type="text" name="label_en" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
            </div>
            <div>
                <label for="lookupLabelSw" class="block font-semibold text-slate-700 mb-1">{{ __('shms.set_kiswahili_label') }}</label>
                <input id="lookupLabelSw" type="text" name="label_sw" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
            </div>
            @if($activeGroup === 'stay_program')
                <div>
                    <label for="lookupMonths" class="block font-semibold text-slate-700 mb-1">{{ __('shms.set_months') }}</label>
                    <input id="lookupMonths" type="number" name="months" min="1" max="36" value="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                </div>
            @elseif($activeGroup === 'screening_test')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="lookupTiming" class="block font-semibold text-slate-700 mb-1">{{ __('shms.set_timing') }}</label>
                        <select id="lookupTiming" name="timing" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                            <option value="same_day">{{ __('shms.set_timing_same_day') }}</option>
                            <option value="follow_up">{{ __('shms.set_timing_follow_up') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="lookupGender" class="block font-semibold text-slate-700 mb-1">{{ __('shms.set_gender_scope') }}</label>
                        <select id="lookupGender" name="gender_scope" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                            <option value="all">{{ __('shms.set_gender_all') }}</option>
                            <option value="male">{{ __('shms.set_gender_male') }}</option>
                            <option value="female">{{ __('shms.set_gender_female') }}</option>
                        </select>
                    </div>
                </div>
            @endif
            <div>
                <label for="lookupSort" class="block font-semibold text-slate-700 mb-1">{{ __('shms.set_sort_order') }}</label>
                <input id="lookupSort" type="number" name="sort_order" min="0" max="999" value="10" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
            </div>
            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('lookupDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Drawer: Add Centre --}}
<div id="addCentreDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addCentreDrawer-title">
    <div onclick="closeShmsDrawer('addCentreDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <h2 id="addCentreDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.set_new_centre_unit') }}</h2>
            <button type="button" onclick="closeShmsDrawer('addCentreDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('settings.centres.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="centreCode" class="block font-semibold text-slate-600 mb-1">{{ __('shms.set_col_code') }} *</label>
                    <input id="centreCode" type="text" name="code" required placeholder="{{ __('shms.set_centre_code_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                </div>
                <div>
                    <label for="centreRegion" class="block font-semibold text-slate-600 mb-1">{{ __('shms.set_region') }} *</label>
                    <input id="centreRegion" type="text" name="region" required placeholder="{{ __('shms.set_region_ph') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                </div>
            </div>
            <div>
                <label for="centreName" class="block font-semibold text-slate-600 mb-1">{{ __('shms.set_centre_name') }} *</label>
                <input id="centreName" type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="centreAddress" class="block font-semibold text-slate-600 mb-1">{{ app()->getLocale() === 'sw' ? 'Anuani' : 'Address' }}</label>
                    <input id="centreAddress" type="text" name="address" maxlength="191" placeholder="e.g. Kigamboni, Dar es Salaam" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                </div>
                <div>
                    <label for="centrePhone" class="block font-semibold text-slate-600 mb-1">{{ app()->getLocale() === 'sw' ? 'Simu' : 'Phone' }}</label>
                    <input id="centrePhone" type="text" name="phone" maxlength="40" placeholder="+255 7XX XXX XXX" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="centreTier" class="block font-semibold text-slate-600 mb-1">{{ __('shms.set_tier') }} *</label>
                    <select id="centreTier" name="tier" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[40px] bg-white">
                        <option value="standard_men">{{ __('shms.set_tier_standard_men') }}</option>
                        <option value="standard_women">{{ __('shms.set_tier_standard_women') }}</option>
                        <option value="vip">{{ __('shms.set_tier_vip') }}</option>
                        <option value="mixed">{{ __('shms.set_tier_mixed') }}</option>
                    </select>
                </div>
                <div>
                    <label for="centreCapacity" class="block font-semibold text-slate-600 mb-1">{{ __('shms.set_bed_capacity') }} *</label>
                    <input id="centreCapacity" type="number" name="bed_capacity" value="20" min="1" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[40px] font-mono">
                </div>
            </div>
            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('addCentreDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Drawer: Add Bed --}}
<div id="addBedDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addBedDrawer-title">
    <div onclick="closeShmsDrawer('addBedDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <h2 id="addBedDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.set_add_bed') }}</h2>
            <button type="button" onclick="closeShmsDrawer('addBedDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
        </div>
        <form id="addBedForm" method="POST" action="{{ $centres->first() ? route('settings.beds.store', $centres->first()) : '#' }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
                {{ __('shms.set_add_bed_to') }}: <strong id="addBedCentreName" class="text-slate-900"></strong>
            </div>
            <div>
                <label for="bedRoom" class="block font-semibold text-slate-600 mb-1">{{ __('shms.set_room_name') }} *</label>
                <input id="bedRoom" type="text" name="room_name" required placeholder="{{ __('shms.set_room_name_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
            </div>
            <div>
                <label for="bedLabel" class="block font-semibold text-slate-600 mb-1">{{ __('shms.set_bed_label') }} *</label>
                <input id="bedLabel" type="text" name="bed_label" required placeholder="{{ __('shms.set_bed_label_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
            </div>
            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('addBedDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] hover:bg-[#132D52] text-white font-bold cursor-pointer">+ {{ __('shms.set_add_bed') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Drawer: Password Generator --}}
<div id="passwordGeneratorDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="passwordGeneratorDrawer-title">
    <div onclick="closeShmsDrawer('passwordGeneratorDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <h2 id="passwordGeneratorDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.set_password_generator') }}</h2>
            <button type="button" onclick="closeShmsDrawer('passwordGeneratorDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-slate-700 font-medium mb-2">{{ __('shms.set_password_generator') }}</label>
                <div class="flex items-center gap-3">
                    <input type="text" id="generatedPassword" readonly class="w-full rounded-lg border border-slate-300 px-4 py-3 text-2xl font-mono bg-slate-50 select-none" value="{{ session('generated_password', '') }}" aria-label="Generated password">
                    <button id="copyPasswordBtn" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-medium hover:bg-[#0F766E] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.087a2 2 0 011.972 2.021m0 0H4a2 2 0 01-2-2m2 2a2 2 0 012 2m7-10v10a2 2 0 002 2h.086a2 2 0 002-2M6.253 9a5.75 5.75 0 012.544 1.063A5.258 5.258 0 0115.5 8.785a5.262 5.262 0 01-5.06 0 5.258 5.258 0 01.182-4.318 5.262 5.262 0 01-.158-4.318zM12 6.253a5.75 5.75 0 01-2.544 1.063A5.258 5.258 0 015.5 8.785a5.262 5.262 0 010-5.06 5.75 5.75 0 011.06-.252 5.258 5.258 0 015.388-.095 5.262 5.262 0 015.308.182 5.75 5.75 0 011.028 1.045 5.258 5.258 0 01.206 3.968 5.258 5.258 0 01-.158 4.318 5.258 5.258 0 01-.182.198zM12 17.25a3 3 0 110-5.25 3 3 0 010 5.25zM12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
                        Copy
                    </button>
                </div>
                <p class="text-xs text-slate-500" id="passwordStrengthNote">Password is 12 characters with uppercase, lowercase, numbers, and special characters.</p>
            </div>
            <div>
                <button onclick="generateNewPassword()" class="w-full px-6 py-2.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-sm font-bold cursor-pointer">
                    {{ __('shms.set_generate_another') }}
                </button>
            </div>
        </div>
        <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
            <button type="button" onclick="closeShmsDrawer('passwordGeneratorDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function openLookupDrawer(btn) {
    const title = document.getElementById('lookupDrawer-title');
    const form = document.getElementById('lookupForm');
    if (!form) return;
    form.reset();
    const isEdit = !!btn;
    if (title) {
        title.textContent = isEdit ? @json(__('shms.set_edit_lookup_item')) : @json(__('shms.set_add_lookup_item'));
    }
    if (isEdit) {
        document.getElementById('lookupCode').value = btn.dataset.code || '';
        document.getElementById('lookupLabelEn').value = btn.dataset.labelEn || '';
        document.getElementById('lookupLabelSw').value = btn.dataset.labelSw || '';
        document.getElementById('lookupSort').value = btn.dataset.sort || '10';
        const months = document.getElementById('lookupMonths');
        if (months) months.value = btn.dataset.months || '3';
        const timing = document.getElementById('lookupTiming');
        if (timing) timing.value = btn.dataset.timing || 'same_day';
        const gender = document.getElementById('lookupGender');
        if (gender) gender.value = btn.dataset.gender || 'all';
    }
    openShmsDrawer('lookupDrawer');
}

function openAddBedDrawer(btn) {
    const form = document.getElementById('addBedForm');
    const nameEl = document.getElementById('addBedCentreName');
    if (!form) return;
    if (btn?.dataset.action) form.action = btn.dataset.action;
    if (nameEl) nameEl.textContent = btn?.dataset.centreName || '';
    form.reset();
    openShmsDrawer('addBedDrawer');
}

// Password Generator (cryptographically secure)
function generateNewPassword() {
    const chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!@#$%^&*';
    const bytes = new Uint32Array(12);
    let password = '';
    do {
        password = '';
        window.crypto.getRandomValues(bytes);
        for (let i = 0; i < 12; i++) {
            password += chars[bytes[i] % chars.length];
        }
    } while (!(/[a-z]/.test(password) && /[A-Z]/.test(password) && /[0-9]/.test(password) && /[!@#$%^&*]/.test(password)));

    const input = document.getElementById('generatedPassword');
    if (input) input.value = password;
}

function copyToClipboard() {
    const passwordInput = document.getElementById('generatedPassword');
    if (!passwordInput) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(passwordInput.value);
    } else {
        passwordInput.select();
        document.execCommand('copy');
    }

    const btn = document.getElementById('copyPasswordBtn');
    if (!btn) return;
    const originalText = btn.textContent;
    btn.textContent = 'Copied!';
    setTimeout(() => {
        btn.textContent = originalText;
    }, 2000);
}

window.addEventListener('click', function(e) {
    const drawer = document.getElementById('passwordGeneratorDrawer');
    if (e.target === drawer) {
        closeShmsDrawer('passwordGeneratorDrawer');
    }
});
</script>
@endpush
