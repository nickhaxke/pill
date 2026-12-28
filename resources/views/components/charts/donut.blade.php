@props([
    'segments' => [],
    'value' => null,
    'total' => null,
    'centerValue' => null,
    'centerLabel' => '',
    'tone' => 'teal',
    'size' => 112,
    'showLegend' => true,
])

@php
    $palette = [
        'teal' => '#0D9488',
        'slate' => '#0F172A',
        'amber' => '#D97706',
        'red' => '#DC2626',
        'emerald' => '#059669',
        'sky' => '#0284C7',
        'muted' => '#CBD5E1',
    ];

    $normalized = [];
    if (!empty($segments)) {
        $sum = 0.0;
        foreach ($segments as $seg) {
            $sum += max(0.0, (float) ($seg['value'] ?? 0));
        }
        $sumSafe = max(1.0, $sum);
        $offset = 25.0; // Start at 12 o'clock
        foreach ($segments as $seg) {
            $v = max(0.0, (float) ($seg['value'] ?? 0));
            $pct = $sum > 0 ? round(($v / $sumSafe) * 100, 2) : 0.0;
            $color = $seg['color'] ?? ($palette[$seg['tone'] ?? 'teal'] ?? '#0D9488');
            $normalized[] = [
                'label' => (string) ($seg['label'] ?? ''),
                'value' => $v,
                'display' => (string) ($seg['display'] ?? number_format($v)),
                'pct' => $pct,
                'color' => $color,
                'offset' => $offset,
            ];
            $offset -= $pct;
        }
        $centerText = $centerValue !== null ? (string) $centerValue : number_format($sum);
    } else {
        $v = max(0.0, (float) ($value ?? 0));
        $t = max(0.0, (float) ($total ?? 0));
        $pct = $t > 0 ? min(100.0, round(($v / $t) * 100, 1)) : 0.0;
        $color = $palette[$tone] ?? '#0D9488';
        $normalized[] = [
            'label' => $centerLabel,
            'value' => $v,
            'display' => number_format($v) . '/' . number_format($t),
            'pct' => $pct,
            'color' => $color,
            'offset' => 25.0,
        ];
        $centerText = $centerValue !== null ? (string) $centerValue : ((int) round($pct) . '%');
    }
    $sizePx = max(72, (int) $size);
@endphp

<div class="flex flex-wrap items-center gap-4">
    <div class="relative shrink-0" style="width: {{ $sizePx }}px; height: {{ $sizePx }}px;">
        <svg viewBox="0 0 42 42" class="w-full h-full" role="img" aria-label="{{ $centerLabel ?: 'Donut chart' }}">
            <circle cx="21" cy="21" r="15.9154943" fill="transparent" stroke="#F1F5F9" stroke-width="5.2" />
            @foreach($normalized as $seg)
                @if($seg['pct'] > 0)
                    <circle cx="21" cy="21" r="15.9154943"
                            fill="transparent"
                            stroke="{{ $seg['color'] }}"
                            stroke-width="5.2"
                            stroke-dasharray="{{ $seg['pct'] }} {{ max(0, round(100 - $seg['pct'], 2)) }}"
                            stroke-dashoffset="{{ round($seg['offset'], 2) }}">
                        <title>{{ $seg['label'] }}: {{ $seg['display'] }} ({{ round($seg['pct']) }}%)</title>
                    </circle>
                @endif
            @endforeach
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none px-2">
            <span class="text-sm font-extrabold text-[#0F172A] tabular-nums leading-none">{{ $centerText }}</span>
            @if($centerLabel !== '')
                <span class="text-[9.5px] font-semibold uppercase tracking-wide text-slate-500 mt-1 leading-tight truncate max-w-full">{{ $centerLabel }}</span>
            @endif
        </div>
    </div>

    @if($showLegend && !empty($normalized))
        <div class="flex-1 min-w-[120px] space-y-1.5 text-xs">
            @foreach($normalized as $seg)
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-slate-600 truncate">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $seg['color'] }}"></span>
                        <span class="truncate">{{ $seg['label'] }}</span>
                    </span>
                    <span class="font-mono font-bold text-[#0F172A] tabular-nums shrink-0">{{ $seg['display'] }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
