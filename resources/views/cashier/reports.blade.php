@extends('layouts.app')

@section('title', __('shms.cash_reports') . ' — SHMS')

@section('content')
<div class="max-w-[1440px] mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_dashboard_title') }}</a>
            <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.cash_reports') }}</h1>
        </div>
        <div class="flex gap-2 text-xs no-print">
            <a href="{{ route('cashier.reports.csv', ['date_from' => $dateFrom, 'date_to' => $dateTo]) }}" class="px-3.5 py-2 rounded-xl bg-[#0D9488] text-white font-bold">CSV / Excel</a>
            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-[#0F172A] text-white font-bold cursor-pointer">{{ __('shms.print') }} / PDF</button>
        </div>
    </div>

    <form method="GET" action="{{ route('cashier.reports') }}" class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap gap-2 text-xs no-print">
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 font-mono">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 font-mono">
        <select name="centre_id" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white">
            <option value="">{{ __('shms.all_centres') }}</option>
            @foreach($accessibleCentres as $c)
                <option value="{{ $c->id }}" @selected((string) request('centre_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
    </form>

    {{-- Four Strictly Separated Financial Pillars --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
        <div class="bg-white border border-teal-200 rounded-2xl p-4">
            <div class="text-[11px] font-bold uppercase text-[#0F766E]">1. {{ __('shms.cash_institutional_revenue') }}</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format($reportSummary['institutional_revenue'], 2) }}</div>
            <div class="mt-1 text-slate-500">Cash: {{ number_format($reportSummary['cash_revenue'], 2) }} &middot; Non-Cash: {{ number_format($reportSummary['non_cash_revenue'], 2) }}</div>
        </div>
        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4">
            <div class="text-[11px] font-bold uppercase text-amber-800">2. {{ __('shms.cash_refundable_liabilities') }}</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-amber-900">{{ $currency }} {{ number_format($reportSummary['refundable_liabilities_held'], 2) }}</div>
            <div class="mt-1 text-amber-800/80">In: {{ number_format($reportSummary['deposits_received_period'], 2) }} &middot; Out: {{ number_format($reportSummary['deposits_refunded_period'], 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[11px] font-bold uppercase text-slate-500">3. {{ __('shms.cash_refunds_variance') }}</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-red-600">{{ $currency }} {{ number_format($reportSummary['refunds_executed'], 2) }}</div>
            <div class="mt-1 text-slate-500">Shift Variance: {{ number_format($reportSummary['shift_variance_total'], 2) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[11px] font-bold uppercase text-slate-500">4. {{ __('shms.cash_outstanding_receivables') }}</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format($reportSummary['outstanding_receivables'], 2) }}</div>
        </div>
    </div>

    {{-- Payment Method Breakdown --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-5 text-xs">
        <h2 class="text-sm font-bold text-[#0F172A] mb-3">{{ __('shms.cash_method_summary') }}</h2>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
            @foreach(['cash', 'mpesa', 'mixx', 'airtel', 'bank'] as $m)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="uppercase font-semibold text-slate-500">{{ $m }}</div>
                    <div class="mt-1 font-mono font-bold text-[#0F172A]">{{ $currency }} {{ number_format((float) ($methodBreakdown[$m] ?? 0), 2) }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
