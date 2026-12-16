@props([
    'tone' => 'neutral',
    'size' => 'sm',
    'class' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-1 font-semibold rounded-full whitespace-nowrap transition-opacity';

    $tones = [
        'success' => 'bg-emerald-50 text-emerald-700 border border-emerald-100',
        'warning' => 'bg-amber-50 text-amber-700 border border-amber-100',
        'danger'  => 'bg-red-50 text-red-700 border border-red-100',
        'info'    => 'bg-teal-50 text-teal-700 border border-teal-100',
        'neutral' => 'bg-slate-100 text-slate-600 border border-slate-200',
        'structure' => 'bg-[#0B1F3A] text-white',
    ];

    $sizes = [
        'xs' => 'text-[10px] px-1.5 py-0.5',
        'sm' => 'text-[11px] px-2 py-0.5',
        'md' => 'text-[11px] font-medium px-2.5 py-1',
        'lg' => 'text-sm px-3 py-1.5',
    ];

    $toneClass = $tones[$tone] ?? $tones['neutral'];
    $sizeClass = $sizes[$size] ?? $sizes['sm'];
@endphp

<span {{ $attributes->merge(['class' => $base . ' ' . $toneClass . ' ' . $sizeClass . ' ' . ($class ?? '')]) }}>{{ $slot }}</span>
