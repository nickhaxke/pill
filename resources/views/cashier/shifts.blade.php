@extends('layouts.app')

@section('title', __('shms.cash_shifts') . ' — SHMS')

@section('content')
<div class="max-w-5xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_dashboard_title') }}</a>
            <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.cash_shifts') }}</h1>
        </div>
    </div>

    @if(!$activeShift && auth()->user()->hasPermission('finance.billing'))
        <form method="POST" action="{{ route('cashier.shifts.open') }}" class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 text-xs">
            @csrf
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.cash_open_shift_btn') }}</h2>
            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.cash_opening_float') }} ({{ $currency }}) *</label>
                    <input type="number" name="opening_cash" step="0.01" min="0" value="{{ old('opening_cash', '0') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.notes') }}</label>
                    <input type="text" name="opening_notes" value="{{ old('opening_notes') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                    {{ __('shms.cash_open_shift_btn') }}
                </button>
            </div>
        </form>
    @elseif($activeShift)
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-between text-xs text-emerald-900">
            <span>{{ __('shms.cash_active_shift_label') }}: <strong class="font-mono">{{ $activeShift->shift_no }}</strong> ({{ $activeShift->centre?->name }})</span>
            <a href="{{ route('cashier.shifts.show', $activeShift) }}" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] text-white font-bold">{{ __('shms.cash_manage_close_shift') }} &rarr;</a>
        </div>
    @endif

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Shift</th>
                        <th class="px-3 py-3">{{ __('shms.centre') }}</th>
                        <th class="px-3 py-3">{{ __('shms.cash_cashier') }}</th>
                        <th class="px-3 py-3">{{ __('shms.cash_opening_float') }}</th>
                        <th class="px-3 py-3">{{ __('shms.cash_expected_cash') }}</th>
                        <th class="px-3 py-3">{{ __('shms.cash_variance') }}</th>
                        <th class="px-3 py-3">{{ __('shms.status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('shms.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shifts as $s)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-[#0F172A]">{{ $s->shift_no }}</td>
                            <td class="px-3 py-3 font-mono">{{ $s->centre?->code ?? 'ALL' }}</td>
                            <td class="px-3 py-3 font-semibold">{{ $s->cashier?->name }}</td>
                            <td class="px-3 py-3 font-mono">{{ $currency }} {{ number_format((float) $s->opening_cash, 2) }}</td>
                            <td class="px-3 py-3 font-mono">{{ $currency }} {{ number_format((float) $s->expectedCashBalance(), 2) }}</td>
                            <td class="px-3 py-3 font-mono font-bold {{ (float) $s->variance_amount != 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $currency }} {{ number_format((float) $s->variance_amount, 2) }}</td>
                            <td class="px-3 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold {{ $s->status === 'verified' ? 'bg-emerald-50 text-emerald-700' : ($s->status === 'open' ? 'bg-teal-50 text-teal-800' : 'bg-amber-50 text-amber-800') }}">
                                    {{ ucfirst(str_replace('_', ' ', (string) $s->status)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('cashier.shifts.show', $s) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 font-semibold">{{ __('shms.view') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $shifts->links() }}</div>
    </div>
</div>
@endsection
