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
        'success' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>',
        'error'   => '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>',
        'warning' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>',
        'info'    => '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
    ];
    $icon = $icons[$tone] ?? $icons['success'];
@endphp

<div {{ $attributes->merge([
    'id' => $id,
    'class' => 'fixed top-5 right-5 z-50 ' . $toneClass . ' rounded-xl shadow-xl border p-4 flex items-start gap-3 min-w-[300px] max-w-sm transition-opacity duration-300 ' . ($open ? '' : 'hidden opacity-0'),
    'role' => 'alert',
    'aria-live' => 'polite',
]) }}>
    <div class="flex-shrink-0 mt-0.5">{!! $icon !!}</div>
    <div class="flex-1 leading-relaxed">
        @if($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        @if($description)
            <p class="text-[12px] mt-0.5 opacity-90">{{ $description }}</p>
        @endif
    </div>
    @if($dismissible)
        <button type="button"
                onclick="closeShmsToast('{{ $id }}')"
                class="shrink-0 w-8 h-8 -mr-1 -mt-1 opacity-70 hover:opacity-100 cursor-pointer shms-focus rounded-md hover:bg-black/5 flex items-center justify-center"
                aria-label="{{ __('shms.close') }}">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    @endif
</div>

@if($autoDismiss && $open)
    <script>
        setTimeout(function () {
            const el = document.getElementById('{{ $id }}');
            if (el) el.classList.add('hidden');
        }, {{ $duration }});
    </script>
@endif
