{{-- Smart Quick Actions (icon tiles; view vs. action vs. approval clearly tagged) --}}
@php
    $qaIcon = function (string $url): string {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        return match (true) {
            str_contains($path, '/reception') => 'user-plus',
            str_contains($path, '/admissions') => 'user-plus',
            str_contains($path, '/roll-call') => 'clipboard',
            str_contains($path, '/clinical/doctor') => 'heart',
            str_contains($path, '/clinical/nurse') => 'beaker',
            str_contains($path, '/clinical/psych') => 'chat',
            str_contains($path, '/cashier') => 'banknotes',
            str_contains($path, '/billing/tariffs') => 'check-badge',
            str_contains($path, '/billing') => 'banknotes',
            str_contains($path, '/kitchen') => 'fire',
            str_contains($path, '/inventory') => 'cube',
            str_contains($path, '/maintenance') => 'wrench',
            str_contains($path, '/requisitions') => 'document',
            str_contains($path, '/aftercare') => 'refresh',
            str_contains($path, '/hr') => 'briefcase',
            str_contains($path, '/clients') => 'users',
            default => 'bolt',
        };
    };
@endphp
<section class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5 flex flex-col gap-3">
    <div class="flex items-center justify-between">
        <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.dash_quick_actions') }}</h2>
    </div>

    @if(!empty($quickActions))
        <div class="grid grid-cols-2 gap-2.5">
            @foreach($quickActions as $qa)
                <a href="{{ $qa['url'] }}"
                   class="group relative p-3 min-h-[84px] rounded-xl border border-slate-200/80 bg-slate-50/60 hover:bg-white hover:border-[#0D9488]/50 hover:shadow-sm transition flex flex-col justify-between gap-2">
                    <div class="flex items-start justify-between gap-1">
                        <span class="w-8 h-8 rounded-lg bg-white ring-1 ring-slate-200 text-[#0F172A] group-hover:bg-[#0D9488] group-hover:text-white group-hover:ring-[#0D9488] flex items-center justify-center transition">
                            @include('dashboard.partials.icon', ['name' => $qaIcon($qa['url']), 'class' => 'w-4 h-4'])
                        </span>
                        @if(!empty($qa['badge']))
                            <span class="px-1.5 py-0.5 rounded-md bg-[#0F172A] text-white text-[10px] font-bold tabular-nums">{{ $qa['badge'] }}</span>
                        @elseif($qa['mode'] === 'view')
                            <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-[10px] font-semibold text-slate-500">{{ __('shms.dash_view_tag') }}</span>
                        @elseif($qa['mode'] === 'approval')
                            <span class="px-1.5 py-0.5 rounded-md bg-amber-50 text-[10px] font-bold text-[#D97706]">{{ __('shms.dash_approve_tag') }}</span>
                        @endif
                    </div>
                    <span class="text-[11.5px] font-semibold text-slate-800 leading-tight line-clamp-2">{{ $qa['label'] }}</span>
                </a>
            @endforeach
        </div>
    @else
        <p class="text-xs text-slate-500 py-2">{{ __('shms.no_data') }}</p>
    @endif
</section>
