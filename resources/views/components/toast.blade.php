@props([
    'id' => 'shms-toast',
    'tone' => 'success',
    'title' => null,
    'description' => null,
    'duration' => 5000,
    'dismissible' => true,
    'autoDismiss' => true,
    'open' => false,
])

@php
    $tones = [
        'success' => 'bg-emerald-50 border border-emerald-200 text-emerald-800',
        'error'   => 'bg-red-50 border border-red-200 text-red-800',
        'warning' => 'bg-amber-50 border border-amber-200 text-amber-800',
        'info'    => 'bg-teal-50 border border-teal-200 text-teal-800',
    ];
    $toneClass = $tones[$tone] ?? $tones['success'];
    $icons = [
        'success' => '&#10003;',
        'error'   => '&#9888;',
        'warning' => '&#9888;',
        'info'    => '&#8505;',
    ];
    $icon = $icons[$tone] ?? $icons['success'];
@endphp

<div {{ $attributes->merge([
    'id' => $id,
    'class' => 'fixed top-5 right-5 z-50 ' . $toneClass . ' rounded-xl shadow-xl border p-4 flex items-start gap-3 min-w-[300px] transition-opacity duration-300 ' . ($open ? '' : 'hidden opacity-0'),
    'role' => 'alert',
    'aria-live' => 'polite',
]) }}>
    <div class="flex-shrink-0 mt-0.5">{{ $icon }}</div>
    <div class="flex-1 leading-relaxed">
        @if($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        @if($description)
            <p class="text-[12px] mt-0.5 opacity-90">{{ $description }}</p>
        @endif>
    </div>
    @if($dismissible)
        <button type="button"
                onclick="closeShmsToast('{{ $id }}')"
                class="shrink-0 text-[12px] text-slate-500 hover:text-slate-700 cursor-pointer shms-focus p-1 rounded hover:bg-slate-100"
                aria-label="Dismiss">
            <span aria-hidden="true">×</span>
            <span class="sr-only">{{ __('shms.close') }}</span>
        </button>
    @endif>
</div>

@if($autoDismiss && $open)
    <script>
        setTimeout(function () {
            const el = document.getElementById('{{ $id }}');
            if (el) el.classList.add('hidden');
        }, {{ $duration }});
    </script>
@endif
