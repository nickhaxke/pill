{{-- Today's operational pulse (independently permission-gated counters) --}}
@if(!empty($pulse))
    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5 flex flex-col gap-3">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg bg-teal-50 text-[#0D9488] flex items-center justify-center">
                @include('dashboard.partials.icon', ['name' => 'chart', 'class' => 'w-4 h-4'])
            </span>
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.dash_today_pulse') }}</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach($pulse as $p)
                <a href="{{ $p['url'] }}" class="py-2.5 flex items-center justify-between gap-2 group">
                    <span class="text-xs text-slate-600 group-hover:text-[#0F172A] transition">{{ $p['label'] }}</span>
                    <span class="text-sm font-bold tabular-nums {{ $p['tone'] === 'amber' ? 'text-[#D97706]' : ($p['tone'] === 'teal' ? 'text-[#0F766E]' : 'text-[#0F172A]') }}">{{ $p['value'] }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endif
