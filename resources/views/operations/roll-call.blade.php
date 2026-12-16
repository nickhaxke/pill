@extends('layouts.app')

@section('title', __('shms.nav_roll_call') . ' — SHMS')

@section('content')
@php $sw = app()->getLocale() === 'sw'; @endphp
<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_roll_call') }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs font-bold">
                {{ $admissions->count() }} {{ $sw ? 'waliopo' : 'residents' }}
            </span>
        </div>

        <button type="button" onclick="markAllPresent()" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
            &#10003; {{ __('shms.mark_all_present') }}
        </button>
    </div>

    {{-- 1-Tap Shift Pill Tabs + Auto-Submitting Centre & Date Bar --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-1">
            @foreach(['morning' => __('shms.morning_shift'), 'evening' => __('shms.evening_shift')] as $shiftKey => $shiftLabel)
                <a href="{{ route('operations.roll-call', ['centre_id' => $centreId, 'roll_date' => $rollDate, 'shift' => $shiftKey]) }}"
                   class="px-3 py-1.5 rounded-lg font-semibold transition {{ $shift === $shiftKey ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $shiftLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('operations.roll-call') }}" class="flex items-center gap-2">
            <input type="hidden" name="shift" value="{{ $shift }}">
            <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                @foreach($accessibleCentres as $c)
                    <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="date" name="roll_date" value="{{ $rollDate }}" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-mono">
        </form>
    </div>

    @if($isTimeLocked)
        <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold">
            &#128274; {{ __('shms.time_locked') }}
        </div>
    @endif

    <form method="POST" action="{{ route('operations.roll-call.store') }}" class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        @csrf
        <input type="hidden" name="centre_id" value="{{ $centreId }}">
        <input type="hidden" name="roll_date" value="{{ $rollDate }}">
        <input type="hidden" name="shift" value="{{ $shift }}">

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">{{ $sw ? 'Mteja' : 'Resident' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Kitanda' : 'Bed' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Hali (Bonyeza)' : '1-Tap Status' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Maelezo' : 'Note' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($admissions as $adm)
                        @php
                            $existingLog = $existingLogs->get($adm->id);
                            $current = $existingLog?->status ?? 'present';
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $adm->client->displayName() }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ $adm->client->client_code }}</div>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                {{ $adm->bed?->displayLabel() ?? '—' }}
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach([
                                        'present' => __('shms.present'),
                                        'sick' => __('shms.sick'),
                                        'hospital' => __('shms.hospital'),
                                        'authorized_leave' => __('shms.authorized_leave'),
                                        'absent_missing' => __('shms.absent_missing'),
                                    ] as $val => $lbl)
                                        <label class="cursor-pointer">
                                            <input type="radio" class="peer sr-only roll-radio" data-status="{{ $val }}" name="statuses[{{ $adm->id }}]" value="{{ $val }}" @checked($current === $val)>
                                            <span class="inline-block px-2.5 py-1 rounded-md text-[11px] font-bold border transition
                                                {{ $val === 'present' ? 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600 border-slate-200 text-slate-700' : '' }}
                                                {{ $val === 'absent_missing' ? 'peer-checked:bg-rose-600 peer-checked:text-white peer-checked:border-rose-600 border-rose-200 text-rose-700' : '' }}
                                                {{ !in_array($val, ['present', 'absent_missing']) ? 'peer-checked:bg-amber-500 peer-checked:text-white peer-checked:border-amber-500 border-slate-200 text-slate-700' : '' }}">
                                                {{ $lbl }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-2.5 px-3 min-w-44">
                                <input type="text" name="notes[{{ $adm->id }}]" value="{{ old("notes.{$adm->id}", $existingLog?->note ?? '') }}"
                                       placeholder="{{ $sw ? 'Maelezo (hiari)...' : 'Optional note...' }}"
                                       class="w-full rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($admissions->isNotEmpty())
            <div class="p-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                @if($isTimeLocked && auth()->user()->roleEnum()->canOverrideDailyLock())
                    <div class="flex-1 min-w-60">
                        <input type="text" name="override_reason" required placeholder="{{ __('shms.override_reason') }}..." class="w-full rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-xs">
                    </div>
                @else
                    <span class="text-xs text-slate-500">{{ ucfirst($shift) }} &bull; {{ $rollDate }}</span>
                @endif

                @if(!$isTimeLocked || auth()->user()->roleEnum()->canOverrideDailyLock())
                    <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                        {{ __('shms.save_roll_call') }}
                    </button>
                @endif
            </div>
        @endif
    </form>
</div>

<script>
function markAllPresent() {
    document.querySelectorAll('.roll-radio[data-status="present"]').forEach(r => r.checked = true);
}
</script>
@endsection
