<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Aftercare Follow-Up Register</title>
    <style>
        @page { margin: 16mm 14mm 16mm 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0F172A; font-size: 10px; line-height: 1.4; }
        .header-tbl { width: 100%; border-bottom: 2px solid #0F172A; padding-bottom: 10px; margin-bottom: 12px; }
        .logo { max-height: 48px; max-width: 110px; }
        .org-name { font-size: 14px; font-weight: bold; color: #0F172A; margin: 0; }
        .org-sub { font-size: 9px; color: #475569; margin: 2px 0 0 0; }
        .doc-title { font-size: 13px; font-weight: bold; color: #0D9488; text-align: right; text-transform: uppercase; letter-spacing: 0.4px; }
        .doc-meta { font-size: 8.5px; color: #475569; text-align: right; margin-top: 3px; }
        .kpi-tbl { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 14px -6px; }
        .kpi-card { border: 1px solid #CBD5E1; border-radius: 6px; padding: 7px 10px; background: #F8FAFC; width: 25%; }
        .kpi-lbl { font-size: 8px; text-transform: uppercase; color: #64748B; font-weight: bold; }
        .kpi-val { font-size: 15px; font-weight: bold; margin-top: 2px; color: #0F172A; }
        .kpi-teal { color: #0D9488; }
        .kpi-amber { color: #D97706; }
        .kpi-red { color: #DC2626; }
        .sec-title { font-size: 10.5px; font-weight: bold; text-transform: uppercase; color: #0F172A; background: #F1F5F9; padding: 5px 8px; border-left: 3px solid #0D9488; margin: 12px 0 6px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th { background: #0F172A; color: #FFFFFF; font-size: 8.5px; text-transform: uppercase; text-align: left; padding: 5px 6px; }
        table.data td { border-bottom: 1px solid #E2E8F0; padding: 5px 6px; vertical-align: top; font-size: 9px; }
        table.data tr:nth-child(even) td { background: #FAFAFA; }
        .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 8px; font-weight: bold; text-transform: uppercase; }
        .b-sober { background: #CCFBF1; color: #0F766E; }
        .b-risk { background: #FEF3C7; color: #B45309; }
        .b-relapse { background: #FEE2E2; color: #B91C1C; }
        .b-muted { background: #E2E8F0; color: #475569; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 8px; color: #64748B; border-top: 1px solid #E2E8F0; padding-top: 4px; }
        .footer-tbl { width: 100%; }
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
                            <p class="org-sub">{{ $profile['tagline'] }}</p>
                            <p class="org-sub">{{ $profile['address'] }} · {{ $profile['phone'] }}</p>
                            @if(!empty($profile['reg_no']) || !empty($profile['tin']))
                                <p class="org-sub">
                                    @if(!empty($profile['reg_no'])) Reg: {{ $profile['reg_no'] }} @endif
                                    @if(!empty($profile['tin'])) · TIN: {{ $profile['tin'] }} @endif
                                </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 38%; vertical-align: top;">
                <div class="doc-title">Aftercare Follow-Up Register</div>
                <div class="doc-meta"><strong>Centre Scope:</strong> {{ $centreLabel }}</div>
                <div class="doc-meta"><strong>Generated:</strong> {{ $generatedAt }}</div>
                <div class="doc-meta"><strong>Prepared By:</strong> {{ $generatedBy }}</div>
            </td>
        </tr>
    </table>

    <table class="kpi-tbl" cellpadding="0" cellspacing="0">
        <tr>
            <td class="kpi-card">
                <div class="kpi-lbl">Total Alumni</div>
                <div class="kpi-val">{{ $stats['alumni_count'] }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-lbl">Due / Needs Check-In</div>
                <div class="kpi-val {{ $stats['due_count'] > 0 ? 'kpi-amber' : 'kpi-teal' }}">{{ $stats['due_count'] }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-lbl">Sober / Stable Rate</div>
                <div class="kpi-val kpi-teal">{{ $stats['sober_rate'] !== null ? $stats['sober_rate'].'%' : '—' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-lbl">At-Risk / Relapsed</div>
                <div class="kpi-val {{ $stats['at_risk_or_relapsed'] > 0 ? 'kpi-red' : '' }}">{{ $stats['at_risk_or_relapsed'] }}</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">1. Alumni Follow-Up Roster ({{ $alumni->count() }})</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 24%;">Alumnus &amp; Code</th>
                <th style="width: 12%;">Centre / Out</th>
                <th style="width: 24%;">Direct &amp; Family Contact</th>
                <th style="width: 14%;">Status</th>
                <th style="width: 13%;">Last Check-In</th>
                <th style="width: 13%;">Next Due</th>
            </tr>
        </thead>
        <tbody>
            @forelse($alumni as $row)
                @php
                    $bClass = match ($row['current_sobriety']) {
                        'sober' => 'b-sober',
                        'relapsed' => 'b-relapse',
                        'at_risk', 'never_contacted' => 'b-risk',
                        default => 'b-muted',
                    };
                @endphp
                <tr>
                    <td>
                        <strong>{{ $row['name'] }}</strong><br>
                        <span style="color:#64748B;">{{ $row['client_code'] }} · {{ $row['suggested_milestone_label'] }}</span>
                    </td>
                    <td>
                        <strong>{{ $row['centre_code'] }}</strong><br>
                        <span style="color:#64748B;">{{ $row['discharge_date_label'] }}</span>
                    </td>
                    <td>
                        {{ $row['phone'] ?: '—' }}
                        @if($row['guardian_name'] || $row['guardian_phone'])
                            <br><span style="color:#64748B;">Fam: {{ $row['guardian_name'] ?? 'Guardian' }} ({{ $row['guardian_phone'] ?? '—' }})</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $bClass }}">{{ str_replace('_', ' ', $row['current_sobriety']) }}</span>
                        @if($row['current_risk'] !== 'low')
                            <br><span style="font-size:8px; color:#B91C1C; text-transform:uppercase;">{{ $row['current_risk'] }} risk</span>
                        @endif
                    </td>
                    <td>{{ $row['last_checkin_date'] ?? '—' }}</td>
                    <td>
                        {{ $row['next_due_label'] }}
                        @if($row['is_overdue'])
                            <br><span style="color:#DC2626; font-weight:bold; font-size:8px;">OVERDUE</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center; color:#64748B; padding:12px;">No alumni records in scope.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($recentLogs->isNotEmpty())
        <div class="sec-title">2. Recent Follow-Up Activity Log ({{ $recentLogs->count() }})</div>
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 13%;">Date</th>
                    <th style="width: 22%;">Alumnus</th>
                    <th style="width: 15%;">Channel / Stage</th>
                    <th style="width: 14%;">Outcome</th>
                    <th style="width: 36%;">Check-In Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentLogs as $fu)
                    <tr>
                        <td>{{ $fu->followup_date?->format('d M Y') }}<br><span style="color:#64748B; text-transform:capitalize;">{{ $fu->status }}</span></td>
                        <td><strong>{{ $fu->client?->displayName() }}</strong><br><span style="color:#64748B;">{{ $fu->centre?->code }}</span></td>
                        <td>{{ \App\Models\AftercareFollowup::channelLabel($fu->contact_channel) }}<br><span style="color:#0D9488;">{{ \App\Models\AftercareFollowup::milestoneLabel($fu->milestone_stage) }}</span></td>
                        <td>{{ strtoupper(str_replace('_', ' ', $fu->sobriety_status)) }}<br><span style="color:#64748B;">Risk: {{ ucfirst($fu->risk_level) }}</span></td>
                        <td>{{ $fu->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <table class="footer-tbl" cellpadding="0" cellspacing="0">
            <tr>
                <td>Confidential Administrative Aftercare Register — Non-Clinical Record (Zero PHI)</td>
                <td style="text-align: right;">{{ $profile['name'] }} · SHMS</td>
            </tr>
        </table>
    </div>
</body>
</html>
