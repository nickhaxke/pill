@props([
    'label' => null,
    'value' => null,
    'delta' => null,
    'icon' => null,
    'tone' => 'neutral',
    'href' => null,
])

@php
    $toneClasses = [
        'primary'   => 'border-[#0D9488] text-[#0D9488]',
        'success'   => 'border-emerald-500 text-emerald-600',
        'warning'   => 'border-amber-500 text-amber-600',
        'danger'    => 'border-red-500 text-red-600',
        'neutral'   => 'border-slate-200 text-slate-500',
    ];
    $toneClass = $toneClasses[$tone] ?? $toneClasses['neutral'];
@endphp

<a {{ $attributes->merge(['class' => 'flex flex-col gap-2.5 rounded-xl border p-4 sm:p-5 bg-white shadow-xs hover:border-[#0D9488]/40 transition ' . $toneClass, 'href' => $href]) }}>
    <div class="flex items-center gap-2.5">
        @if($icon)
            <div class="w-8 h-8 rounded-lg bg-[#0F172A]/5 flex items-center justify-center text-[11px]">{{ $icon }}</div>
        @endif
        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</span>
    </div>

    <div class="flex items-baseline gap-1">
        <span class="text-[20px] sm:text-[24px] font-extrabold text-navy-900 tabular-nums">{{ $value }}</span>
        @if($delta)
            <span class="text-xs font-semibold leading-none {{ str_starts_with($delta, '-') ? 'text-red-600' : 'text-emerald-600' }}">{{ $delta }}</span>
        @endif
    </div>
</a>
