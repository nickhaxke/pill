<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Invoice {{ $invoice->invoice_no }}</title>
<style>
    @page { size: A4 portrait; margin: 12mm 13mm 14mm 13mm; }
    * { box-sizing: border-box; }
    body {
        font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
        font-size: 10px;
        color: #0F172A;
        line-height: 1.45;
        margin: 0;
        padding: 0;
    }
    .top-bar { height: 5px; background: #0F172A; border-bottom: 3px solid #0D9488; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; }
    .mono { font-family: DejaVu Sans Mono, monospace; }
    .muted { color: #64748B; }
    .teal { color: #0D9488; }
    .navy { color: #0F172A; }
    .right { text-align: right; }
    .center { text-align: center; }
    .bold { font-weight: 700; }
    .upper { text-transform: uppercase; letter-spacing: 0.5px; }

    .logo-box {
        width: 54px; height: 54px; border: 1px solid #E2E8F0; border-radius: 8px;
        background: #FFFFFF; text-align: center; vertical-align: middle; padding: 3px;
    }
    .logo-box img { max-width: 48px; max-height: 48px; }
    .monogram {
        width: 46px; height: 46px; border-radius: 8px; background: #0F172A; color: #FFFFFF;
        font-size: 20px; font-weight: 700; text-align: center; line-height: 46px;
    }
    .stamp {
        display: inline-block; padding: 4px 10px; border-radius: 4px;
        font-size: 9.5px; font-weight: 700; letter-spacing: 0.8px; border: 1.5px solid;
    }
    .stamp-paid { background: #ECFDF5; color: #047857; border-color: #6EE7B7; }
    .stamp-partial { background: #FFFBEB; color: #B45309; border-color: #FCD34D; }
    .stamp-overdue { background: #FEF2F2; color: #B91C1C; border-color: #FCA5A5; }
    .stamp-unpaid { background: #F1F5F9; color: #0F172A; border-color: #CBD5E1; }

    .meta-table td {
        width: 33.33%; vertical-align: top; padding: 9px 10px;
        background: #F8FAFC; border: 1px solid #E2E8F0;
    }
    .meta-label { font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #64748B; margin-bottom: 4px; }

    .items-table { margin-top: 14px; border: 1px solid #CBD5E1; }
    .items-table th {
        background: #0F172A; color: #FFFFFF; font-size: 8.5px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.5px; padding: 7px 8px; text-align: left;
    }
    .items-table td { padding: 7px 8px; border-bottom: 1px solid #E2E8F0; vertical-align: top; }
    .items-table tr:nth-child(even) td { background: #F8FAFC; }

    .totals-box { width: 245px; margin-left: auto; margin-top: 10px; border: 1px solid #CBD5E1; }
    .totals-box td { padding: 5px 9px; border-bottom: 1px solid #E2E8F0; }
    .totals-box .balance-row td { background: #0F172A; color: #FFFFFF; font-size: 11px; font-weight: 700; padding: 7px 9px; border-bottom: 0; }
    .totals-box .balance-paid td { background: #047857; color: #FFFFFF; font-size: 11px; font-weight: 700; padding: 7px 9px; border-bottom: 0; }

    .section-title {
        font-size: 8.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.7px;
        color: #475569; margin: 14px 0 5px 0;
    }
    .pay-table { border: 1px solid #E2E8F0; font-size: 9px; }
    .pay-table th { background: #F1F5F9; color: #475569; padding: 5px 7px; text-align: left; font-size: 8px; text-transform: uppercase; border-bottom: 1px solid #CBD5E1; }
    .pay-table td { padding: 5px 7px; border-bottom: 1px solid #E2E8F0; }

    .bank-box {
        margin-top: 12px; padding: 9px 11px; background: #F0FDFA;
        border: 1px solid #99F6E4; border-left: 4px solid #0D9488;
    }
    .sig-table { margin-top: 22px; }
    .sig-line { border-top: 1px solid #94A3B8; padding-top: 4px; margin-top: 26px; font-size: 9px; color: #334155; font-weight: 700; }
    .footer {
        margin-top: 14px; padding-top: 8px; border-top: 1px solid #E2E8F0;
        font-size: 8.5px; color: #64748B; text-align: center;
    }
</style>
</head>
<body>
@php
    $balance = $invoice->balanceDue();
    $isOverdue = $balance > 0 && $invoice->due_date && $invoice->due_date->isPast();
    $stamp = match (true) {
        $invoice->status === 'voided' => ['VOIDED', 'stamp-unpaid'],
        $invoice->status === 'waived' => ['WAIVED', 'stamp-unpaid'],
        $balance <= 0 => ['PAID IN FULL', 'stamp-paid'],
        $isOverdue => ['OVERDUE', 'stamp-overdue'],
        (float) $invoice->amount_paid > 0 => ['PARTIALLY PAID', 'stamp-partial'],
        default => ['UNPAID', 'stamp-unpaid'],
    };
    $agreement = $invoice->agreement;
    $schemeLabel = match ($agreement?->payer_mode) {
        'partial_sponsor' => 'Partial Sponsor' . ($agreement?->sponsor_name ? ' (' . $agreement->sponsor_name . ')' : ''),
        'full_sponsor' => 'Full Sponsor' . ($agreement?->sponsor_name ? ' (' . $agreement->sponsor_name . ')' : ''),
        default => 'Family Self-Pay (100%)',
    };
    $approvedAdjustments = $invoice->adjustments->where('status', 'approved');
    $verifyHash = strtoupper(substr(hash('sha256', $invoice->id.'|'.$invoice->invoice_no.'|'.$invoice->net_total), 0, 12));
@endphp

<div class="top-bar"></div>

{{-- Institutional Letterhead --}}
<table style="margin-bottom: 12px; border-bottom: 1.5px solid #E2E8F0; padding-bottom: 10px;">
    <tr>
        <td style="width: 62%; vertical-align: top; padding-bottom: 10px;">
            <table>
                <tr>
                    <td style="width: 60px; vertical-align: top;">
                        @if(!empty($companyProfile['logo_data_uri']))
                            <div class="logo-box"><img src="{{ $companyProfile['logo_data_uri'] }}" alt="Logo"></div>
                        @else
                            <div class="monogram">{{ strtoupper(substr((string) ($companyProfile['name'] ?? 'P'), 0, 1)) }}</div>
                        @endif
                    </td>
                    <td style="vertical-align: top; padding-left: 8px;">
                        <div style="font-size: 14px; font-weight: 700; color: #0F172A; line-height: 1.2;">{{ $companyProfile['name'] }}</div>
                        @if(!empty($companyProfile['tagline']))
                            <div style="font-size: 9px; font-weight: 700; color: #0D9488; margin-top: 2px;">{{ $companyProfile['tagline'] }}</div>
                        @endif
                        <div style="font-size: 9px; color: #334155; margin-top: 3px;"><strong>Centre:</strong> {{ $invoice->centre?->name }} ({{ $invoice->centre?->code }})</div>
                        <div style="font-size: 8.5px; color: #64748B; margin-top: 2px;">
                            {{ $companyProfile['address'] }}<br>
                            Tel: {{ $companyProfile['phone'] }}@if(!empty($companyProfile['phone_alt'])) / {{ $companyProfile['phone_alt'] }}@endif
                            @if(!empty($companyProfile['email'])) &middot; {{ $companyProfile['email'] }}@endif
                            @if(!empty($companyProfile['website'])) &middot; {{ $companyProfile['website'] }}@endif
                        </div>
                        @if(!empty($companyProfile['reg_no']) || !empty($companyProfile['tin']))
                            <div class="mono" style="font-size: 8.5px; color: #475569; margin-top: 2px;">
                                @if(!empty($companyProfile['reg_no'])) Reg No: {{ $companyProfile['reg_no'] }} @endif
                                @if(!empty($companyProfile['tin'])) &nbsp;|&nbsp; TIN: {{ $companyProfile['tin'] }} @endif
                            </div>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 38%; vertical-align: top; text-align: right; padding-bottom: 10px;">
            <div style="font-size: 9px; font-weight: 700; letter-spacing: 1.2px; color: #64748B; text-transform: uppercase;">Official Institutional Invoice</div>
            <div class="mono" style="font-size: 16px; font-weight: 700; color: #0F172A; margin: 3px 0 6px 0;">{{ $invoice->invoice_no }}</div>
            <div><span class="stamp {{ $stamp[1] }}">{{ $stamp[0] }}</span></div>
            <div class="mono" style="font-size: 8.5px; color: #475569; margin-top: 7px;">
                Issued: <strong>{{ $invoice->created_at?->format('d M Y') }}</strong><br>
                Due Date: <strong>{{ $invoice->due_date?->format('d M Y') ?? 'On Receipt' }}</strong>
            </div>
        </td>
    </tr>
</table>

{{-- Client, Scheme & Admission Details --}}
<table class="meta-table">
    <tr>
        <td>
            <div class="meta-label">Billed To (Client)</div>
            <div class="bold" style="font-size: 11px;">{{ $invoice->client?->full_name }}</div>
            <div class="mono muted" style="font-size: 9px;">ID: {{ $invoice->client?->client_code }}</div>
            @if($invoice->client?->phone)
                <div class="muted" style="font-size: 9px;">Tel: {{ $invoice->client->phone }}</div>
            @endif
            @if($invoice->client?->primaryGuardian)
                <div style="font-size: 8.5px; margin-top: 3px;">
                    Guardian: <strong>{{ $invoice->client->primaryGuardian->full_name }}</strong>
                    @if($invoice->client->primaryGuardian->phone) ({{ $invoice->client->primaryGuardian->phone }})@endif
                </div>
            @endif
        </td>
        <td>
            <div class="meta-label">Billing Scheme &amp; Payer</div>
            <div class="bold">{{ $schemeLabel }}</div>
            <div style="font-size: 9px; margin-top: 2px;">Payer Type: <strong class="upper">{{ $invoice->payer_type ?: 'family' }}</strong></div>
            @if($invoice->billing_period)
                <div class="mono" style="font-size: 9px; margin-top: 2px;">Period: <strong>{{ $invoice->billing_period }}</strong></div>
            @endif
            @if($agreement && (float) $agreement->monthly_agreed_fee > 0)
                <div class="mono muted" style="font-size: 8.5px; margin-top: 2px;">Monthly Fee: {{ $currency }} {{ number_format((float) $agreement->monthly_agreed_fee, 0) }}</div>
            @endif
        </td>
        <td>
            <div class="meta-label">Admission &amp; Facility</div>
            <div class="bold">{{ $invoice->centre?->name }}</div>
            @if($invoice->client?->activeAdmission?->bed)
                <div style="font-size: 9px; margin-top: 2px;">Accommodation: <strong>{{ $invoice->client->activeAdmission->bed->displayLabel() }}</strong></div>
            @endif
            @if($agreement?->intake)
                <div class="mono muted" style="font-size: 8.5px; margin-top: 2px;">Intake Ref: {{ $agreement->intake->intake_ref }}</div>
            @endif
            <div class="muted" style="font-size: 8.5px; margin-top: 2px;">Prepared By: {{ $invoice->issuer?->name ?? 'Finance Desk' }}</div>
        </td>
    </tr>
</table>

{{-- Itemized Services --}}
<table class="items-table">
    <thead>
        <tr>
            <th style="width: 5%;">#</th>
            <th style="width: 51%;">Service / Item Description</th>
            <th style="width: 10%;" class="center">Qty</th>
            <th style="width: 17%;" class="right">Unit Price ({{ $currency }})</th>
            <th style="width: 17%;" class="right">Total ({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        @forelse($invoice->items as $idx => $item)
            <tr>
                <td class="mono muted">{{ $idx + 1 }}</td>
                <td>
                    <div class="bold">{{ $item->description }}</div>
                    @if($item->source_type)
                        <div class="muted" style="font-size: 8px; text-transform: uppercase;">{{ str_replace('_', ' ', (string) $item->source_type) }}</div>
                    @endif
                </td>
                <td class="center mono">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                <td class="right mono">{{ number_format((float) $item->unit_price, 0) }}</td>
                <td class="right mono bold">{{ number_format((float) $item->line_total, 0) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="center muted" style="padding: 14px;">No itemized charges posted on this invoice yet.</td></tr>
        @endforelse
    </tbody>
</table>

{{-- Financial Summary --}}
<table class="totals-box">
    <tr>
        <td class="muted">Subtotal</td>
        <td class="right mono bold">{{ $currency }} {{ number_format((float) $invoice->subtotal, 0) }}</td>
    </tr>
    @if((float) $invoice->discount_total > 0 || $approvedAdjustments->isNotEmpty())
        <tr>
            <td style="color: #0D9488;">Approved Discounts / Waivers</td>
            <td class="right mono bold" style="color: #0D9488;">- {{ $currency }} {{ number_format((float) $invoice->discount_total, 0) }}</td>
        </tr>
    @endif
    <tr>
        <td class="bold">Net Invoice Total</td>
        <td class="right mono bold">{{ $currency }} {{ number_format((float) $invoice->net_total, 0) }}</td>
    </tr>
    <tr>
        <td style="color: #047857;">Total Paid to Date</td>
        <td class="right mono bold" style="color: #047857;">- {{ $currency }} {{ number_format((float) $invoice->amount_paid, 0) }}</td>
    </tr>
    <tr class="{{ $balance <= 0 ? 'balance-paid' : 'balance-row' }}">
        <td>{{ $balance <= 0 ? 'STATUS: PAID IN FULL' : 'BALANCE DUE' }}</td>
        <td class="right mono">{{ $currency }} {{ number_format($balance, 0) }}</td>
    </tr>
</table>

{{-- Payment History --}}
@if($invoice->payments->isNotEmpty())
    <div class="section-title">Verified Payment History ({{ $invoice->payments->count() }})</div>
    <table class="pay-table">
        <thead>
            <tr>
                <th>Receipt #</th>
                <th>Date &amp; Time</th>
                <th>Method / Reference</th>
                <th>Payer</th>
                <th>Confirmed By</th>
                <th class="right">Amount ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->payments as $pmt)
                <tr>
                    <td class="mono bold">{{ $pmt->receipt_no }}</td>
                    <td class="mono muted">{{ $pmt->paid_at?->format('d M Y H:i') }}</td>
                    <td class="upper">{{ $pmt->payment_method }}@if($pmt->reference_no) &middot; <span class="mono">{{ $pmt->reference_no }}</span>@endif</td>
                    <td>{{ $pmt->payer_name }}</td>
                    <td>{{ $pmt->receiver?->name ?? 'Cashier' }}</td>
                    <td class="right mono bold" style="color: #047857;">{{ number_format((float) $pmt->amount, 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

{{-- Official Payment Channels & Bank Details from Company Profile --}}
<div class="bank-box">
    <div style="font-size: 8.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #0F766E; margin-bottom: 4px;">
        Official Payment Channels &amp; Instructions
    </div>
    @if(!empty($companyProfile['bank_name']) || !empty($companyProfile['bank_account_no']) || !empty($companyProfile['mobile_money']))
        <table style="font-size: 9px; margin-bottom: 4px;">
            <tr>
                @if(!empty($companyProfile['bank_name']) || !empty($companyProfile['bank_account_no']))
                    <td style="width: 55%; vertical-align: top;">
                        <strong>Bank Transfer:</strong> {{ $companyProfile['bank_name'] }}
                        @if(!empty($companyProfile['bank_branch'])) ({{ $companyProfile['bank_branch'] }})@endif<br>
                        @if(!empty($companyProfile['bank_account_name'])) Account Name: <strong>{{ $companyProfile['bank_account_name'] }}</strong><br>@endif
                        @if(!empty($companyProfile['bank_account_no'])) Account No: <span class="mono bold">{{ $companyProfile['bank_account_no'] }}</span>@endif
                    </td>
                @endif
                @if(!empty($companyProfile['mobile_money']))
                    <td style="vertical-align: top;">
                        <strong>Mobile Money:</strong><br>
                        <span class="mono">{{ $companyProfile['mobile_money'] }}</span>
                    </td>
                @endif
            </tr>
        </table>
    @endif
    <div style="font-size: 8.5px; color: #334155;">{{ $companyProfile['payment_instructions'] }}</div>
</div>

{{-- Signatures --}}
<table class="sig-table">
    <tr>
        <td style="width: 45%; padding-right: 20px;">
            <div class="sig-line">Client / Guardian Signature &amp; Date</div>
        </td>
        <td style="width: 10%;"></td>
        <td style="width: 45%; padding-left: 20px;">
            <div class="sig-line">Authorized Finance / Cashier Signature &amp; Official Stamp</div>
        </td>
    </tr>
</table>

<div class="footer">
    <div>{{ $companyProfile['footer_note'] }}</div>
    <div class="mono" style="margin-top: 3px; font-size: 8px;">
        System Verified Document &middot; {{ $invoice->invoice_no }}-{{ $verifyHash }} &middot; Generated {{ now()->format('d M Y H:i') }}
    </div>
</div>
</body>
</html>
