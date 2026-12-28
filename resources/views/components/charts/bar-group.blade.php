@props([
    'items' => [],
    'mode' => 'horizontal',
    'seriesALabel' => null,
    'seriesBLabel' => null,
    'seriesAColor' => '#0D9488',
    'seriesBColor' => '#0F172A',
    'unit' => '',
    'height' => 116,
    'emptyText' => 'No data',
])

@php
    $items = is_array($items) ? array_values($items) : [];
    $palette = [
        'teal' => '#0D9488',
        'slate' => '#0F172A',
        'amber' => '#D97706',
        'red' => '#DC2626',
        'emerald' => '#059669',
        'sky' => '#0284C7',
    ];
@endphp

@if(empty($items))
    <div class="py-6 text-center text-xs text-slate-400">{{ $emptyText }}</div>
@elseif($mode === 'vertical')
    @php
        $hasPaired = false;
        $maxVal = 1.0;
        foreach ($items as $it) {
            $a = (float) ($it['a'] ?? $it['value'] ?? 0);
            $maxVal = max($maxVal, $a);
            if (array_key_exists('b', $it)) {
                $hasPaired = true;
                $maxVal = max($maxVal, (float) $it['b']);
            }
            if (isset($it['max']) && (float) $it['max'] > 0) {
                $maxVal = max($maxVal, (float) $it['max']);
            }
        }
        $count = max(1, count($items));
        $vbW = 360;
        $vbH = (int) $height;
        $padTop = 14;
        $padBottom = 22;
        $plotH = max(40, $vbH - $padTop - $padBottom);
        $slotW = $vbW / $count;
    @endphp
    <div class="space-y-2">
        @if($hasPaired && ($seriesALabel || $seriesBLabel))
            <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600">
                @if($seriesALabel)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-xs" style="background: {{ $seriesAColor }}"></span>
                        {{ $seriesALabel }}
                    </span>
                @endif
                @if($seriesBLabel)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-xs" style="background: {{ $seriesBColor }}"></span>
                        {{ $seriesBLabel }}
                    </span>
                @endif
            </div>
        @endif
        <svg class="w-full overflow-visible" style="height: {{ $vbH }}px" viewBox="0 0 {{ $vbW }} {{ $vbH }}" preserveAspectRatio="none" role="img" aria-label="Bar chart">
            {{-- Subtle horizontal guide lines --}}
            @for($g = 0; $g <= 2; $g++)
                @php $gy = round($padTop + ($plotH * ($g / 2)), 1); @endphp
                <line x1="0" x2="{{ $vbW }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#E2E8F0" stroke-width="0.75" stroke-dasharray="2 3" />
            @endfor

            @foreach($items as $idx => $it)
                @php
                    $cx = ($idx + 0.5) * $slotW;
                    $valA = (float) ($it['a'] ?? $it['value'] ?? 0);
                    $toneA = $palette[$it['tone'] ?? 'teal'] ?? $seriesAColor;
                    $hA = $maxVal > 0 ? round(($valA / $maxVal) * $plotH, 1) : 0;
                    $yA = round($padTop + ($plotH - $hA), 1);
                    $lbl = (string) ($it['label'] ?? '');
                @endphp

                @if($hasPaired)
                    @php
                        $valB = (float) ($it['b'] ?? 0);
                        $hB = $maxVal > 0 ? round(($valB / $maxVal) * $plotH, 1) : 0;
                        $yB = round($padTop + ($plotH - $hB), 1);
                        $barW = max(6, min(14, round($slotW * 0.30, 1)));
                        $xA = round($cx - $barW - 1.5, 1);
                        $xB = round($cx + 1.5, 1);
                    @endphp
                    <rect x="{{ $xA }}" y="{{ $yA }}" width="{{ $barW }}" height="{{ max(1.5, $hA) }}" rx="2" fill="{{ $seriesAColor }}">
                        <title>{{ $lbl }} — {{ $seriesALabel ?? 'A' }}: {{ number_format($valA) }}{{ $unit }}</title>
                    </rect>
                    <rect x="{{ $xB }}" y="{{ $yB }}" width="{{ $barW }}" height="{{ max(1.5, $hB) }}" rx="2" fill="{{ $seriesBColor }}">
                        <title>{{ $lbl }} — {{ $seriesBLabel ?? 'B' }}: {{ number_format($valB) }}{{ $unit }}</title>
                    </rect>
                    @if($valA > 0 || $valB > 0)
                        <text x="{{ round($cx, 1) }}" y="{{ max(9, min($yA, $yB) - 3) }}" text-anchor="middle" font-size="8.5" font-weight="600" fill="#475569">{{ number_format($valA) }}/{{ number_format($valB) }}</text>
                    @endif
                @else
                    @php
                        $barW = max(10, min(28, round($slotW * 0.52, 1)));
                        $xA = round($cx - ($barW / 2), 1);
                    @endphp
                    <rect x="{{ $xA }}" y="{{ $padTop }}" width="{{ $barW }}" height="{{ $plotH }}" rx="2.5" fill="#F1F5F9" />
                    <rect x="{{ $xA }}" y="{{ $yA }}" width="{{ $barW }}" height="{{ max(2, $hA) }}" rx="2.5" fill="{{ $toneA }}">
                        <title>{{ $lbl }}: {{ number_format($valA) }}{{ $unit }}</title>
                    </rect>
                    <text x="{{ round($cx, 1) }}" y="{{ max(9, $yA - 3) }}" text-anchor="middle" font-size="8.5" font-weight="700" fill="#0F172A">{{ number_format($valA) }}{{ $unit }}</text>
                @endif

                <text x="{{ round($cx, 1) }}" y="{{ $vbH - 5 }}" text-anchor="middle" font-size="9" font-weight="600" fill="#64748B">{{ $lbl }}</text>
            @endforeach
        </svg>
    </div>
@else
    @php
        $globalMax = 1.0;
        foreach ($items as $it) {
            $m = (float) ($it['max'] ?? $it['value'] ?? 0);
            $globalMax = max($globalMax, $m, (float) ($it['value'] ?? 0));
        }
    @endphp
    <div class="space-y-2.5">
        @foreach($items as $it)
            @php
                $val = (float) ($it['value'] ?? 0);
                $max = (float) ($it['max'] ?? $globalMax);
                $pct = $max > 0 ? min(100, max(0, round(($val / $max) * 100, 1))) : 0;
                $color = $it['color'] ?? ($palette[$it['tone'] ?? 'teal'] ?? '#0D9488');
                $meta = (string) ($it['meta'] ?? (number_format($val) . $unit));
            @endphp
            <div>
                <div class="flex items-center justify-between gap-2 text-xs mb-1">
                    <span class="font-semibold text-slate-800 truncate">{{ $it['label'] ?? '' }}</span>
                    <span class="font-mono text-[11px] font-bold text-slate-700 tabular-nums shrink-0">{{ $meta }}</span>
                </div>
                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden" role="progressbar" aria-valuenow="{{ (int) round($pct) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full transition-all" style="width: {{ $pct }}%; background: {{ $color }};"></div>
                </div>
            </div>
        @endforeach
    </div>
@endif
