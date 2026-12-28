@extends('layouts.app')

@section('title', __('shms.cash_history') . ' — SHMS')

@section('content')
<div class="max-w-[1440px] mx-auto space-y-5">
    <div>
        <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_dashboard_title') }}</a>
        <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.cash_history') }}</h1>
    </div>

    <form method="GET" action="{{ route('cashier.payments.index') }}" class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap gap-2 text-xs">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('shms.cash_search_receipts_ph') }}" class="flex-1 min-w-[180px] rounded-lg border border-slate-200 px-3 py-1.5">
        <select name="centre_id" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white">
            <option value="">{{ __('shms.all_centres') }}</option>
            @foreach($accessibleCentres as $c)
                <option value="{{ $c->id }}" @selected((string) request('centre_id') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <select name="method" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white">
            <option value="all">{{ __('shms.all_methods') }}</option>
            @foreach(['cash', 'mpesa', 'mixx', 'airtel', 'bank'] as $m)
                <option value="{{ $m }}" @selected(request('method') === $m)>{{ strtoupper($m) }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border border-slate-200 px-2 py-1.5 font-mono">
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border border-slate-200 px-2 py-1.5 font-mono">
        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
    </form>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ __('shms.receipt') }}</th>
                        <th class="px-3 py-3">{{ __('shms.client') }}</th>
                        <th class="px-3 py-3">{{ __('shms.invoice') }}</th>
                        <th class="px-3 py-3">{{ __('shms.centre') }}</th>
                        <th class="px-3 py-3">{{ __('shms.payment_method') }}</th>
                        <th class="px-3 py-3">Shift</th>
                        <th class="px-3 py-3">{{ __('shms.cash_cashier') }}</th>
                        <th class="px-3 py-3">{{ __('shms.date') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('shms.amount') }}</th>
                        <th class="px-4 py-3">{{ __('shms.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $p)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold"><a href="{{ route('cashier.receipts.show', $p) }}" class="text-[#0D9488] hover:underline">{{ $p->receipt_no }}</a></td>
                            <td class="px-3 py-3 font-semibold">{{ $p->client?->full_name }}</td>
                            <td class="px-3 py-3 font-mono">{{ $p->invoice?->invoice_no ?? '—' }}</td>
                            <td class="px-3 py-3 font-mono">{{ $p->centre?->code }}</td>
                            <td class="px-3 py-3 uppercase">{{ $p->payment_method }}</td>
                            <td class="px-3 py-3 font-mono text-slate-500">{{ $p->shift?->shift_no ?? '—' }}</td>
                            <td class="px-3 py-3">{{ $p->receiver?->name }}</td>
                            <td class="px-3 py-3 font-mono text-slate-500">{{ $p->paid_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-3 text-right font-mono font-bold">{{ $currency }} {{ number_format((float) $p->amount, 2) }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-[10.5px] font-semibold">{{ ucfirst(str_replace('_', ' ', (string) $p->verification_status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $payments->links() }}</div>
    </div>
</div>
@endsection
