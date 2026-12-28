@props([
    'labels' => [],
    'primary' => [],
    'secondary' => [],
    'primaryLabel' => 'Collections',
    'secondaryLabel' => null,
    'primaryColor' => '#0D9488',
    'secondaryColor' => '#D97706',
    'currency' => '',
    'height' => 124,
    'emptyText' => 'No trend data',
])

@php
    $labels = array_values(is_array($labels) ? $labels : []);
    $primary = array_values(array_map(fn ($v) => (float) $v, is_array($primary) ? $primary : []));
    $secondary = array_values(array_map(fn ($v) => (float) $v, is_array($secondary) ? $secondary : []));
    $count = count($primary);
    $hasSecondary = !empty($secondary) && count($secondary) === $count;

    $vbW = 360;
    $vbH = max(84, (int) $height);
    $padX = 16;
    $padTop = 14;
    $padBottom = 22;
    $plotW = $vbW - ($padX * 2);
    $plotH = $vbH - $padTop - $padBottom;

    $allVals = $hasSecondary ? array_merge($primary, $secondary) : $primary;
    $maxVal = max(1.0, ...(empty($allVals) ? [1.0] : $allVals));
    $stepX = $count > 1 ? ($plotW / ($count - 1)) : 0;

    $primaryPts = [];
    $secondaryPts = [];
    for ($i = 0; $i < $count; $i++) {
        $x = $count > 1 ? round($padX + ($i * $stepX), 1) : round($vbW / 2, 1);
        $y1 = round($padTop + $plotH - (($primary[$i] / $maxVal) * $plotH), 1);
        $primaryPts[] = ['x' => $x, 'y' => $y1, 'val' => $primary[$i], 'lbl' => (string) ($labels[$i] ?? ($i + 1))];
        if ($hasSecondary) {
            $y2 = round($padTop + $plotH - (($secondary[$i] / $maxVal) * $plotH), 1);
            $secondaryPts[] = ['x' => $x, 'y' => $y2, 'val' => $secondary[$i], 'lbl' => (string) ($labels[$i] ?? ($i + 1))];
        }
    }

    $primaryLine = implode(' ', array_map(fn ($p) => $p['x'] . ',' . $p['y'], $primaryPts));
    $baseY = $padTop + $plotH;
    $primaryArea = $count > 1
        ? ($primaryPts[0]['x'] . ',' . $baseY . ' ' . $primaryLine . ' ' . $primaryPts[$count - 1]['x'] . ',' . $baseY)
        : '';
    $secondaryLine = $hasSecondary
        ? implode(' ', array_map(fn ($p) => $p['x'] . ',' . $p['y'], $secondaryPts))
        : '';

    $formatShort = static function (float $v): string {
        if ($v >= 1000000) {
            return round($v / 1000000, 1) . 'M';
        }
        if ($v >= 1000) {
            return round($v / 1000, 0) . 'k';
        }
        return number_format($v);
    };
@endphp

@if($count === 0)
    <div class="py-6 text-center text-xs text-slate-400">{{ $emptyText }}</div>
@else
    <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <div class="flex flex-wrap items-center gap-3 font-medium text-slate-600">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-0.5 rounded-full" style="background: {{ $primaryColor }}"></span>
                    {{ $primaryLabel }}
                </span>
                @if($hasSecondary && $secondaryLabel)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-0.5 rounded-full" style="background: {{ $secondaryColor }}"></span>
                        {{ $secondaryLabel }}
                    </span>
                @endif
            </div>
            <span class="font-mono text-[10.5px] font-semibold text-slate-500">
                Max {{ $currency ? $currency . ' ' : '' }}{{ $formatShort($maxVal) }}
            </span>
        </div>

        <svg class="w-full overflow-visible" style="height: {{ $vbH }}px" viewBox="0 0 {{ $vbW }} {{ $vbH }}" role="img" aria-label="{{ $primaryLabel }} trend">
            @for($g = 0; $g <= 2; $g++)
                @php $gy = round($padTop + ($plotH * ($g / 2)), 1); @endphp
                <line x1="{{ $padX }}" x2="{{ $vbW - $padX }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#E2E8F0" stroke-width="0.75" stroke-dasharray="2 3" />
            @endfor

            @if($primaryArea !== '')
                <polygon points="{{ $primaryArea }}" fill="{{ $primaryColor }}" opacity="0.10" />
            @endif

            @if($hasSecondary && $count > 1)
                <polyline points="{{ $secondaryLine }}" fill="none" stroke="{{ $secondaryColor }}" stroke-width="1.8" stroke-dasharray="4 2.5" stroke-linecap="round" stroke-linejoin="round" />
            @endif

            @if($count > 1)
                <polyline points="{{ $primaryLine }}" fill="none" stroke="{{ $primaryColor }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
            @endif

            @foreach($primaryPts as $p)
                <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="2.8" fill="#FFFFFF" stroke="{{ $primaryColor }}" stroke-width="1.8">
                    <title>{{ $p['lbl'] }} — {{ $primaryLabel }}: {{ $currency ? $currency . ' ' : '' }}{{ number_format($p['val']) }}</title>
                </circle>
                <text x="{{ $p['x'] }}" y="{{ $vbH - 5 }}" text-anchor="middle" font-size="9" font-weight="600" fill="#64748B">{{ $p['lbl'] }}</text>
            @endforeach

            @if($hasSecondary)
                @foreach($secondaryPts as $p)
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="2.3" fill="#FFFFFF" stroke="{{ $secondaryColor }}" stroke-width="1.6">
                        <title>{{ $p['lbl'] }} — {{ $secondaryLabel }}: {{ $currency ? $currency . ' ' : '' }}{{ number_format($p['val']) }}</title>
                    </circle>
                @endforeach
            @endif
        </svg>
    </div>
@endif
