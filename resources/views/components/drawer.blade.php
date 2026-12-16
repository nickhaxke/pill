@props([
    'id' => 'shms-drawer',
    'title' => null,
    'width' => 'lg',
    'open' => true,
    'closable' => true,
    'footer' => null,
    'class' => null,
])

@php
    $widths = [
        'sm' => 'w-full max-w-sm',
        'md' => 'w-full max-w-md',
        'lg' => 'w-full max-w-lg',
        'xl' => 'w-full max-w-xl',
        'full' => 'w-full',
    ];
    $widthClass = $widths[$width] ?? $widths['lg'];
    $hiddenClass = $open ? '' : 'hidden';
@endphp

<!-- Backdrop -->
@if($closable)
    <button type="button"
            onclick="closeShmsDrawer('{{ $id }}')"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm transition-opacity {{ $open ? '' : 'hidden' }}"
            aria-label="{{ __('shms.close') }}"></button>
@endif

<!-- Drawer panel -->
<div {{ $attributes->merge([
    'id' => $id,
    'data-shms-drawer' => 'true',
    'class' => 'fixed inset-y-0 right-0 z-50 ' . $widthClass . ' h-full bg-white border-l border-slate-200 flex flex-col shadow-2xl transform transition-transform duration-300 ' . $hiddenClass . ' ' . ($class ?? ''),
    'role' => 'dialog',
    'aria-modal' => 'true',
    'aria-labelledby' => $id . '-title',
]) }}>
    <div class="flex-shrink-0 flex items-center justify-between px-4 py-3.5 border-b border-slate-200 bg-slate-50/60">
        @if($title)
            <h2 id="{{ $id }}-title" class="text-[14px] font-extrabold text-navy-900 leading-none">{{ $title }}</h2>
        @endif
        @if($closable)
            <button type="button"
                    onclick="closeShmsDrawer('{{ $id }}')"
                    class="w-8 h-8 rounded-md bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900 flex items-center justify-center focus-visible:ring-2 focus-visible:ring-[#0D9488]"
                    aria-label="{{ __('shms.close') }}">
                <span aria-hidden="true">×</span>
                <span class="sr-only">{{ __('shms.close') }}</span>
            </button>
        @endif
    </div>

    <div class="flex-1 overflow-y-auto p-4 sm:p-5">
        {{ $slot }}
    </div>
    @if($footer)
        <div class="flex-shrink-0 border-t border-slate-200 bg-white/80 p-4 sm:p-5">
            {{ $footer }}
        </div>
    @endif
</div>
