<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Gate Pass — {{ $visitPass->client?->full_name }}</title>
<style>
    @page { size: 80mm auto; margin: 3mm; }
    * { box-sizing: border-box; }
    body {
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 11px;
        color: #000;
        background: #fff;
        margin: 0;
        padding: 4px;
        width: 74mm;
    }
    .center { text-align: center; }
    .bold { font-weight: 700; }
    .dash { border-bottom: 1px dashed #000; margin: 6px 0; }
    .row { display: flex; justify-content: space-between; gap: 6px; margin-bottom: 3px; }
    .badge { display: inline-block; border: 1.5px solid #000; padding: 2px 6px; font-weight: 700; text-transform: uppercase; font-size: 10px; margin-top: 4px; }
    .sig { margin-top: 18px; border-top: 1px solid #000; padding-top: 3px; font-size: 9.5px; }
</style>
</head>
<body>
    <div class="center">
        @if(!empty($companyProfile['logo_url']))
            <img src="{{ $companyProfile['logo_url'] }}" alt="Logo" style="height: 36px; margin-bottom: 4px;">
        @endif
        <div class="bold" style="font-size: 12px; text-transform: uppercase;">{{ $companyProfile['name'] }}</div>
        <div class="bold">{{ $visitPass->centre?->name }}</div>
        <div style="font-size: 9.5px;">Tel: {{ $companyProfile['phone'] }}</div>
        <div class="badge">{{ $visitPass->entry_type === 'home_pass' ? 'OFFICIAL HOME PASS' : 'VISITOR GATE PASS' }}@if($visitPass->is_overnight) (OVERNIGHT)@endif</div>
    </div>

    <div class="dash"></div>

    <div class="row"><span>Resident:</span><span class="bold">{{ $visitPass->client?->full_name }}</span></div>
    <div class="row"><span>Client ID:</span><span>{{ $visitPass->client?->client_code }}</span></div>
    @if($visitPass->admission?->bed)
        <div class="row"><span>Room / Bed:</span><span>{{ $visitPass->admission->bed->displayLabel() }}</span></div>
    @endif
    <div class="row"><span>{{ $visitPass->entry_type === 'home_pass' ? 'Escort:' : 'Visitor:' }}</span><span class="bold">{{ $visitPass->visitor_or_escort_name }}</span></div>
    <div class="row"><span>Relation:</span><span>{{ $visitPass->relationship }}</span></div>
    @if($visitPass->phone)
        <div class="row"><span>Phone:</span><span>{{ $visitPass->phone }}</span></div>
    @endif
    <div class="row"><span>Time Out/In:</span><span>{{ $visitPass->started_at?->format('d/m/Y H:i') }}</span></div>
    @if($visitPass->expected_return_at)
        <div class="row"><span>Due Return:</span><span class="bold">{{ $visitPass->expected_return_at->format('d/m/Y H:i') }}</span></div>
    @endif

    <div class="dash"></div>

    <div class="row"><span>Contraband:</span><span class="bold">{{ $visitPass->contraband_cleared ? 'INSPECTED & CLEAR' : 'PENDING' }}</span></div>
    @if($visitPass->items_brought)
        <div style="font-size: 10px; margin-top: 2px;">Items/Dest: {{ $visitPass->items_brought }}</div>
    @endif
    <div class="row" style="margin-top: 3px;"><span>Authorized By:</span><span>{{ $visitPass->logger?->name }}</span></div>

    <div class="sig">Visitor / Guardian Signature</div>
    <div class="sig">Gate / House Supervisor Signature</div>

    <div class="center" style="font-size: 9px; margin-top: 8px;">Pass #VP-{{ $visitPass->id }} &middot; Printed {{ now()->format('d/m/Y H:i') }}</div>
</body>
</html>
