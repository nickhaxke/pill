@extends('layouts.app')

@section('title', $payment->receipt_no . ' — ' . __('shms.receipt'))

@section('content')
@php
    $verifyCode = strtoupper(substr(hash('sha256', $payment->id . '|' . $payment->receipt_no . '|' . $payment->amount . '|' . $payment->paid_at?->timestamp), 0, 10));
    $isDuplicate = $payment->reprint_count > 0 || request()->boolean('reprint');
    $initialFormat = in_array(request('format'), ['thermal80', 'thermal58', 'a5', 'a4'], true) ? request('format') : 'thermal80';
@endphp

<style id="shmsReceiptPrintStyle">
@media print {
    @page { size: 80mm auto; margin: 2mm; }
    body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
    .thermal-sheet {
        width: 76mm !important;
        max-width: 76mm !important;
        margin: 0 !important;
        padding: 2mm !important;
        border: 0 !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace !important;
        color: #000 !important;
    }
    .a5-sheet {
        border: 0 !important;
        box-shadow: none !important;
        border-radius: 0 !important;
        max-width: none !important;
    }
}
</style>

<div class="max-w-3xl mx-auto space-y-4 pb-12">
    {{-- Top Control Toolbar (Hidden on Print) --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-3.5 flex flex-wrap items-center justify-between gap-3 no-print text-xs">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('cashier.receipts.index') }}" class="font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.cash_receipts') }}</a>
            @if($payment->invoice)
                <span class="text-slate-300">|</span>
                <a href="{{ route('cashier.invoices.show', $payment->invoice) }}" class="font-semibold text-slate-700 hover:text-[#0F172A] hover:underline">
                    View A4 Invoice ({{ $payment->invoice->invoice_no }})
                </a>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            {{-- Print Mode Switcher --}}
            <div class="inline-flex rounded-xl bg-slate-100 p-0.5 border border-slate-200">
                <button type="button" data-rfmt="thermal80" onclick="setReceiptFormat('thermal80')" class="rfmt-btn px-2.5 py-1.5 rounded-lg font-bold cursor-pointer">Thermal 80mm</button>
                <button type="button" data-rfmt="thermal58" onclick="setReceiptFormat('thermal58')" class="rfmt-btn px-2.5 py-1.5 rounded-lg font-bold cursor-pointer">Thermal 58mm</button>
                <button type="button" data-rfmt="a5" onclick="setReceiptFormat('a5')" class="rfmt-btn px-2.5 py-1.5 rounded-lg font-bold cursor-pointer">Official A5</button>
                <button type="button" data-rfmt="a4" onclick="setReceiptFormat('a4')" class="rfmt-btn px-2.5 py-1.5 rounded-lg font-bold cursor-pointer">Official A4</button>
            </div>

            <a href="{{ route('cashier.receipts.pdf', ['payment' => $payment, 'format' => 'thermal80']) }}" class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-bold">
                PDF 80mm
            </a>
            <a href="{{ route('cashier.receipts.pdf', ['payment' => $payment, 'format' => 'a4']) }}" class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-bold">
                PDF A4
            </a>

            <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold inline-flex items-center gap-1.5 cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                Print Receipt
            </button>

            <form method="POST" action="{{ route('cashier.receipts.reprint', $payment) }}" class="inline">
                @csrf
                <button type="submit" class="px-3 py-2 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 font-bold cursor-pointer">
                    {{ __('shms.cash_reprint_duplicate') }}
                </button>
            </form>
        </div>
    </div>

    {{-- MODE 1 & 2: THERMAL POS RECEIPT (80mm / 58mm Live Preview & Print) --}}
    <div id="thermalReceiptWrap" class="flex justify-center">
        <article id="thermalSheet" class="thermal-sheet w-[320px] bg-white border border-slate-300 rounded-xl shadow-md p-5 font-mono text-[11px] text-slate-900 leading-snug space-y-3">
            @if($isDuplicate)
                <div class="border-y-2 border-dashed border-black py-1 text-center font-extrabold tracking-wider text-[11px]">
                    *** DUPLICATE COPY (#{{ max(1, (int) $payment->reprint_count) }}) ***
                </div>
            @endif

            {{-- Header --}}
            <div class="text-center space-y-0.5 pb-2 border-b border-dashed border-slate-400">
                @if(!empty($companyProfile['logo_url']))
                    <img src="{{ $companyProfile['logo_url'] }}" alt="Logo" class="h-10 mx-auto object-contain mb-1">
                @endif
                <div class="text-[13px] font-extrabold uppercase tracking-tight">{{ $institutionName }}</div>
                <div class="text-[11px] font-bold">{{ $payment->centre?->name }}</div>
                <div class="text-[10px] text-slate-600">{{ $institutionAddress ?? 'Dar es Salaam, Tanzania' }}</div>
                <div class="text-[10px] text-slate-600">Tel: {{ $institutionPhone ?? '' }}</div>
                @if(!empty($companyProfile['tin']))
                    <div class="text-[9.5px] text-slate-600">TIN: {{ $companyProfile['tin'] }}</div>
                @endif
                <div class="pt-1 font-extrabold text-[11px] tracking-widest uppercase">OFFICIAL RECEIPT</div>
            </div>

            {{-- Metadata --}}
            <div class="space-y-1 pb-2 border-b border-dashed border-slate-400 text-[10.5px]">
                <div class="flex justify-between"><span>Receipt #:</span><strong>{{ $payment->receipt_no }}</strong></div>
                <div class="flex justify-between"><span>Date/Time:</span><span>{{ $payment->paid_at?->format('d/m/Y H:i') }}</span></div>
                <div class="flex justify-between"><span>Client:</span><strong class="text-right">{{ $payment->client?->full_name }}</strong></div>
                <div class="flex justify-between"><span>Client ID:</span><span>{{ $payment->client?->client_code }}</span></div>
                <div class="flex justify-between"><span>Payer:</span><span class="text-right">{{ $payment->payer_name }}</span></div>
                @if($payment->invoice)
                    <div class="flex justify-between"><span>Invoice #:</span><strong>{{ $payment->invoice->invoice_no }}</strong></div>
                @endif
            </div>

            {{-- Itemized Services --}}
            @if($payment->invoice && $payment->invoice->items->isNotEmpty())
                <div class="space-y-1 pb-2 border-b border-dashed border-slate-400 text-[10.5px]">
                    <div class="flex justify-between font-bold uppercase text-[10px] text-slate-600">
                        <span>Service</span>
                        <span>Amount</span>
                    </div>
                    @foreach($payment->invoice->items as $item)
                        <div class="flex justify-between gap-2">
                            <span class="truncate">{{ $item->description }}@if((float)$item->quantity != 1) x{{ rtrim(rtrim(number_format((float)$item->quantity,2),'0'),'.') }}@endif</span>
                            <span class="shrink-0">{{ number_format((float) $item->line_total, 0) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Paid Box --}}
            <div class="py-2 border-y-2 border-black space-y-1">
                <div class="flex justify-between items-baseline">
                    <span class="font-extrabold uppercase text-[11px]">AMOUNT PAID</span>
                    <span class="text-[15px] font-extrabold">{{ $currency }} {{ number_format((float) $payment->amount, 0) }}</span>
                </div>
                <div class="flex justify-between text-[10.5px]">
                    <span>Method:</span>
                    <strong class="uppercase">{{ $payment->payment_method }}@if($payment->reference_no) ({{ $payment->reference_no }})@endif</strong>
                </div>
            </div>

            {{-- Invoice Balance Summary --}}
            @if($payment->invoice)
                @php $remBal = $payment->invoice->balanceDue(); @endphp
                <div class="space-y-1 pb-2 border-b border-dashed border-slate-400 text-[10.5px]">
                    <div class="flex justify-between"><span>Invoice Total:</span><span>{{ $currency }} {{ number_format((float) $payment->invoice->net_total, 0) }}</span></div>
                    <div class="flex justify-between"><span>Total Paid:</span><span>{{ $currency }} {{ number_format((float) $payment->invoice->amount_paid, 0) }}</span></div>
                    <div class="flex justify-between font-extrabold">
                        <span>BALANCE DUE:</span>
                        <span>{{ $currency }} {{ number_format($remBal, 0) }}</span>
                    </div>
                </div>
            @endif

            {{-- Cashier & Verification Footer --}}
            <div class="text-center space-y-1 text-[10px] text-slate-600 pt-1">
                <div>Cashier: <strong class="text-slate-900">{{ $payment->receiver?->name ?? '—' }}</strong> @if($payment->shift)| Shift: {{ $payment->shift->shift_no }}@endif</div>
                <div class="font-bold text-slate-900">VERIFY: {{ $payment->receipt_no }}-{{ $verifyCode }}</div>
                <div class="pt-1 border-t border-dashed border-slate-300 font-semibold text-slate-800">Asante / Thank you for your payment</div>
                <div class="text-[9.5px]">SHMS Official Computer-Generated Receipt</div>
            </div>
        </article>
    </div>

    {{-- MODE 3: OFFICIAL A5 PAPER RECEIPT --}}
    <div id="a5ReceiptWrap" class="hidden">
        <article class="a5-sheet bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="h-1.5 bg-[#0F172A]"></div>
            <div class="p-6 space-y-5">
                @if($isDuplicate)
                    <div class="px-3 py-1.5 rounded-lg bg-amber-100 border border-amber-300 text-amber-900 text-xs font-extrabold uppercase text-center tracking-wider">
                        DUPLICATE / REPRINT COPY (#{{ max(1, (int) $payment->reprint_count) }})
                    </div>
                @endif

                <div class="flex items-start justify-between border-b border-slate-200 pb-4">
                    <div>
                        <h1 class="text-lg font-extrabold text-[#0F172A]">{{ $institutionName }}</h1>
                        <p class="text-xs font-semibold text-[#0D9488]">{{ $payment->centre?->name }}</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $institutionAddress ?? '' }} &middot; {{ $institutionPhone ?? '' }}</p>
                    </div>
                    <div class="text-right">
                        <div class="text-[10.5px] uppercase font-bold text-slate-400">{{ __('shms.official_receipt') }}</div>
                        <div class="font-mono text-lg font-extrabold text-[#0D9488]">{{ $payment->receipt_no }}</div>
                        <div class="font-mono text-[11px] text-slate-500">{{ $payment->paid_at?->format('d M Y H:i') }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <div><span class="text-slate-500">{{ __('shms.client') }}:</span> <strong class="text-[#0F172A]">{{ $payment->client?->full_name }}</strong> ({{ $payment->client?->client_code }})</div>
                    <div><span class="text-slate-500">{{ __('shms.invoice') }}:</span> <span class="font-mono font-bold">{{ $payment->invoice?->invoice_no ?? '—' }}</span></div>
                    <div><span class="text-slate-500">{{ __('shms.payer_name') }}:</span> <strong>{{ $payment->payer_name }}</strong></div>
                    <div><span class="text-slate-500">{{ __('shms.payment_method') }}:</span> <strong class="uppercase">{{ $payment->payment_method }}</strong> @if($payment->reference_no)({{ $payment->reference_no }})@endif</div>
                    <div><span class="text-slate-500">{{ __('shms.cash_cashier') }}:</span> {{ $payment->receiver?->name }}</div>
                    <div><span class="text-slate-500">Shift:</span> <span class="font-mono">{{ $payment->shift?->shift_no ?? '—' }}</span></div>
                </div>

                @if($payment->invoice && $payment->invoice->items->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden text-xs">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 px-3">Service / Description</th>
                                    <th class="py-2 px-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($payment->invoice->items as $item)
                                    <tr>
                                        <td class="py-2 px-3 text-slate-800">{{ $item->description }} (x{{ rtrim(rtrim(number_format((float)$item->quantity,2),'0'),'.') }})</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ $currency }} {{ number_format((float) $item->line_total, 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase text-emerald-900">{{ __('shms.amount_paid') }}</span>
                    <span class="font-mono text-2xl font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format((float) $payment->amount, 0) }}</span>
                </div>

                @if($payment->invoice)
                    <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-100 font-mono">
                        <span class="text-slate-600">Invoice Total: {{ $currency }} {{ number_format((float) $payment->invoice->net_total, 0) }}</span>
                        <span class="font-bold {{ $payment->invoice->balanceDue() > 0 ? 'text-[#D97706]' : 'text-emerald-700' }}">
                            {{ __('shms.balance_due') }}: {{ $currency }} {{ number_format($payment->invoice->balanceDue(), 0) }}
                        </span>
                    </div>
                @endif

                <div class="pt-4 border-t border-slate-200 grid grid-cols-2 gap-6 text-[11px] text-slate-500">
                    <div>
                        <div class="border-t border-slate-300 pt-1.5 mt-5 font-semibold text-slate-700">Payer Signature</div>
                    </div>
                    <div>
                        <div class="border-t border-slate-300 pt-1.5 mt-5 font-semibold text-slate-700">Cashier Signature &amp; Stamp ({{ $payment->receiver?->name }})</div>
                    </div>
                </div>
                <div class="text-center font-mono text-[10px] text-slate-400">Verification Code: {{ $payment->receipt_no }}-{{ $verifyCode }}</div>
            </div>
        </article>
    </div>
</div>

<script>
function setReceiptFormat(fmt) {
    const tWrap = document.getElementById('thermalReceiptWrap');
    const aWrap = document.getElementById('a5ReceiptWrap');
    const sheet = document.getElementById('thermalSheet');
    const styleEl = document.getElementById('shmsReceiptPrintStyle');

    document.querySelectorAll('.rfmt-btn').forEach(btn => {
        const active = btn.dataset.rfmt === fmt;
        btn.className = active
            ? 'rfmt-btn px-2.5 py-1.5 rounded-lg font-bold bg-[#0F172A] text-white cursor-pointer'
            : 'rfmt-btn px-2.5 py-1.5 rounded-lg font-bold text-slate-600 hover:text-slate-900 cursor-pointer';
    });

    if (fmt === 'a5' || fmt === 'a4') {
        tWrap.classList.add('hidden');
        aWrap.classList.remove('hidden');
        const pageSize = fmt === 'a4' ? 'A4 portrait' : 'A5 portrait';
        styleEl.textContent = `@media print { @page { size: ${pageSize}; margin: 12mm; } body { background: #fff !important; } .a5-sheet { border: 0 !important; box-shadow: none !important; border-radius: 0 !important; max-width: none !important; } }`;
    } else {
        aWrap.classList.add('hidden');
        tWrap.classList.remove('hidden');
        const is58 = fmt === 'thermal58';
        sheet.style.width = is58 ? '230px' : '320px';
        sheet.style.fontSize = is58 ? '10px' : '11px';
        const pageW = is58 ? '58mm' : '80mm';
        const innerW = is58 ? '54mm' : '76mm';
        styleEl.textContent = `@media print { @page { size: ${pageW} auto; margin: 2mm; } body { background: #fff !important; margin: 0 !important; padding: 0 !important; } .thermal-sheet { width: ${innerW} !important; max-width: ${innerW} !important; margin: 0 !important; padding: 2mm !important; border: 0 !important; box-shadow: none !important; border-radius: 0 !important; color: #000 !important; } }`;
    }
}
document.addEventListener('DOMContentLoaded', () => setReceiptFormat(@json($initialFormat)));
</script>
@endsection
