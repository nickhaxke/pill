@props([
    'icon' => null,
    'title' => null,
    'description' => null,
    'action' => null,
    'class' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-3 py-12 text-center sm:py-16 ' . ($class ?? '')]) }}>
    @if($icon)
        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
            {{ $icon }}
        </div>
    @endif

    @if($title)
        <h2 class="text-[14px] font-semibold text-slate-900 leading-none">{{ $title }}</h2>
    @endif

    @if($description)
        <p class="text-[12px] text-slate-500 max-w-xs mx-auto leading-relaxed">{{ $description }}</p>
    @endif

    @if($action)
        <div class="mt-2">{{ $action }}</div>
    @endif
</div>
