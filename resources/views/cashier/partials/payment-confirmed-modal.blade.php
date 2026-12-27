@if(!empty($confirmedPayment))
@php
    $cpInv = $confirmedPayment->invoice;
    $cpRemaining = $cpInv ? $cpInv->balanceDue() : 0.0;
    $cpVerifyCode = strtoupper(substr(hash('sha256', $confirmedPayment->id.'|'.$confirmedPayment->receipt_no.'|'.$confirmedPayment->amount), 0, 12));
    $cpMethodLabel = match ($confirmedPayment->payment_method) {
        'cash' => 'Cash',
        'mpesa' => 'M-Pesa',
        'mixx' => 'Mixx by Yas',
        'airtel' => 'Airtel Money',
        'bank' => 'Bank Transfer',
        default => strtoupper((string) $confirmedPayment->payment_method),
    };
    $cpReceiptBaseUrl = route('cashier.receipts.show', $confirmedPayment);
    $cpInvoiceUrl = $cpInv ? route('cashier.invoices.show', $cpInv) : null;
@endphp
<div id="paymentConfirmedModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 no-print" role="dialog" aria-modal="true" aria-labelledby="paymentConfirmedModal-title">
    <div onclick="closePaymentConfirmedModal()" aria-hidden="true" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[2px]"></div>

    <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden text-xs">
        {{-- Top Green Confirmation Banner --}}
        <div class="px-6 py-4 bg-emerald-600 text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div>
                    <h2 id="paymentConfirmedModal-title" class="text-base font-extrabold tracking-tight">Payment Confirmed</h2>
                    <div class="font-mono text-[11px] text-emerald-100">Receipt {{ $confirmedPayment->receipt_no }} &middot; Verified #{{ $cpVerifyCode }}</div>
                </div>
            </div>
            <button type="button" onclick="closePaymentConfirmedModal()" class="w-8 h-8 rounded-lg text-white/80 hover:text-white hover:bg-white/15 flex items-center justify-center text-lg cursor-pointer" aria-label="Close">&times;</button>
        </div>

        <div class="p-6 space-y-4">
            {{-- Amount Paid & Remaining Balance Hero --}}
            <div class="grid grid-cols-2 gap-3">
                <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Amount Received</div>
                    <div class="mt-1 font-mono text-lg font-extrabold text-emerald-700">{{ $currency }} {{ number_format((float) $confirmedPayment->amount, 0) }}</div>
                </div>
                <div class="p-3.5 rounded-xl {{ $cpRemaining <= 0 ? 'bg-slate-50 border-slate-200' : 'bg-amber-50 border-amber-200' }} border">
                    <div class="text-[10px] font-bold uppercase tracking-wider {{ $cpRemaining <= 0 ? 'text-slate-500' : 'text-amber-800' }}">Remaining Balance</div>
                    @if($cpRemaining <= 0)
                        <div class="mt-1 font-mono text-base font-extrabold text-emerald-700">PAID IN FULL &#10003;</div>
                    @else
                        <div class="mt-1 font-mono text-lg font-extrabold text-[#D97706]">{{ $currency }} {{ number_format($cpRemaining, 0) }}</div>
                    @endif
                </div>
            </div>

            {{-- Accountability: Who Confirmed Receiving the Money --}}
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Confirmation &amp; Accountability</div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-1.5">
                    <div>
                        <span class="text-slate-500">Confirmed &amp; Received By:</span>
                        <div class="font-bold text-[#0F172A]">{{ $confirmedPayment->receiver?->name ?? auth()->user()->name }}</div>
                    </div>
                    <div>
                        <span class="text-slate-500">Confirmed At:</span>
                        <div class="font-mono font-semibold text-slate-800">{{ $confirmedPayment->paid_at?->format('d M Y, H:i') }}</div>
                    </div>
                    <div>
                        <span class="text-slate-500">Client:</span>
                        <div class="font-semibold text-slate-800">{{ $confirmedPayment->client?->full_name }} <span class="font-mono text-[10.5px] text-slate-500">({{ $confirmedPayment->client?->client_code }})</span></div>
                    </div>
                    <div>
                        <span class="text-slate-500">Payer:</span>
                        <div class="font-semibold text-slate-800">{{ $confirmedPayment->payer_name }}</div>
                    </div>
                    <div>
                        <span class="text-slate-500">Payment Method:</span>
                        <div class="font-semibold text-slate-800">
                            {{ $cpMethodLabel }}
                            @if($confirmedPayment->reference_no)
                                <span class="font-mono text-[10.5px] text-[#0D9488]">&middot; {{ $confirmedPayment->reference_no }}</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <span class="text-slate-500">Cashier Shift / Invoice:</span>
                        <div class="font-mono font-semibold text-slate-800">
                            {{ $confirmedPayment->shift?->shift_no ?? '—' }}
                            @if($cpInv)
                                &middot; {{ $cpInv->invoice_no }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Receipt Paper Format Picker (Instant Direct Print — No Page Redirect!) --}}
            <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-[11px] font-semibold text-slate-600">Receipt Paper Size:</span>
                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-[11px]">
                    <button type="button" data-cp-fmt="thermal80" onclick="selectConfirmedReceiptFmt('thermal80')" class="cp-fmt-btn px-2.5 py-1 rounded-md font-bold bg-[#0F172A] text-white cursor-pointer">80mm</button>
                    <button type="button" data-cp-fmt="thermal58" onclick="selectConfirmedReceiptFmt('thermal58')" class="cp-fmt-btn px-2.5 py-1 rounded-md font-bold text-slate-600 hover:text-slate-900 cursor-pointer">58mm</button>
                    <button type="button" data-cp-fmt="a5" onclick="selectConfirmedReceiptFmt('a5')" class="cp-fmt-btn px-2.5 py-1 rounded-md font-bold text-slate-600 hover:text-slate-900 cursor-pointer">A5</button>
                </div>
            </div>

            {{-- 3 Simple Direct-Print Action Buttons (Zero New Pages / Zero Redirects!) --}}
            <div class="pt-1 flex flex-wrap items-center justify-end gap-2">
                @if($cpInvoiceUrl)
                    <button type="button" onclick="shmsDirectPrintInvoice(this)"
                            class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-bold inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Print / Save PDF Invoice (A4)</span>
                    </button>
                @endif
                <button type="button" onclick="shmsDirectPrintReceipt(this)"
                        class="px-4 py-2.5 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                    <span>Print Receipt</span>
                </button>
                <button type="button" onclick="closePaymentConfirmedModal()"
                        class="px-4 py-2.5 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">
                    Done
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let shmsConfirmedReceiptFmt = 'thermal80';
const shmsConfirmedReceiptBaseUrl = @json($cpReceiptBaseUrl);
const shmsConfirmedInvoiceUrl = @json($cpInvoiceUrl);

function selectConfirmedReceiptFmt(fmt) {
    shmsConfirmedReceiptFmt = fmt;
    document.querySelectorAll('.cp-fmt-btn').forEach(btn => {
        const active = btn.dataset.cpFmt === fmt;
        btn.className = active
            ? 'cp-fmt-btn px-2.5 py-1 rounded-md font-bold bg-[#0F172A] text-white cursor-pointer'
            : 'cp-fmt-btn px-2.5 py-1 rounded-md font-bold text-slate-600 hover:text-slate-900 cursor-pointer';
    });
}

function shmsDirectPrintReceipt(btn) {
    const sep = shmsConfirmedReceiptBaseUrl.includes('?') ? '&' : '?';
    shmsDirectPrint(shmsConfirmedReceiptBaseUrl + sep + 'format=' + encodeURIComponent(shmsConfirmedReceiptFmt), btn);
}

function shmsDirectPrintInvoice(btn) {
    if (!shmsConfirmedInvoiceUrl) return;
    shmsDirectPrint(shmsConfirmedInvoiceUrl, btn);
}

function shmsDirectPrint(url, btn) {
    const labelSpan = btn ? btn.querySelector('span') : null;
    const origText = labelSpan ? labelSpan.textContent : '';
    if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-70');
        if (labelSpan) labelSpan.textContent = 'Preparing print...';
    }

    let frame = document.getElementById('shmsHiddenPrintFrame');
    if (frame) frame.remove();

    frame = document.createElement('iframe');
    frame.id = 'shmsHiddenPrintFrame';
    frame.style.position = 'fixed';
    frame.style.right = '0';
    frame.style.bottom = '0';
    frame.style.width = '0';
    frame.style.height = '0';
    frame.style.border = '0';
    frame.style.opacity = '0';
    frame.style.pointerEvents = 'none';
    frame.setAttribute('aria-hidden', 'true');

    frame.onload = function () {
        setTimeout(() => {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } catch (e) {
                window.open(url, '_blank');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-70');
                    if (labelSpan) labelSpan.textContent = origText;
                }
            }
        }, 250);
    };

    frame.src = url;
    document.body.appendChild(frame);
}

function closePaymentConfirmedModal() {
    const m = document.getElementById('paymentConfirmedModal');
    if (m) m.remove();
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closePaymentConfirmedModal();
});
</script>
@endif
