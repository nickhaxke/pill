<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Official Receipt {{ $payment->receipt_no }}</title>
<style>
    @page { size: A4 portrait; margin: 13mm 14mm; }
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
    .right { text-align: right; }
    .bold { font-weight: 700; }
    .logo-box { width: 54px; height: 54px; border: 1px solid #E2E8F0; border-radius: 8px; text-align: center; padding: 3px; }
    .logo-box img { max-width: 48px; max-height: 48px; }
    .monogram { width: 46px; height: 46px; border-radius: 8px; background: #0F172A; color: #FFFFFF; font-size: 20px; font-weight: 700; text-align: center; line-height: 46px; }
    .stamp-paid { display: inline-block; padding: 4px 10px; border-radius: 4px; background: #ECFDF5; color: #047857; border: 1.5px solid #6EE7B7; font-size: 9.5px; font-weight: 700; letter-spacing: 0.8px; }
    .stamp-dup { display: inline-block; padding: 4px 10px; border-radius: 4px; background: #FFFBEB; color: #B45309; border: 1.5px solid #FCD34D; font-size: 9.5px; font-weight: 700; letter-spacing: 0.8px; margin-top: 4px; }
    .hero { margin: 14px 0; padding: 14px 16px; background: #ECFDF5; border: 1.5px solid #6EE7B7; border-radius: 6px; }
    .info-box td { width: 50%; padding: 8px 10px; border: 1px solid #E2E8F0; background: #F8FAFC; vertical-align: top; }
    .items-table { margin-top: 12px; border: 1px solid #CBD5E1; }
    .items-table th { background: #0F172A; color: #FFFFFF; font-size: 8.5px; text-transform: uppercase; padding: 7px 8px; text-align: left; }
    .items-table td { padding: 7px 8px; border-bottom: 1px solid #E2E8F0; }
    .sig-line { border-top: 1px solid #94A3B8; padding-top: 4px; margin-top: 28px; font-size: 9px; color: #334155; font-weight: 700; }
    .footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 8.5px; color: #64748B; text-align: center; }
</style>
</head>
<body>
@php
    $verifyCode = strtoupper(substr(hash('sha256', $payment->id.'|'.$payment->receipt_no.'|'.$payment->amount.'|'.$payment->paid_at?->timestamp), 0, 12));
    $isDuplicate = $payment->reprint_count > 0;
    $remaining = $payment->invoice ? $payment->invoice->balanceDue() : 0.0;
@endphp

<div class="top-bar"></div>

<table style="margin-bottom: 12px; border-bottom: 1.5px solid #E2E8F0;">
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
                        <div style="font-size: 14px; font-weight: 700;">{{ $companyProfile['name'] }}</div>
                        @if(!empty($companyProfile['tagline']))
                            <div style="font-size: 9px; font-weight: 700; color: #0D9488; margin-top: 2px;">{{ $companyProfile['tagline'] }}</div>
                        @endif
                        <div style="font-size: 9px; color: #334155; margin-top: 2px;"><strong>Centre:</strong> {{ $payment->centre?->name }}</div>
                        <div style="font-size: 8.5px; color: #64748B; margin-top: 2px;">
                            {{ $companyProfile['address'] }} &middot; Tel: {{ $companyProfile['phone'] }}
                            @if(!empty($companyProfile['email'])) &middot; {{ $companyProfile['email'] }}@endif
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
            <div style="font-size: 9px; font-weight: 700; letter-spacing: 1.2px; color: #64748B; text-transform: uppercase;">Official Payment Receipt</div>
            <div class="mono" style="font-size: 16px; font-weight: 700; margin: 3px 0 6px 0;">{{ $payment->receipt_no }}</div>
            <div><span class="stamp-paid">PAYMENT CONFIRMED</span></div>
            @if($isDuplicate)
                <div><span class="stamp-dup">DUPLICATE COPY (#{{ $payment->reprint_count }})</span></div>
            @endif
        </td>
    </tr>
</table>

<div class="hero">
    <table>
        <tr>
            <td>
                <div style="font-size: 8.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #047857;">Amount Received</div>
                <div class="mono" style="font-size: 20px; font-weight: 700; color: #0F172A; margin-top: 2px;">{{ $currency }} {{ number_format((float) $payment->amount, 0) }}</div>
            </td>
            <td class="right">
                <div style="font-size: 8.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #475569;">Remaining Invoice Balance</div>
                <div class="mono" style="font-size: 14px; font-weight: 700; color: {{ $remaining <= 0 ? '#047857' : '#B45309' }}; margin-top: 3px;">
                    {{ $remaining <= 0 ? 'PAID IN FULL' : $currency . ' ' . number_format($remaining, 0) }}
                </div>
            </td>
        </tr>
    </table>
</div>

<table class="info-box">
    <tr>
        <td>
            <div style="font-size: 8px; font-weight: 700; text-transform: uppercase; color: #64748B; margin-bottom: 4px;">Client &amp; Payer</div>
            <div>Client: <strong>{{ $payment->client?->full_name }}</strong> <span class="mono muted">({{ $payment->client?->client_code }})</span></div>
            <div style="margin-top: 2px;">Received From (Payer): <strong>{{ $payment->payer_name }}</strong></div>
            <div style="margin-top: 2px;">Invoice Reference: <span class="mono bold">{{ $payment->invoice?->invoice_no ?? '—' }}</span></div>
        </td>
        <td>
            <div style="font-size: 8px; font-weight: 700; text-transform: uppercase; color: #64748B; margin-bottom: 4px;">Confirmation &amp; Accountability</div>
            <div>Confirmed &amp; Received By: <strong>{{ $payment->receiver?->name ?? 'Cashier' }}</strong></div>
            <div style="margin-top: 2px;">Date &amp; Time: <span class="mono bold">{{ $payment->paid_at?->format('d M Y, H:i') }}</span></div>
            <div style="margin-top: 2px;">
                Method: <strong style="text-transform: uppercase;">{{ $payment->payment_method }}</strong>
                @if($payment->reference_no) &middot; <span class="mono">{{ $payment->reference_no }}</span>@endif
                &middot; Shift: <span class="mono">{{ $payment->shift?->shift_no ?? '—' }}</span>
            </div>
        </td>
    </tr>
</table>

@if($payment->invoice && $payment->invoice->items->isNotEmpty())
    <table class="items-table">
        <thead>
            <tr>
                <th>Service / Item Description</th>
                <th style="width: 14%;" class="right">Qty</th>
                <th style="width: 24%;" class="right">Line Total ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($payment->invoice->items as $item)
                <tr>
                    <td class="bold">{{ $item->description }}</td>
                    <td class="right mono">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                    <td class="right mono">{{ number_format((float) $item->line_total, 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<table style="margin-top: 24px;">
    <tr>
        <td style="width: 45%; padding-right: 20px;"><div class="sig-line">Payer Signature</div></td>
        <td style="width: 10%;"></td>
        <td style="width: 45%; padding-left: 20px;"><div class="sig-line">Cashier Signature &amp; Official Stamp ({{ $payment->receiver?->name }})</div></td>
    </tr>
</table>

<div class="footer">
    <div>{{ $companyProfile['footer_note'] }}</div>
    <div class="mono" style="margin-top: 3px; font-size: 8px;">Verification Code: {{ $payment->receipt_no }}-{{ $verifyCode }} &middot; Official SHMS Receipt</div>
</div>
</body>
</html>
