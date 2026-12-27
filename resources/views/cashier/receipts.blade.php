@extends('layouts.app')

@section('title', __('shms.cash_receipts') . ' — SHMS')

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <a href="{{ route('cashier.dashboard') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_dashboard_title') }}</a>
            <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.cash_receipts') }}</h1>
        </div>
    </div>

    <form method="GET" action="{{ route('cashier.receipts.index') }}" class="bg-white border border-slate-200 rounded-xl p-3 flex gap-2 text-xs">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('shms.cash_search_receipts_ph') }}" class="flex-1 rounded-lg border border-slate-200 px-3 py-2">
        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
    </form>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden text-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ __('shms.receipt') }}</th>
                        <th class="px-3 py-3">{{ __('shms.date') }}</th>
                        <th class="px-3 py-3">{{ __('shms.client') }}</th>
                        <th class="px-3 py-3">{{ __('shms.invoice') }}</th>
                        <th class="px-3 py-3">{{ __('shms.payment_method') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('shms.amount') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('shms.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receipts as $r)
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-[#0F172A]">
                                {{ $r->receipt_no }}
                                @if($r->reprint_count > 0)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9.5px]">REPRINT #{{ $r->reprint_count }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 font-mono text-slate-600">{{ $r->paid_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-3 font-semibold">{{ $r->client?->full_name }}</td>
                            <td class="px-3 py-3 font-mono">{{ $r->invoice?->invoice_no }}</td>
                            <td class="px-3 py-3 uppercase">{{ $r->payment_method }}</td>
                            <td class="px-3 py-3 text-right font-mono font-bold">{{ $currency }} {{ number_format((float) $r->amount, 2) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($r->invoice)
                                        <button type="button" onclick="shmsDirectPrintRow('{{ route('cashier.invoices.show', $r->invoice) }}', this)" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold hover:bg-slate-50 cursor-pointer">Print Invoice</button>
                                    @endif
                                    <button type="button" onclick="shmsDirectPrintRow('{{ route('cashier.receipts.show', $r) }}?format=thermal80', this)" class="px-2.5 py-1 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">Print</button>
                                    <a href="{{ route('cashier.receipts.show', $r) }}" class="px-2.5 py-1 rounded-lg bg-[#0F172A] text-white font-semibold hover:bg-slate-800">View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $receipts->links() }}</div>
    </div>
</div>

<script>
function shmsDirectPrintRow(url, btn) {
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Printing...';
    let frame = document.getElementById('shmsHiddenPrintFrame');
    if (frame) frame.remove();
    frame = document.createElement('iframe');
    frame.id = 'shmsHiddenPrintFrame';
    frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
    frame.onload = function () {
        setTimeout(() => {
            try { frame.contentWindow.focus(); frame.contentWindow.print(); }
            catch (e) { window.open(url, '_blank'); }
            finally { btn.disabled = false; btn.textContent = orig; }
        }, 250);
    };
    frame.src = url;
    document.body.appendChild(frame);
}
</script>
@endsection
