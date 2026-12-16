@props([
    'id' => 'shms-confirm-dialog',
    'title' => null,
    'message' => null,
    'confirmLabel' => null,
    'confirmVariant' => 'danger',
    'cancelLabel' => null,
    'open' => false,
    'loading' => false,
])

@php
    $confirmLabel = $confirmLabel ?? __('shms.confirm_delete');
    $cancelLabel = $cancelLabel ?? __('shms.cancel');
    $hiddenClass = $open ? '' : 'hidden';
@endphp

<!-- Backdrop -->
@if($open)
    <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm" aria-hidden="true"></div>
@endif

<div {{ $attributes->merge([
    'id' => $id,
    'data-shms-dialog' => 'true',
    'class' => 'fixed inset-0 z-50 ' . $hiddenClass,
    'role' => 'dialog',
    'aria-modal' => 'true',
    'aria-labelledby' => $id . '-title',
]) }}>
    <div class="fixed inset-0 flex items-center justify-center p-4 sm:p-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xl w-full max-w-md text-xs sm:text-sm">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 id="{{ $id }}-title" class="font-bold text-slate-900 leading-none">{{ $title }}</h3>
                <button type="button"
                        onclick="closeShmsConfirm('{{ $id }}')"
                        class="w-8 h-8 rounded-md bg-slate-100 text-slate-600 hover:bg-slate-200 flex items-center justify-center focus-visible:ring-2 focus-visible:ring-[#0D9488]"
                        aria-label="{{ __('shms.close') }}">
                    <span aria-hidden="true">×</span>
                    <span class="sr-only">{{ __('shms.close') }}</span>
                </button>
            </div>

            <div class="px-5 py-4">
                @if($message)
                    <p class="text-slate-600 leading-relaxed mb-4">{{ $message }}</p>
                @endif
                {{ $slot }}
            </div>

            <div class="px-5 py-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button"
                        data-shms-action="cancel"
                        onclick="closeShmsConfirm('{{ $id }}')"
                        class="px-4 py-2 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50 cursor-pointer shms-focus min-w-[36px] min-h-[36px]">
                    {{ $cancelLabel }}
                </button>
                <button type="button"
                        data-shms-action="confirm"
                        {{ $loading ? 'disabled' : '' }}
                        class="px-4 py-2 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white font-semibold shms-focus disabled:opacity-50 disabled:cursor-not-allowed min-w-[36px] min-h-[36px]">
                    @if($loading)
                        <span class="sr-only">Loading…</span>
                        <svg class="animate-spin h-4 w-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    @else
                        {{ $confirmLabel }}
                    @endif
                </button>
            </div>
        </div>
    </div>

    @if($open)
        <script>
            document.getElementById('{{ $id }}')?.focus();
        </script>
    @endif>
</div>
