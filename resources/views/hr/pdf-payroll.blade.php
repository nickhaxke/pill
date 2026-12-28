<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Executive Payroll Summary — {{ $runCode }}</title>
    <style>
        @page { margin: 16mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0F172A; font-size: 10px; line-height: 1.4; }
        .header-tbl { width: 100%; border-bottom: 2px solid #0F172A; padding-bottom: 10px; margin-bottom: 12px; }
        .logo { max-height: 48px; max-width: 110px; }
        .org-name { font-size: 14px; font-weight: bold; color: #0F172A; margin: 0; }
        .org-sub { font-size: 9px; color: #475569; margin: 2px 0 0 0; }
        .doc-title { font-size: 13px; font-weight: bold; color: #0D9488; text-align: right; text-transform: uppercase; }
        .doc-meta { font-size: 8.5px; color: #475569; text-align: right; margin-top: 3px; }
        .kpi-tbl { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 14px -6px; }
        .kpi-card { border: 1px solid #CBD5E1; border-radius: 6px; padding: 7px 10px; background: #F8FAFC; width: 25%; }
        .kpi-lbl { font-size: 8px; text-transform: uppercase; color: #64748B; font-weight: bold; }
        .kpi-val { font-size: 12px; font-weight: bold; margin-top: 2px; color: #0F172A; }
        .kpi-teal { color: #0D9488; }
        .kpi-amber { color: #D97706; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th { background: #0F172A; color: #FFFFFF; font-size: 8.5px; text-transform: uppercase; text-align: left; padding: 6px; }
        table.data th.num, table.data td.num { text-align: right; }
        table.data td { border-bottom: 1px solid #E2E8F0; padding: 5px 6px; font-size: 9px; }
        table.data tr:nth-child(even) td { background: #F8FAFC; }
        table.data tfoot td { background: #F1F5F9; font-weight: bold; border-top: 2px solid #0F172A; padding: 6px; }
        .sig-tbl { width: 100%; margin-top: 24px; }
        .sig-cell { width: 33.3%; padding-right: 14px; vertical-align: bottom; font-size: 9px; color: #475569; }
        .sig-line { border-top: 1px solid #64748B; margin-top: 26px; padding-top: 3px; font-weight: bold; color: #0F172A; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 8px; color: #64748B; border-top: 1px solid #E2E8F0; padding-top: 4px; }
    </style>
</head>
<body>
    <table class="header-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 62%; vertical-align: top;">
                <table cellpadding="0" cellspacing="0">
                    <tr>
                        @if(!empty($profile['logo_data_uri']))
                            <td style="padding-right: 10px; vertical-align: top;">
                                <img src="{{ $profile['logo_data_uri'] }}" alt="Logo" class="logo">
                            </td>
                        @endif
                        <td style="vertical-align: top;">
                            <p class="org-name">{{ $profile['name'] }}</p>
                            @if(!empty($profile['tagline']))
                                <p class="org-sub">{{ $profile['tagline'] }}</p>
                            @endif
                            <p class="org-sub">{{ $profile['address'] }} &middot; {{ $profile['phone'] }}</p>
                            @if(!empty($profile['reg_no']) || !empty($profile['tin']))
                                <p class="org-sub">
                                    @if(!empty($profile['reg_no'])) Reg: {{ $profile['reg_no'] }} @endif
                                    @if(!empty($profile['tin'])) &middot; TIN: {{ $profile['tin'] }} @endif
                                </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 38%; vertical-align: top;">
                <div class="doc-title">Executive Payroll Summary</div>
                <div class="doc-meta"><strong>Run:</strong> {{ $runCode }} &middot; {{ $payrollMonth }}</div>
                <div class="doc-meta"><strong>Scope:</strong> {{ $centreLabel }}</div>
                <div class="doc-meta"><strong>Generated:</strong> {{ $generatedAt }} ({{ $generatedBy }})</div>
            </td>
        </tr>
    </table>

    <table class="kpi-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td class="kpi-card">
                <div class="kpi-lbl">Total Staff</div>
                <div class="kpi-val">{{ count($rows) }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-lbl">Gross Payroll</div>
                <div class="kpi-val">{{ $currency }} {{ number_format($gross, 0) }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-lbl">Deductions</div>
                <div class="kpi-val kpi-amber">{{ $currency }} {{ number_format($deductionsTotal, 0) }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-lbl">Net Disbursement</div>
                <div class="kpi-val kpi-teal">{{ $currency }} {{ number_format($netTotal, 0) }}</div>
            </td>
        </tr>
    </table>

    <table class="data" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th>#</th>
                <th>Staff Member</th>
                <th>Department / Position</th>
                <th class="num">Basic ({{ $currency }})</th>
                <th class="num">Allowances</th>
                <th class="num">Deductions</th>
                <th class="num">Net Pay ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $idx => $r)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $r['name'] }}</strong></td>
                    <td>{{ $r['department'] }} &middot; {{ $r['position'] }}</td>
                    <td class="num">{{ number_format($r['basic'], 0) }}</td>
                    <td class="num">{{ number_format($r['allowances'], 0) }}</td>
                    <td class="num">{{ number_format($r['deductions'], 0) }}</td>
                    <td class="num"><strong>{{ number_format($r['net'], 0) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">TOTAL ({{ count($rows) }} STAFF)</td>
                <td class="num">{{ number_format($gross, 0) }}</td>
                <td class="num">0</td>
                <td class="num">{{ number_format($deductionsTotal, 0) }}</td>
                <td class="num">{{ $currency }} {{ number_format($netTotal, 0) }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="sig-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td class="sig-cell"><div class="sig-line">Prepared By (HR)</div></td>
            <td class="sig-cell"><div class="sig-line">Verified By (Finance)</div></td>
            <td class="sig-cell"><div class="sig-line">Approved By (Director / GM)</div></td>
        </tr>
    </table>

    <div class="footer">
        {{ $profile['footer_note'] ?? $profile['name'] }} &middot; Confidential Institutional Payroll Document
    </div>
</body>
</html>
