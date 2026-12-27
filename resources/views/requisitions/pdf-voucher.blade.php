<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Payment Voucher {{ $requisition->req_no }}</title>
<style>
    @page { size: A4 portrait; margin: 13mm 14mm; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 10px; color: #0F172A; line-height: 1.45; margin: 0; padding: 0; }
    .top-bar { height: 5px; background: #0F172A; border-bottom: 3px solid #0D9488; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; }
    .mono { font-family: DejaVu Sans Mono, monospace; }
    .muted { color: #64748B; }
    .right { text-align: right; }
    .bold { font-weight: 700; }
    .upper { text-transform: uppercase; letter-spacing: 0.5px; }
    .logo-box { width: 52px; height: 52px; border: 1px solid #E2E8F0; border-radius: 8px; text-align: center; padding: 3px; }
    .logo-box img { max-width: 46px; max-height: 46px; }
    .monogram { width: 44px; height: 44px; border-radius: 8px; background: #0F172A; color: #FFFFFF; font-size: 18px; font-weight: 700; text-align: center; line-height: 44px; }
    .badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 9px; font-weight: 700; letter-spacing: 0.7px; border: 1.5px solid #CBD5E1; background: #F1F5F9; color: #0F172A; }
    .badge-ok { background: #ECFDF5; color: #047857; border-color: #6EE7B7; }
    .badge-warn { background: #FFFBEB; color: #B45309; border-color: #FCD34D; }
    .meta-table td { width: 50%; padding: 8px 10px; background: #F8FAFC; border: 1px solid #E2E8F0; vertical-align: top; }
    .items-table { margin-top: 12px; border: 1px solid #CBD5E1; }
    .items-table th { background: #0F172A; color: #FFFFFF; font-size: 8.5px; text-transform: uppercase; padding: 7px 8px; text-align: left; }
    .items-table td { padding: 7px 8px; border-bottom: 1px solid #E2E8F0; }
    .section-title { font-size: 8.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: #475569; margin: 14px 0 5px 0; }
    .chain-table td { width: 25%; padding: 8px; border: 1px solid #CBD5E1; background: #FFFFFF; vertical-align: top; font-size: 9px; }
    .ret-box { margin-top: 12px; padding: 10px 12px; background: #F0FDFA; border: 1px solid #99F6E4; border-left: 4px solid #0D9488; }
    .sig-line { border-top: 1px solid #94A3B8; padding-top: 4px; margin-top: 28px; font-size: 8.5px; font-weight: 700; color: #334155; }
    .footer { margin-top: 16px; padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 8px; color: #64748B; text-align: center; }
</style>
</head>
<body>
@php
    $disb = $requisition->disbursement;
    $ret = $disb?->retirement;
    $statusBadgeClass = match($requisition->status) {
        'closed' => 'badge-ok',
        'disbursed', 'retired_pending_verify' => 'badge-warn',
        default => '',
    };
    $verifyHash = strtoupper(substr(hash('sha256', $requisition->id.'|'.$requisition->req_no.'|'.$requisition->estimated_total), 0, 12));
@endphp

<div class="top-bar"></div>

<table style="margin-bottom: 12px; border-bottom: 1.5px solid #E2E8F0;">
    <tr>
        <td style="width: 62%; padding-bottom: 10px; vertical-align: top;">
            <table>
                <tr>
                    <td style="width: 58px; vertical-align: top;">
                        @if(!empty($companyProfile['logo_data_uri']))
                            <div class="logo-box"><img src="{{ $companyProfile['logo_data_uri'] }}" alt="Logo"></div>
                        @else
                            <div class="monogram">{{ strtoupper(substr((string) ($companyProfile['name'] ?? 'P'), 0, 1)) }}</div>
                        @endif
                    </td>
                    <td style="vertical-align: top; padding-left: 8px;">
                        <div style="font-size: 13px; font-weight: 700;">{{ $companyProfile['name'] }}</div>
                        <div style="font-size: 9px; color: #0D9488; font-weight: 700;">Institutional House Operations Fund &amp; Payment Voucher</div>
                        <div style="font-size: 8.5px; color: #64748B; margin-top: 2px;">
                            {{ $companyProfile['address'] }} &middot; Tel: {{ $companyProfile['phone'] }}
                        </div>
                        @if(!empty($companyProfile['tin']) || !empty($companyProfile['reg_no']))
                            <div class="mono" style="font-size: 8px; color: #475569; margin-top: 2px;">
                                @if(!empty($companyProfile['reg_no'])) Reg: {{ $companyProfile['reg_no'] }} @endif
                                @if(!empty($companyProfile['tin'])) &nbsp;|&nbsp; TIN: {{ $companyProfile['tin'] }} @endif
                            </div>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 38%; text-align: right; vertical-align: top; padding-bottom: 10px;">
            <div style="font-size: 8.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #64748B;">Payment Voucher / Marejesho</div>
            <div class="mono" style="font-size: 16px; font-weight: 700; margin: 3px 0 6px 0;">{{ $requisition->req_no }}</div>
            <div><span class="badge {{ $statusBadgeClass }} upper">{{ str_replace('_', ' ', (string) $requisition->status) }}</span></div>
        </td>
    </tr>
</table>

<table class="meta-table">
    <tr>
        <td>
            <div class="muted upper bold" style="font-size: 8px; margin-bottom: 3px;">Requisition Details</div>
            <div class="bold" style="font-size: 11px;">{{ $requisition->title }}</div>
            <div style="margin-top: 2px;">Category: <strong class="upper">{{ str_replace('_', ' ', (string) $requisition->category) }}</strong></div>
            <div>Centre: <strong>{{ $requisition->centre?->name }}</strong> ({{ $requisition->centre?->code }})</div>
            @if($requisition->maintenanceTicket)
                <div class="mono" style="margin-top: 2px;">Linked Ticket: <strong>{{ $requisition->maintenanceTicket->ticket_no }}</strong></div>
            @endif
        </td>
        <td>
            <div class="muted upper bold" style="font-size: 8px; margin-bottom: 3px;">Justification &amp; Dates</div>
            <div>{{ $requisition->justification }}</div>
            <div class="mono muted" style="font-size: 8.5px; margin-top: 4px;">
                Requested: {{ $requisition->created_at?->format('d M Y H:i') }}
                @if($disb?->disbursed_at)
                    <br>Disbursed: {{ $disb->disbursed_at->format('d M Y H:i') }} (Channel: {{ strtoupper((string) $disb->channel) }} / {{ $disb->transaction_ref }})
                @endif
            </div>
        </td>
    </tr>
</table>

<table class="items-table">
    <thead>
        <tr>
            <th style="width: 6%;">#</th>
            <th style="width: 50%;">Expense Item</th>
            <th style="width: 12%;" class="right">Qty</th>
            <th style="width: 16%;" class="right">Unit ({{ $currency }})</th>
            <th style="width: 16%;" class="right">Total ({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        @foreach($requisition->items as $idx => $li)
            <tr>
                <td class="mono muted">{{ $idx + 1 }}</td>
                <td class="bold">{{ $li->item_name }}</td>
                <td class="right mono">{{ rtrim(rtrim(number_format((float) $li->quantity, 2), '0'), '.') }}</td>
                <td class="right mono">{{ number_format((float) $li->unit_price, 0) }}</td>
                <td class="right mono bold">{{ number_format((float) $li->line_total, 0) }}</td>
            </tr>
        @endforeach
        <tr style="background: #F8FAFC;">
            <td colspan="4" class="right bold upper">Estimated Total</td>
            <td class="right mono bold">{{ $currency }} {{ number_format((float) $requisition->estimated_total, 0) }}</td>
        </tr>
        @if($requisition->approved_total !== null)
            <tr style="background: #0F172A; color: #FFFFFF;">
                <td colspan="4" class="right bold upper">Approved &amp; Disbursed Amount</td>
                <td class="right mono bold">{{ $currency }} {{ number_format((float) $requisition->approved_total, 0) }}</td>
            </tr>
        @endif
    </tbody>
</table>

@if($disb)
    <div class="ret-box">
        <div class="bold upper" style="font-size: 8.5px; color: #0F766E; margin-bottom: 4px;">Marejesho (Advance Retirement) Summary</div>
        <table>
            <tr>
                <td style="width: 33%;">Disbursed to Custodian: <strong>{{ $disb->custodian?->name }}</strong><br><span class="mono">{{ $currency }} {{ number_format((float) $disb->disbursed_amount, 0) }}</span></td>
                <td style="width: 33%;">Actual Spent: <strong class="mono">{{ $ret ? $currency . ' ' . number_format((float) $ret->actual_spent, 0) : 'Pending Retirement' }}</strong><br><span class="muted">Due: {{ $disb->retirement_due_at?->format('d M Y H:i') }}</span></td>
                <td style="width: 34%;">Change Returned: <strong class="mono" style="color: #047857;">{{ $ret ? $currency . ' ' . number_format((float) $ret->change_returned, 0) : '—' }}</strong><br>@if($ret?->notes)<span class="muted">{{ $ret->notes }}</span>@endif</td>
            </tr>
        </table>
    </div>
@endif

<div class="section-title">Segregation of Duties — Approval &amp; Audit Chain</div>
<table class="chain-table">
    <tr>
        <td>
            <div class="muted upper bold" style="font-size: 7.5px;">1. Requested By</div>
            <div class="bold" style="margin-top: 3px;">{{ $requisition->requester?->name ?? '—' }}</div>
            <div class="mono muted" style="font-size: 8px;">{{ $requisition->created_at?->format('d M Y H:i') }}</div>
        </td>
        <td>
            <div class="muted upper bold" style="font-size: 7.5px;">2. Endorsed By</div>
            <div class="bold" style="margin-top: 3px;">{{ $requisition->endorser?->name ?? 'Pending' }}</div>
            <div class="mono muted" style="font-size: 8px;">{{ $requisition->endorsed_at?->format('d M Y H:i') ?? '—' }}</div>
        </td>
        <td>
            <div class="muted upper bold" style="font-size: 7.5px;">3. Approved &amp; Disbursed</div>
            <div class="bold" style="margin-top: 3px;">{{ $requisition->approver?->name ?? 'Pending' }}</div>
            <div class="mono muted" style="font-size: 8px;">{{ $requisition->approved_at?->format('d M Y H:i') ?? '—' }}</div>
        </td>
        <td>
            <div class="muted upper bold" style="font-size: 7.5px;">4. Marejesho Verified</div>
            <div class="bold" style="margin-top: 3px;">{{ $ret?->verifier?->name ?? 'Pending' }}</div>
            <div class="mono muted" style="font-size: 8px;">{{ $ret?->verified_at?->format('d M Y H:i') ?? '—' }}</div>
        </td>
    </tr>
</table>

<table style="margin-top: 18px;">
    <tr>
        <td style="width: 32%; padding-right: 12px;"><div class="sig-line">Custodian / Requester Signature</div></td>
        <td style="width: 34%; padding: 0 6px;"><div class="sig-line">Finance / Approver Signature</div></td>
        <td style="width: 34%; padding-left: 12px;"><div class="sig-line">Verification &amp; Official Stamp</div></td>
    </tr>
</table>

<div class="footer">
    System Verified Institutional Voucher &middot; {{ $requisition->req_no }}-{{ $verifyHash }} &middot; Generated {{ now()->format('d M Y H:i') }}
</div>
</body>
</html>
