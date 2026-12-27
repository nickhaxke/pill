<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt {{ $payment->receipt_no }}</title>
<style>
    @php $is58 = ($format ?? 'thermal80') === 'thermal58'; @endphp
    @page { margin: 3mm 2.5mm 4mm 2.5mm; }
    * { box-sizing: border-box; }
    body {
        font-family: DejaVu Sans Mono, monospace;
        font-size: {{ $is58 ? '7.5px' : '8.5px' }};
        color: #000000;
        line-height: 1.35;
        margin: 0;
        padding: 0;
    }
    table { width: 100%; border-collapse: collapse; }
    .center { text-align: center; }
    .right { text-align: right; }
    .bold { font-weight: 700; }
    .dash { border-bottom: 1px dashed #000000; margin: 5px 0; }
    .solid { border-top: 1.5px solid #000000; border-bottom: 1.5px solid #000000; padding: 5px 0; margin: 6px 0; }
    .dup { border-top: 1.5px dashed #000000; border-bottom: 1.5px dashed #000000; padding: 3px 0; margin-bottom: 5px; font-weight: 700; text-align: center; }
    .logo { max-width: {{ $is58 ? '32px' : '42px' }}; max-height: {{ $is58 ? '32px' : '42px' }}; margin-bottom: 3px; }
</style>
</head>
<body>
@php
    $verifyCode = strtoupper(substr(hash('sha256', $payment->id.'|'.$payment->receipt_no.'|'.$payment->amount.'|'.$payment->paid_at?->timestamp), 0, 10));
    $isDuplicate = $payment->reprint_count > 0;
@endphp

@if($isDuplicate)
    <div class="dup">*** DUPLICATE COPY (#{{ $payment->reprint_count }}) ***</div>
@endif

<div class="center">
    @if(!empty($companyProfile['logo_data_uri']))
        <div><img src="{{ $companyProfile['logo_data_uri'] }}" alt="Logo" class="logo"></div>
    @endif
    <div class="bold" style="font-size: {{ $is58 ? '9px' : '10px' }}; text-transform: uppercase;">{{ $companyProfile['name'] }}</div>
    <div class="bold">{{ $payment->centre?->name }}</div>
    <div>{{ $companyProfile['address'] }}</div>
    <div>Tel: {{ $companyProfile['phone'] }}</div>
    @if(!empty($companyProfile['tin']))
        <div>TIN: {{ $companyProfile['tin'] }}</div>
    @endif
    <div class="bold" style="margin-top: 4px; letter-spacing: 1px;">OFFICIAL RECEIPT</div>
</div>

<div class="dash"></div>

<table>
    <tr><td>Receipt #:</td><td class="right bold">{{ $payment->receipt_no }}</td></tr>
    <tr><td>Date:</td><td class="right">{{ $payment->paid_at?->format('d/m/Y H:i') }}</td></tr>
    <tr><td>Client:</td><td class="right bold">{{ $payment->client?->full_name }}</td></tr>
    <tr><td>Client ID:</td><td class="right">{{ $payment->client?->client_code }}</td></tr>
    <tr><td>Payer:</td><td class="right">{{ $payment->payer_name }}</td></tr>
    @if($payment->invoice)
        <tr><td>Invoice #:</td><td class="right bold">{{ $payment->invoice->invoice_no }}</td></tr>
    @endif
</table>

@if($payment->invoice && $payment->invoice->items->isNotEmpty())
    <div class="dash"></div>
    <table>
        <tr><td class="bold">SERVICE</td><td class="right bold">AMOUNT</td></tr>
        @foreach($payment->invoice->items as $item)
            <tr>
                <td>{{ $item->description }}@if((float)$item->quantity != 1) x{{ rtrim(rtrim(number_format((float)$item->quantity,2),'0'),'.') }}@endif</td>
                <td class="right">{{ number_format((float) $item->line_total, 0) }}</td>
            </tr>
        @endforeach
    </table>
@endif

<div class="solid">
    <table>
        <tr>
            <td class="bold" style="font-size: {{ $is58 ? '9px' : '10px' }};">AMOUNT PAID</td>
            <td class="right bold" style="font-size: {{ $is58 ? '9.5px' : '11px' }};">{{ $currency }} {{ number_format((float) $payment->amount, 0) }}</td>
        </tr>
        <tr>
            <td>Method:</td>
            <td class="right" style="text-transform: uppercase;">{{ $payment->payment_method }}</td>
        </tr>
        @if($payment->reference_no)
            <tr><td>Ref #:</td><td class="right">{{ $payment->reference_no }}</td></tr>
        @endif
    </table>
</div>

@if($payment->invoice)
    <table>
        <tr><td>Invoice Total:</td><td class="right">{{ $currency }} {{ number_format((float) $payment->invoice->net_total, 0) }}</td></tr>
        <tr><td>Total Paid:</td><td class="right">{{ $currency }} {{ number_format((float) $payment->invoice->amount_paid, 0) }}</td></tr>
        <tr>
            <td class="bold">BALANCE DUE:</td>
            <td class="right bold">{{ $payment->invoice->balanceDue() <= 0 ? 'PAID IN FULL' : $currency . ' ' . number_format($payment->invoice->balanceDue(), 0) }}</td>
        </tr>
    </table>
    <div class="dash"></div>
@endif

<table>
    <tr><td>Confirmed By:</td><td class="right bold">{{ $payment->receiver?->name ?? 'Cashier' }}</td></tr>
    <tr><td>Shift #:</td><td class="right">{{ $payment->shift?->shift_no ?? '—' }}</td></tr>
</table>

<div class="dash"></div>

<div class="center" style="font-size: {{ $is58 ? '6.5px' : '7.5px' }};">
    <div>Verify: {{ $payment->receipt_no }}-{{ $verifyCode }}</div>
    <div style="margin-top: 3px;">{{ $companyProfile['footer_note'] }}</div>
</div>
</body>
</html>
