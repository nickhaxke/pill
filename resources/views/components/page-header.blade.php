@props([
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'breadcrumb' => null,
])

<header class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div class="flex flex-col gap-0.5">
        @if($title)
            <h1 class="text-[20px] sm:text-[24px] font-extrabold text-navy-900 tracking-tight">{{ $title }}</h1>
        @endif
        @if($subtitle)
            <p class="text-[12px] text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    @if($breadcrumb)
        <nav class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider hidden sm:block" aria-label="{{ __('shms.breadcrumb') }}">
            {{ $breadcrumb }}
        </nav>
    @endif

    @if($actions)
        <div class="flex items-center gap-2 shrink-0">
            {!! $actions !!}
        </div>
    @endif
</header>
