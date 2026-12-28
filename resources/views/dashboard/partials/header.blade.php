{{-- Compact 1-Row Enterprise ERP Header Bar (replaces 220px website-style hero) --}}
@php
    $attentionTotal = array_sum(array_column($attentionItems, 'count')) + $personalOverdueAdvances->count();
    $scopeLabel = $activeCentre
        ? $activeCentre->name
        : ($canSwitchCentres ? __('shms.all_centres') . ' (' . $accessibleCentresCount . ')' : $user->roleLabel());
@endphp

<section class="bg-[#0F172A] text-white rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-xs">
    {{-- Left: View Title + Scope + Institution + Date --}}
    <div class="flex flex-wrap items-center gap-2 min-w-0">
        <h1 class="text-sm sm:text-base font-bold tracking-tight text-white">
            {{ __('shms.dash_exec_overview') }}
        </h1>
        <span class="hidden sm:inline text-slate-600" aria-hidden="true">&middot;</span>
        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-white/10 text-[11px] font-semibold text-teal-300 truncate max-w-[200px]">
            @include('dashboard.partials.icon', ['name' => 'building', 'class' => 'w-3 h-3 shrink-0'])
            <span class="truncate">{{ $scopeLabel }}</span>
        </span>
        <span class="hidden xl:inline text-[11px] text-slate-400 truncate max-w-[260px]">{{ $institutionName }}</span>
        <span class="sr-only xl:hidden">{{ $institutionName }}</span>
        <span class="text-[11px] font-mono text-slate-400 hidden md:inline">{{ now()->format('d M Y') }}</span>
    </div>

    {{-- Right: Attention Pill + Return All Centres + Max 2 CTAs --}}
    <div class="flex flex-wrap items-center gap-2">
        @if($attentionTotal > 0)
            <a href="#management-attention"
               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-500/20 ring-1 ring-amber-400/40 text-amber-200 text-[11px] font-bold hover:bg-amber-500/30 transition">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                {{ $attentionTotal }} {{ __('shms.dash_items_need_attention') }}
            </a>
        @else
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-500/15 ring-1 ring-emerald-400/30 text-emerald-300 text-[11px] font-semibold">
                @include('dashboard.partials.icon', ['name' => 'check', 'class' => 'w-3 h-3'])
                {{ __('shms.dash_all_clear') }}
            </span>
        @endif

        @if($activeCentre && $canSwitchCentres)
            <form method="POST" action="{{ route('context.centre') }}" class="inline">
                @csrf
                <input type="hidden" name="centre_id" value="all">
                <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-white/10 hover:bg-white/20 text-white text-[11px] font-semibold cursor-pointer transition">
                    &larr; {{ __('shms.dash_return_all_centres') }}
                </button>
            </form>
        @endif

        @foreach(array_slice($headerCtas ?? [], 0, 2) as $cta)
            <a href="{{ $cta['url'] }}"
               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $cta['primary'] ? 'bg-[#0D9488] hover:bg-[#0F766E] text-white' : 'bg-white/10 hover:bg-white/20 ring-1 ring-white/15 text-white' }}">
                {{ $cta['label'] }}
                @include('dashboard.partials.icon', ['name' => 'arrow-right', 'class' => 'w-3 h-3'])
            </a>
        @endforeach
    </div>
</section>
