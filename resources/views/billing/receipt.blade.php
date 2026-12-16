@extends('layouts.app')

@section('title', 'Receipt ' . $payment->receipt_no . ' — SHMS')

@section('content')
@php $sw = app()->getLocale() === 'sw'; @endphp
<div class="max-w-2xl mx-auto space-y-4 pb-16 lg:pb-6">
    <div class="flex items-center justify-between no-print">
        <a href="{{ route('billing.index', ['client_id' => $payment->client_id]) }}" class="text-xs font-semibold text-[#0B1F3A] hover:underline">&larr; {{ $sw ? 'Rudi kwenye Bili ya Mteja' : 'Back to Client Billing Folio' }}</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">
            &#128424; {{ $sw ? 'Chapisha Stakabadhi / Save PDF' : 'Print Official Receipt' }}
        </button>
    </div>

    <div class="bg-white border-2 border-[#0B1F3A] rounded-2xl overflow-hidden shadow-sm">
        {{-- Header --}}
        <div class="bg-[#0B1F3A] text-white p-5 sm:p-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-xs font-mono text-teal-300 uppercase tracking-widest">Official Cash / Transfer Receipt</div>
                <h1 class="text-xl font-extrabold mt-0.5">SHMS — Sober House HMIS</h1>
                <p class="text-xs text-slate-300">{{ $payment->centre?->name }}</p>
            </div>
            <div class="text-right">
                <div class="text-[11px] uppercase text-slate-400">Receipt No</div>
                <div class="font-mono text-lg font-extrabold text-teal-300">{{ $payment->receipt_no }}</div>
                <div class="text-xs font-mono text-slate-300">{{ $payment->paid_at->format('Y-m-d H:i') }}</div>
            </div>
        </div>

        {{-- Body --}}
        <div class="p-6 space-y-5 text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div>
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">Client / Resident</div>
                    <div class="font-bold text-[#0B1F3A]">{{ $payment->client?->full_name }}</div>
                    <div class="font-mono text-xs text-slate-500">{{ $payment->client?->client_code }}</div>
                </div>
                <div>
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">Received From (Payer)</div>
                    <div class="font-bold text-[#0B1F3A]">{{ $payment->payer_name }}</div>
                    <div class="text-xs text-slate-600 uppercase">{{ $payment->payment_method }} {{ $payment->reference_no ? '• Ref: ' . $payment->reference_no : '' }}</div>
                </div>
            </div>

            <div class="p-5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
                <div class="text-xs font-bold uppercase text-emerald-800">{{ $sw ? 'Kiasi Kilichopokelewa' : 'Amount Received' }}</div>
                <div class="text-3xl font-extrabold font-mono text-[#0B1F3A] mt-1">TZS {{ number_format($payment->amount) }}</div>
            </div>

            @if($payment->invoice)
                <div class="space-y-2">
                    <div class="text-xs font-bold uppercase text-slate-500">Allocated Invoice: <span class="font-mono text-[#0B1F3A]">{{ $payment->invoice->invoice_no }}</span></div>
                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 text-slate-600">
                            <tr>
                                <th class="py-2 px-3 text-left">Description</th>
                                <th class="py-2 px-3 text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($payment->invoice->items as $item)
                                <tr>
                                    <td class="py-2 px-3">{{ $item->description }} (x{{ $item->quantity }})</td>
                                    <td class="py-2 px-3 text-right font-mono">TZS {{ number_format($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 text-xs pt-2 font-mono font-bold">
                        <span>Invoice Net Total: TZS {{ number_format($payment->invoice->net_total) }}</span>
                        <span class="{{ $payment->invoice->balanceDue() > 0 ? 'text-red-700' : 'text-emerald-700' }}">
                            Remaining Balance: TZS {{ number_format($payment->invoice->balanceDue()) }}
                        </span>
                    </div>
                </div>
            @endif

            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                <div>Received by: <strong class="text-[#0B1F3A]">{{ $payment->receiver?->name }}</strong></div>
                <div class="font-mono">Verification: {{ strtoupper($payment->verification_status) }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
