@extends('layouts.app')

@section('title', __('shms.receipt') . ' ' . $payment->receipt_no . ' — SHMS')

@section('content')
@php
    $verifyCode = strtoupper(substr(hash('sha256', $payment->id . '|' . $payment->receipt_no . '|' . $payment->amount . '|' . $payment->paid_at?->timestamp), 0, 12));
    $reference = 'SHMS-RCPT-' . $payment->receipt_no;
    $statusKey = 'shms.receipt_status_' . $payment->verification_status;
    $verificationLabel = \Illuminate\Support\Facades\Lang::has($statusKey)
        ? __($statusKey)
        : ucfirst(str_replace('_', ' ', (string) $payment->verification_status));
    $isVerified = $payment->verification_status === 'verified';
@endphp
<style>
.print-only { display: none; }
@media print {
    @page {
        size: A5 portrait;
        margin: 10mm 10mm 16mm;
        @bottom-center {
            content: "{{ __('shms.report_page') }} " counter(page) " {{ __('shms.report_of') }} " counter(pages);
            font-size: 8px;
        }
    }
    .print-only { display: block !important; }
    .no-print { display: none !important; }
    body { background: #fff !important; }
    .receipt-card { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; max-width: none !important; }
    .receipt-header { background: #fff !important; color: #0B1F3A !important; border-bottom: 2px solid #0B1F3A; padding: 0 0 8px !important; }
    .receipt-header .text-teal-300, .receipt-header .text-slate-300, .receipt-header .text-slate-400 { color: #334155 !important; }
    a { text-decoration: none !important; color: inherit !important; }
}
</style>

<div class="max-w-2xl mx-auto space-y-4 pb-16 lg:pb-6">
    <div class="no-print flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('billing.index', ['client_id' => $payment->client_id]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0B1F3A] hover:underline min-h-[36px]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            {{ __('shms.receipt_back_folio') }}
        </a>
        <button type="button" onclick="window.print()" class="px-3.5 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
            {{ __('shms.receipt_print') }}
        </button>
    </div>

    <article class="receipt-card bg-white border-2 border-[#0B1F3A] rounded-2xl overflow-hidden shadow-sm">
        {{-- Screen header --}}
        <div class="receipt-header bg-[#0B1F3A] text-white p-5 sm:p-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-mono text-teal-300 uppercase tracking-widest">{{ __('shms.receipt_official') }}</div>
                <h1 class="text-xl font-extrabold mt-0.5">SHMS — {{ __('shms.app_name') }}</h1>
                <p class="text-xs text-slate-300">{{ $payment->centre?->name }}</p>
            </div>
            <div class="text-right">
                <div class="text-[11px] uppercase text-slate-400">{{ __('shms.receipt_no') }}</div>
                <div class="font-mono text-lg font-extrabold text-teal-300">{{ $payment->receipt_no }}</div>
                <div class="text-xs font-mono text-slate-300">{{ $payment->paid_at?->format('d M Y H:i') }}</div>
            </div>
        </div>

        {{-- Print header --}}
        <div class="print-only px-5 pt-4 text-[10px]">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="font-extrabold text-sm">SHMS — {{ __('shms.app_name') }}</div>
                    <div class="text-[11px] font-bold">{{ __('shms.receipt_official') }}</div>
                    <div>{{ __('shms.receipt_centre') }}: {{ $payment->centre?->name ?? '—' }}</div>
                </div>
                <div class="text-right font-mono">
                    <div>{{ __('shms.receipt_no') }}: {{ $payment->receipt_no }}</div>
                    <div>{{ __('shms.receipt_date') }}: {{ $payment->paid_at?->format('d M Y H:i') }}</div>
                    <div>{{ __('shms.report_reference') }}: {{ $reference }}</div>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-5 text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div>
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ __('shms.receipt_client') }}</div>
                    <div class="font-bold text-[#0B1F3A]">{{ $payment->client?->full_name }}</div>
                    <div class="font-mono text-xs text-slate-500">{{ $payment->client?->client_code }}</div>
                </div>
                <div>
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ __('shms.receipt_received_from') }}</div>
                    <div class="font-bold text-[#0B1F3A]">{{ $payment->payer_name }}</div>
                    <div class="text-xs text-slate-600 uppercase">
                        {{ $payment->payment_method }}
                        @if($payment->reference_no) &bull; {{ __('shms.reference') }}: {{ $payment->reference_no }} @endif
                    </div>
                </div>
            </div>

            <div class="p-5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
                <div class="text-xs font-bold uppercase text-emerald-800">{{ __('shms.receipt_amount_received') }}</div>
                <div class="text-3xl font-extrabold font-mono text-[#0B1F3A] mt-1">TZS {{ number_format((float) $payment->amount) }}</div>
            </div>

            @if($payment->invoice)
                <div class="space-y-2">
                    <div class="text-xs font-bold uppercase text-slate-500">
                        {{ __('shms.receipt_allocated_invoice') }}:
                        <span class="font-mono text-[#0B1F3A]">{{ $payment->invoice->invoice_no }}</span>
                    </div>
                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table class="w-full text-xs">
                            <caption class="sr-only">{{ __('shms.receipt_allocated_invoice') }}</caption>
                            <thead class="bg-slate-100 text-slate-600">
                                <tr>
                                    <th scope="col" class="py-2 px-3 text-left">{{ __('shms.col_description') }}</th>
                                    <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_line_total') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($payment->invoice->items as $item)
                                    <tr>
                                        <td class="py-2 px-3">{{ $item->description }} (x{{ $item->quantity }})</td>
                                        <td class="py-2 px-3 text-right font-mono">TZS {{ number_format((float) $item->line_total) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 text-xs pt-2 font-mono font-bold">
                        <span>{{ __('shms.receipt_invoice_net') }}: TZS {{ number_format((float) $payment->invoice->net_total) }}</span>
                        <span class="{{ $payment->invoice->balanceDue() > 0 ? 'text-red-700' : 'text-emerald-700' }}">
                            {{ __('shms.receipt_remaining_balance') }}: TZS {{ number_format((float) $payment->invoice->balanceDue()) }}
                        </span>
                    </div>
                </div>
            @endif

            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div>
                    <div class="text-[10px] uppercase text-slate-500 font-semibold">{{ __('shms.receipt_verification_code') }}</div>
                    <div class="font-mono font-bold text-[#0B1F3A]">{{ $payment->receipt_no }}-{{ $verifyCode }}</div>
                </div>
                <span class="px-2 py-0.5 rounded border text-[11px] font-bold {{ $isVerified ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
                    {{ $verificationLabel }}
                </span>
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <div>{{ __('shms.receipt_received_by') }}: <strong class="text-[#0B1F3A]">{{ $payment->receiver?->name ?? '—' }}</strong></div>
                <div class="font-mono">{{ __('shms.receipt_verify_ref') }}: {{ $reference }}</div>
            </div>

            {{-- Print footer --}}
            <div class="print-only border-t border-slate-400 pt-3 text-[10px]">
                <div class="grid grid-cols-2 gap-8 mb-2">
                    <div class="border-t border-slate-400 pt-1.5">
                        <div class="font-bold">{{ __('shms.receipt_signature_payer') }}</div>
                        <div class="text-slate-500">{{ __('shms.doc_signature_date') }}: ______________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-1.5">
                        <div class="font-bold">{{ __('shms.receipt_signature_cashier') }}</div>
                        <div class="text-slate-500">{{ $payment->receiver?->name ?? '—' }} &bull; {{ __('shms.doc_signature_stamp') }}: ____________</div>
                    </div>
                </div>
                <div class="text-center text-slate-500">{{ __('shms.receipt_authenticity') }}</div>
            </div>
        </div>
    </article>
</div>
@endsection
