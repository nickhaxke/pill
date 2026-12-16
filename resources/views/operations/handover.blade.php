@extends('layouts.app')

@section('title', __('shms.nav_handover') . ' — SHMS')

@section('content')
@php $sw = app()->getLocale() === 'sw'; @endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_handover') }}</h1>
            @if($existingHandover)
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[11px] font-bold">
                    &#10003; {{ $sw ? 'Imetumwa' : 'Submitted Today' }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <form method="GET" action="{{ route('operations.handover') }}" class="flex items-center gap-2">
                <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                    @foreach($accessibleCentres as $c)
                        <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="log_date" value="{{ $logDate }}" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-mono">
            </form>
            <button type="button" onclick="openShmsDrawer('submitHandoverDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                {{ $existingHandover ? ($sw ? 'Sahihisha Ripoti' : 'Edit Today Handover') : '+ ' . ($sw ? 'Tuma Ripoti ya Zamu' : 'Submit Handover') }}
            </button>
        </div>
    </div>

    {{-- Today's Operational Metrics Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Waliopo' : 'Active' }}</div>
            <div class="text-xl font-bold font-mono text-slate-900 mt-0.5">{{ $todayMetrics['active_count'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Asubuhi' : 'AM Roll' }}</div>
            <div class="text-xl font-bold font-mono text-emerald-700 mt-0.5">{{ $todayMetrics['am_roll'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Jioni' : 'PM Roll' }}</div>
            <div class="text-xl font-bold font-mono text-emerald-700 mt-0.5">{{ $todayMetrics['pm_roll'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Vipindi' : 'Sessions' }}</div>
            <div class="text-xl font-bold font-mono text-[#0F766E] mt-0.5">{{ $todayMetrics['sessions'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">{{ $sw ? 'Matukio' : 'Incidents' }}</div>
            <div class="text-xl font-bold font-mono text-amber-700 mt-0.5">{{ $todayMetrics['incidents'] }}</div>
        </div>
    </div>

    {{-- Submitted Shift Handovers Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900">{{ $sw ? 'Ripoti za Zamu Zilizotumwa' : 'Submitted Shift Handovers' }}</span>
            <span class="font-mono text-[11px] text-slate-500">{{ $handovers->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5 px-3">{{ $sw ? 'Tarehe' : 'Date' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Kituo' : 'Centre' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Muwasilishaji' : 'Submitted By' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Muhtasari wa Zamu' : 'Shift Summary' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Tahadhari / HQ' : 'Urgent Flags' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($handovers as $h)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">{{ $h->log_date->format('Y-m-d') }}</td>
                            <td class="py-2.5 px-3 font-semibold text-slate-900 whitespace-nowrap">{{ $h->centre->name }}</td>
                            <td class="py-2.5 px-3 text-emerald-700 font-medium whitespace-nowrap">{{ $h->submitter?->name ?? '—' }}</td>
                            <td class="py-2.5 px-3 text-slate-700">{{ $h->summary_notes }}</td>
                            <td class="py-2.5 px-3">
                                @if($h->urgent_flags)
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[11px]">{{ $h->urgent_flags }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Submit / Edit Handover --}}
<div id="submitHandoverDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('submitHandoverDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $existingHandover ? ($sw ? 'Sahihisha Ripoti ya Zamu' : 'Update Daily Handover') : __('shms.submit_handover') }}</h2>
            <button type="button" onclick="closeShmsDrawer('submitHandoverDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('operations.handover.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="centre_id" value="{{ $centreId }}">
            <input type="hidden" name="log_date" value="{{ $logDate }}">

            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex justify-between font-mono text-[11px] text-slate-600">
                <span>{{ $accessibleCentres->firstWhere('id', $centreId)?->name }}</span>
                <span>{{ $logDate }}</span>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Muhtasari wa Mwisho wa Siku *' : 'End-of-Day Centre Summary *' }}</label>
                <textarea name="summary_notes" rows="4" required placeholder="{{ $sw ? 'Hali ya kituo, nidhamu, wageni, na maelezo ya zamu inayofuata...' : 'House discipline, resident updates, visitors, and overnight notes...' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('summary_notes', $existingHandover?->summary_notes ?? '') }}</textarea>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Taarifa za Dharura / HQ (Si lazima)' : 'Urgent Flags for Next Shift / HQ' }}</label>
                <input type="text" name="urgent_flags" value="{{ old('urgent_flags', $existingHandover?->urgent_flags ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('submitHandoverDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">
                    {{ $existingHandover ? ($sw ? 'Sasisha Ripoti' : 'Update Handover') : __('shms.submit_handover') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
