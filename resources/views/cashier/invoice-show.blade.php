@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_no . ' — SHMS')

@section('content')
@php
    $balance = $invoice->balanceDue();
    $isOverdue = $balance > 0 && $invoice->due_date && $invoice->due_date->isPast();
    $statusBadge = match (true) {
        $invoice->status === 'voided' => ['label' => 'VOIDED', 'cls' => 'bg-slate-100 text-slate-500 border-slate-300'],
        $invoice->status === 'waived' => ['label' => 'WAIVED', 'cls' => 'bg-slate-100 text-slate-600 border-slate-300'],
        $balance <= 0 => ['label' => 'PAID IN FULL', 'cls' => 'bg-emerald-50 text-emerald-700 border-emerald-300'],
        $isOverdue => ['label' => 'OVERDUE', 'cls' => 'bg-red-50 text-[#DC2626] border-red-300'],
        (float) $invoice->amount_paid > 0 => ['label' => 'PARTIALLY PAID', 'cls' => 'bg-amber-50 text-[#D97706] border-amber-300'],
        default => ['label' => 'UNPAID', 'cls' => 'bg-slate-100 text-[#0F172A] border-slate-300'],
    };
    $agreement = $invoice->agreement;
    $schemeLabel = match ($agreement?->payer_mode) {
        'partial_sponsor' => 'Partial Sponsor' . ($agreement?->sponsor_name ? ' (' . $agreement->sponsor_name . ')' : ''),
        'full_sponsor' => 'Full Sponsor' . ($agreement?->sponsor_name ? ' (' . $agreement->sponsor_name . ')' : ''),
        default => 'Family Self-Pay (100%)',
    };
    $approvedAdjustments = $invoice->adjustments->where('status', 'approved');
@endphp

<style>
@media print {
    @page { size: A4 portrait; margin: 12mm; }
    body { background: #fff !important; }
    .invoice-sheet { border: 0 !important; box-shadow: none !important; border-radius: 0 !important; max-width: none !important; }
}
</style>

<div class="max-w-4xl mx-auto space-y-4 pb-12">
    {{-- Screen Action Bar (Hidden on Print) --}}
    <div class="flex flex-wrap items-center justify-between gap-2 no-print text-xs">
        <a href="{{ route('cashier.payments.create', ['client_id' => $invoice->client_id]) }}" class="inline-flex items-center gap-1.5 font-semibold text-[#0D9488] hover:underline">
            &larr; Back to Client Bill
        </a>
        <div class="flex flex-wrap items-center gap-2">
            @if($balance > 0 && !in_array($invoice->status, ['voided', 'waived'], true))
                <a href="{{ route('cashier.payments.create', ['client_id' => $invoice->client_id]) }}"
                   class="px-3.5 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                    Collect Payment ({{ $currency }} {{ number_format($balance, 0) }})
                </a>
            @endif
            <a href="{{ route('cashier.invoices.pdf', $invoice) }}"
               class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-bold inline-flex items-center gap-1.5">
                <svg class="w-4 h-4 text-[#0D9488]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Download PDF (A4)
            </a>
            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold inline-flex items-center gap-1.5 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                Print / Save PDF (A4)
            </button>
        </div>
    </div>

    {{-- Official Institutional A4 Invoice Sheet --}}
    <article class="invoice-sheet bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        {{-- Top Brand Stripe --}}
        <div class="h-2 bg-gradient-to-r from-[#0F172A] via-[#0D9488] to-[#0F172A]"></div>

        <div class="p-6 sm:p-8 space-y-6">
            {{-- Institutional Letterhead & Invoice Metadata --}}
            <div class="flex flex-wrap items-start justify-between gap-4 pb-6 border-b border-slate-200">
                <div class="flex items-start gap-3.5">
                    @if(!empty($companyProfile['logo_url']))
                        <div class="w-14 h-14 rounded-xl border border-slate-200 bg-white p-1.5 flex items-center justify-center shrink-0">
                            <img src="{{ $companyProfile['logo_url'] }}" alt="{{ $institutionName }} Logo" class="max-w-full max-h-full object-contain">
                        </div>
                    @else
                        <span class="w-12 h-12 rounded-xl bg-[#0F172A] text-white font-extrabold text-lg flex items-center justify-center shrink-0">
                            {{ strtoupper(substr((string) $institutionName, 0, 1)) }}
                        </span>
                    @endif
                    <div class="space-y-0.5">
                        <h1 class="text-lg font-extrabold text-[#0F172A] tracking-tight leading-tight">{{ $institutionName }}</h1>
                        @if(!empty($companyProfile['tagline']))
                            <div class="text-xs font-semibold text-[#0D9488]">{{ $companyProfile['tagline'] }}</div>
                        @endif
                        <div class="text-[11px] font-semibold text-slate-700">Centre: {{ $invoice->centre?->name }} ({{ $invoice->centre?->code }})</div>
                        <div class="text-[11px] text-slate-500 pt-0.5">
                            {{ $institutionAddress }} &middot; Tel: {{ $institutionPhone }}@if(!empty($companyProfile['phone_alt'])) / {{ $companyProfile['phone_alt'] }}@endif
                            @if(!empty($companyProfile['email'])) &middot; {{ $companyProfile['email'] }}@endif
                            @if(!empty($companyProfile['website'])) &middot; {{ $companyProfile['website'] }}@endif
                        </div>
                        @if(!empty($companyProfile['reg_no']) || !empty($companyProfile['tin']))
                            <div class="font-mono text-[10.5px] text-slate-500">
                                @if(!empty($companyProfile['reg_no'])) Reg No: {{ $companyProfile['reg_no'] }} @endif
                                @if(!empty($companyProfile['tin'])) &middot; TIN: {{ $companyProfile['tin'] }} @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="text-right space-y-1">
                    <div class="text-[10.5px] font-bold uppercase tracking-widest text-slate-400">Official Institutional Invoice</div>
                    <div class="font-mono text-xl font-extrabold text-[#0F172A]">{{ $invoice->invoice_no }}</div>
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-md border text-[10.5px] font-extrabold tracking-wider {{ $statusBadge['cls'] }}">
                            {{ $statusBadge['label'] }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Bill To + Scheme + Key Dates --}}
            <div class="grid sm:grid-cols-3 gap-4 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Billed To (Client)</div>
                    <div class="font-bold text-sm text-[#0F172A]">{{ $invoice->client?->full_name }}</div>
                    <div class="font-mono text-[11px] text-slate-600">{{ $invoice->client?->client_code }}</div>
                    @if($invoice->client?->activeAdmission?->bed)
                        <div class="text-[11px] text-slate-600">{{ $invoice->client->activeAdmission->bed->displayLabel() }}</div>
                    @endif
                    @if($invoice->client?->primaryGuardian)
                        <div class="text-[11px] text-slate-500 pt-1 border-t border-slate-200/70">
                            Guardian: <strong>{{ $invoice->client->primaryGuardian->full_name }}</strong>
                            @if($invoice->client->primaryGuardian->phone) ({{ $invoice->client->primaryGuardian->phone }})@endif
                        </div>
                    @endif
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Billing Scheme &amp; Payer</div>
                    <div class="font-bold text-[#0F172A]">{{ $schemeLabel }}</div>
                    <div class="text-[11px] text-slate-600">Invoice Payer: <strong class="uppercase">{{ $invoice->payer_type ?: 'Family' }}</strong></div>
                    @if($agreement && (float) $agreement->monthly_agreed_fee > 0)
                        <div class="font-mono text-[11px] text-slate-500 pt-1 border-t border-slate-200/70">
                            Monthly Plan: {{ $currency }} {{ number_format((float) $agreement->monthly_agreed_fee, 0) }}
                        </div>
                    @endif
                    @if($agreement?->intake?->financial_clearance_status === 'approved_payment_plan')
                        <span class="inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">Approved Payment Plan</span>
                    @endif
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5 font-mono text-[11px]">
                    <div class="text-[10px] font-sans font-bold uppercase tracking-wider text-slate-400">Invoice Schedule</div>
                    <div class="flex justify-between"><span class="text-slate-500 font-sans">Issued:</span><strong class="text-slate-800">{{ $invoice->created_at?->format('d M Y') }}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500 font-sans">Due Date:</span><strong class="{{ $isOverdue ? 'text-[#DC2626]' : 'text-slate-800' }}">{{ $invoice->due_date?->format('d M Y') ?? 'On Receipt' }}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500 font-sans">Period:</span><strong class="text-slate-800">{{ $invoice->billing_period ?: '—' }}</strong></div>
                    <div class="flex justify-between"><span class="text-slate-500 font-sans">Issued By:</span><span class="font-sans text-slate-700">{{ $invoice->issuer?->name ?? 'Cashier' }}</span></div>
                </div>
            </div>

            {{-- Itemized Services & Charges Table --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#0F172A] text-white text-[10.5px] uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="py-2.5 px-4 w-10">#</th>
                            <th scope="col" class="py-2.5 px-3">Service / Charge Description</th>
                            <th scope="col" class="py-2.5 px-3 text-right w-16">Qty</th>
                            <th scope="col" class="py-2.5 px-3 text-right w-32">Unit Price</th>
                            <th scope="col" class="py-2.5 px-4 text-right w-36">Line Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($invoice->items as $idx => $item)
                            <tr>
                                <td class="py-3 px-4 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-semibold text-[#0F172A]">{{ $item->description }}</div>
                                    <div class="text-[10.5px] text-slate-400 uppercase">{{ str_replace('_', ' ', (string) $item->source_type) }}</div>
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-700">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                                <td class="py-3 px-3 text-right font-mono text-slate-700">{{ $currency }} {{ number_format((float) $item->unit_price, 0) }}</td>
                                <td class="py-3 px-4 text-right font-mono font-bold text-[#0F172A]">{{ $currency }} {{ number_format((float) $item->line_total, 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">No billable items on this invoice yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Financial Summary & Payment Instructions --}}
            <div class="grid sm:grid-cols-2 gap-6 items-start">
                {{-- Left: Payment Instructions & Approved Discounts --}}
                <div class="space-y-3 text-xs">
                    @if($approvedAdjustments->isNotEmpty())
                        <div class="p-3.5 rounded-xl bg-teal-50/70 border border-teal-200 space-y-1">
                            <div class="font-bold text-[#0F766E] text-[11px] uppercase">Approved Discounts / Waivers</div>
                            @foreach($approvedAdjustments as $adj)
                                <div class="flex justify-between text-teal-900">
                                    <span>{{ ucfirst(str_replace('_', ' ', $adj->adjustment_type)) }} — {{ $adj->reason }}</span>
                                    <strong class="font-mono">-{{ $currency }} {{ number_format((float) $adj->amount, 0) }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                        <div class="font-bold text-[#0F172A] text-[11px] uppercase tracking-wider">Payment Instructions</div>
                        <p class="text-slate-600 leading-relaxed">{{ $paymentInstructions }}</p>
                    </div>
                </div>

                {{-- Right: Monospace Totals Block --}}
                <div class="border border-slate-200 rounded-xl overflow-hidden text-xs font-mono">
                    <div class="p-4 space-y-2 bg-white">
                        <div class="flex justify-between text-slate-600">
                            <span class="font-sans">Subtotal</span>
                            <span>{{ $currency }} {{ number_format((float) $invoice->subtotal, 0) }}</span>
                        </div>
                        @if((float) $invoice->discount_total > 0)
                            <div class="flex justify-between text-emerald-700">
                                <span class="font-sans">Approved Discounts / Waivers</span>
                                <span>-{{ $currency }} {{ number_format((float) $invoice->discount_total, 0) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between font-bold text-[#0F172A] pt-2 border-t border-slate-200">
                            <span class="font-sans">Net Invoice Total</span>
                            <span>{{ $currency }} {{ number_format((float) $invoice->net_total, 0) }}</span>
                        </div>
                        <div class="flex justify-between text-emerald-700 font-semibold">
                            <span class="font-sans">Amount Paid</span>
                            <span>{{ $currency }} {{ number_format((float) $invoice->amount_paid, 0) }}</span>
                        </div>
                    </div>
                    <div class="px-4 py-3.5 {{ $balance > 0 ? 'bg-amber-50 border-t border-amber-200 text-[#0F172A]' : 'bg-emerald-50 border-t border-emerald-200 text-emerald-900' }} flex items-center justify-between">
                        <span class="font-sans font-extrabold uppercase tracking-wider text-xs">{{ $balance > 0 ? 'Balance Due' : 'Balance Settled' }}</span>
                        <span class="text-lg font-extrabold {{ $balance > 0 ? 'text-[#D97706]' : 'text-emerald-700' }}">{{ $currency }} {{ number_format($balance, 0) }}</span>
                    </div>
                </div>
            </div>

            {{-- Payment Receipts Applied to This Invoice --}}
            @if($invoice->payments->isNotEmpty())
                <div class="space-y-2 text-xs">
                    <div class="font-bold text-[#0F172A] uppercase text-[11px] tracking-wider">Payments Recorded Against This Invoice</div>
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] uppercase text-slate-500">
                                <tr>
                                    <th class="py-2 px-3">Receipt No</th>
                                    <th class="py-2 px-3">Date</th>
                                    <th class="py-2 px-3">Method &amp; Ref</th>
                                    <th class="py-2 px-3">Received By</th>
                                    <th class="py-2 px-3 text-right">Amount</th>
                                    <th class="py-2 px-3 text-right no-print">Receipt</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($invoice->payments as $pmt)
                                    <tr>
                                        <td class="py-2 px-3 font-mono font-bold text-[#0D9488]">{{ $pmt->receipt_no }}</td>
                                        <td class="py-2 px-3 font-mono text-slate-600">{{ $pmt->paid_at?->format('d M Y H:i') }}</td>
                                        <td class="py-2 px-3 uppercase text-slate-700">{{ $pmt->payment_method }} @if($pmt->reference_no)<span class="font-mono text-slate-500">({{ $pmt->reference_no }})</span>@endif</td>
                                        <td class="py-2 px-3 text-slate-600">{{ $pmt->receiver?->name ?? '—' }}</td>
                                        <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">{{ $currency }} {{ number_format((float) $pmt->amount, 0) }}</td>
                                        <td class="py-2 px-3 text-right no-print">
                                            <a href="{{ route('cashier.receipts.show', $pmt) }}" class="text-[#0D9488] font-semibold hover:underline">Thermal / A5 &rarr;</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Official Bank & Mobile Money Payment Channels (from Company Profile Settings) --}}
            @if(!empty($companyProfile['bank_name']) || !empty($companyProfile['bank_account_no']) || !empty($companyProfile['mobile_money']))
                <div class="p-4 rounded-xl bg-teal-50/50 border border-teal-200 grid sm:grid-cols-2 gap-3 text-xs">
                    @if(!empty($companyProfile['bank_name']) || !empty($companyProfile['bank_account_no']))
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#0F766E] mb-1">Official Bank Account</div>
                            <div class="font-bold text-[#0F172A]">{{ $companyProfile['bank_name'] }}@if(!empty($companyProfile['bank_branch'])) ({{ $companyProfile['bank_branch'] }})@endif</div>
                            @if(!empty($companyProfile['bank_account_name']))<div class="text-slate-600">Account Name: <strong>{{ $companyProfile['bank_account_name'] }}</strong></div>@endif
                            @if(!empty($companyProfile['bank_account_no']))<div class="font-mono font-bold text-[#0F172A]">Account No: {{ $companyProfile['bank_account_no'] }}</div>@endif
                        </div>
                    @endif
                    @if(!empty($companyProfile['mobile_money']))
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#0F766E] mb-1">Mobile Money Channels</div>
                            <div class="font-mono text-slate-800">{{ $companyProfile['mobile_money'] }}</div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Signatures & Institutional Stamp Footer --}}
            <div class="pt-6 border-t border-slate-200 grid grid-cols-2 gap-8 text-[11px] text-slate-500">
                <div>
                    <div class="border-t border-slate-300 pt-2 mt-6">
                        <div class="font-bold text-slate-800">Prepared By (Cashier / Finance)</div>
                        <div>{{ $invoice->issuer?->name ?? auth()->user()?->name }} &middot; Stamp &amp; Date</div>
                    </div>
                </div>
                <div>
                    <div class="border-t border-slate-300 pt-2 mt-6">
                        <div class="font-bold text-slate-800">Acknowledged By (Guardian / Sponsor)</div>
                        <div>Name, Signature &amp; Date</div>
                    </div>
                </div>
            </div>
            @if(!empty($companyProfile['footer_note']))
                <div class="pt-3 border-t border-slate-100 text-center text-[11px] text-slate-500">{{ $companyProfile['footer_note'] }}</div>
            @endif
        </div>
    </article>
</div>
@endsection
