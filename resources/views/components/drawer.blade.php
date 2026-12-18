@props([
    'id' => 'shms-drawer',
    'title' => null,
    'width' => 'lg',
    'open' => false,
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
@endphp

<div id="{{ $id }}"
     data-shms-drawer="true"
     class="fixed inset-0 z-[60] {{ $open ? '' : 'hidden' }} no-print"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $id }}-title"
     aria-hidden="{{ $open ? 'false' : 'true' }}">
    @if($closable)
        <button type="button"
                data-shms-drawer-backdrop
                onclick="closeShmsDrawer('{{ $id }}')"
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity cursor-default"
                aria-label="{{ __('shms.close') }}"
                tabindex="-1"></button>
    @endif

    <div class="fixed inset-y-0 right-0 {{ $widthClass }} h-full bg-white border-l border-slate-200 flex flex-col shadow-2xl transform transition-transform duration-300 {{ $class ?? '' }}">
        <div class="shrink-0 flex items-center justify-between gap-3 px-4 sm:px-5 py-3.5 border-b border-slate-200 bg-slate-50/60">
            <div class="min-w-0">
                @if($title)
                    <h2 id="{{ $id }}-title" class="text-[15px] font-extrabold text-slate-900 leading-tight truncate">{{ $title }}</h2>
                @endif
            </div>
            @if($closable)
                <button type="button"
                        data-shms-drawer-close
                        onclick="closeShmsDrawer('{{ $id }}')"
                        class="shrink-0 w-9 h-9 rounded-md bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900 flex items-center justify-center focus-visible:ring-2 focus-visible:ring-[#0D9488]"
                        aria-label="{{ __('shms.close') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            @endif
        </div>

        <div class="flex-1 overflow-y-auto p-4 sm:p-5" data-shms-drawer-body>
            {{ $slot }}
        </div>

        @if($footer || isset($footerSlot))
            <div class="shrink-0 border-t border-slate-200 bg-white p-4 sm:px-5 flex items-center justify-end gap-2" data-shms-drawer-footer>
                {{ $footer ?? $footerSlot }}
            </div>
        @endif
    </div>
</div>
