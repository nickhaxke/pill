@extends('layouts.app')

@section('title', __('shms.rec_reports_title') . ' — SHMS')

@section('content')
<div class="max-w-[1440px] mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('reception.index') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.nav_reception') }}</a>
            <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.rec_reports_title') }}</h1>
        </div>
        <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-[#0F172A] text-white text-xs font-bold cursor-pointer no-print">
            {{ __('shms.print') }}
        </button>
    </div>

    <form method="GET" action="{{ route('reception.reports') }}" class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center gap-2 text-xs no-print">
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 font-mono">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 font-mono">
        <select name="centre_id" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white">
            <option value="">{{ __('shms.all_centres') }}</option>
            @foreach($accessibleCentres as $c)
                <option value="{{ $c->id }}" @selected((string) request('centre_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="arrival_mode" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white">
            <option value="all">{{ __('shms.rec_all_arrival_modes') }}</option>
            <option value="with_guardian" @selected($modeFilter === 'with_guardian')>{{ __('shms.rec_mode_guardian') }}</option>
            <option value="adult_self_referral" @selected($modeFilter === 'adult_self_referral')>{{ __('shms.rec_mode_self') }}</option>
            <option value="institutional_referral" @selected($modeFilter === 'institutional_referral')>{{ __('shms.rec_mode_referral') }}</option>
        </select>
        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
    </form>

    {{-- Summary Strip --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.rec_rpt_arrivals_d_w_m') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-[#0F172A]">{{ $summary['daily_arrivals'] }} / {{ $summary['weekly_arrivals'] }} / {{ $summary['monthly_arrivals'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.rec_rpt_conversion') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-[#0D9488]">{{ $summary['conversion_rate'] }}%</div>
            <div class="text-[11px] text-slate-400">{{ $summary['converted_inquiries'] }} / {{ $summary['total_inquiries'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.rec_rpt_returning') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-[#0F172A]">{{ $summary['returning_clients'] }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.rec_rpt_avg_handover') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-[#0F172A]">{{ $summary['avg_handover_minutes'] }} min</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-slate-500">{{ __('shms.rec_rpt_emergencies_rej') }}</div>
            <div class="mt-1 font-mono text-lg font-extrabold text-red-600">{{ $summary['emergency_alerts'] }} / {{ $summary['rejected_withdrawn'] }}</div>
        </div>
    </div>

    {{-- Period Intakes Register --}}
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-[#0F172A]">{{ __('shms.rec_rpt_intake_register') }} ({{ $intakes->count() }})</div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">{{ __('shms.rec_col_ref') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.client') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.centre') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.rec_col_arrival') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.rec_arrival_mode') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.status') }}</th>
                        <th class="px-3 py-2.5">{{ __('shms.rec_col_next_dept') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($intakes as $row)
                        <tr>
                            <td class="px-4 py-2.5 font-mono font-bold"><a href="{{ route('reception.intakes.show', $row) }}" class="text-[#0D9488] hover:underline">{{ $row->intake_ref }}</a></td>
                            <td class="px-3 py-2.5 font-semibold">{{ $row->client?->full_name }}</td>
                            <td class="px-3 py-2.5 font-mono">{{ $row->centre?->code }}</td>
                            <td class="px-3 py-2.5 font-mono">{{ $row->arrival_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2.5">{{ ucfirst(str_replace('_', ' ', (string) $row->arrival_mode)) }}</td>
                            <td class="px-3 py-2.5">{{ $row->stageLabel() }}</td>
                            <td class="px-3 py-2.5 font-semibold">{{ $row->nextResponsibleDepartment() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
