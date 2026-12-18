@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
    'href' => null,
    'icon' => null,
    'iconPosition' => 'left',
    'class' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-semibold rounded-md transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D9488] focus-visible:ring-offset-2';

    $variants = [
        'primary'   => 'bg-[#0D9488] text-white hover:bg-[#0F766E] shadow-sm',
        'secondary' => 'bg-white border border-slate-200 text-slate-900 hover:bg-slate-50',
        'ghost'     => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
        'danger'    => 'bg-[#DC2626] text-white hover:bg-[#B91C1C] shadow-sm',
        'icon'      => 'p-1.5 text-slate-600 hover:bg-slate-100 hover:text-slate-900',
    ];

    $sizes = [
        'xs' => 'w-7 h-7 text-[10px] min-w-[36px] min-h-[36px]',
        'sm' => 'w-8 h-8 text-[11px] px-2 min-w-[36px] min-h-[36px]',
        'md' => 'h-9 px-3.5 text-sm min-w-[36px] min-h-[36px]',
        'lg' => 'h-10 px-4 text-base',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
    $isDisabled = $disabled || $loading;
    $touchTarget = in_array($size, ['xs', 'sm']) ? '' : '';
@endphp

@if($href)
    <a {{ $attributes->merge([
        'class' => $base . ' ' . $variantClass . ' ' . $sizeClass . ' ' . ($class ?? ''),
        'href' => $href,
        'aria-disabled' => $isDisabled ? 'true' : 'false',
        'data-disabled' => $isDisabled ? 'true' : null,
    ]) }}>
@else
    <button {{ $attributes->merge([
        'class' => $base . ' ' . $variantClass . ' ' . $sizeClass . ' ' . ($class ?? ''),
        'disabled' => $isDisabled,
        'aria-disabled' => $isDisabled ? 'true' : 'false',
    ]) }} type="{{ $type }}">
@endif
        @if($loading)
            <span class="sr-only">{{ __('shms.loading') }}</span>
            <svg class="animate-spin h-4 w-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        @else
            @if($icon && $iconPosition === 'left')
                <span class="text-current" aria-hidden="true">{{ $icon }}</span>
            @endif
            {{ $slot }}
            @if($icon && $iconPosition === 'right')
                <span class="text-current" aria-hidden="true">{{ $icon }}</span>
            @endif
        @endif
    @if($href)
    </a>
@else
    </button>
@endif
