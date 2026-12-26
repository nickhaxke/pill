{{-- Smart Hero Header: greeting, scope, today's status and primary CTAs --}}
@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? __('shms.dash_greet_morning') : ($hour < 17 ? __('shms.dash_greet_afternoon') : __('shms.dash_greet_evening'));
    $attentionTotal = array_sum(array_column($attentionItems, 'count')) + $personalOverdueAdvances->count();
    $scopeLabel = $activeCentre
        ? $activeCentre->name
        : ($canSwitchCentres ? __('shms.all_centres') . ' (' . $accessibleCentresCount . ')' : $user->roleLabel());
@endphp
<section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0F172A] via-[#132a3a] to-[#134E4A] text-white px-5 py-5 sm:px-7 sm:py-6 shadow-sm">
    {{-- Decorative soft glows --}}
    <div class="pointer-events-none absolute -top-16 -right-10 w-64 h-64 rounded-full bg-[#0D9488]/25 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-20 left-1/3 w-72 h-40 rounded-full bg-teal-300/10 blur-3xl" aria-hidden="true"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-medium text-teal-100/80">
                @php $isClinicalOnlyHero = ($clinical['show_any'] ?? false) && !($finance['show_billing'] ?? false); @endphp
                <span class="uppercase tracking-[0.14em]">{{ $isClinicalOnlyHero ? 'Clinical Overview' : ($activeCentre ? __('shms.dash_centre_overview') : ($canSwitchCentres ? __('shms.dash_exec_overview') : __('shms.dash_centre_overview'))) }}</span>
                <span aria-hidden="true" class="opacity-50">&bull;</span>
                <span class="font-mono">{{ now()->format('D, d M Y') }}</span>
            </div>

            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight leading-tight">
                {{ $greeting }}, <span class="text-teal-200">{{ $user->name }}</span>
            </h1>

            <p class="text-xs sm:text-[13px] text-slate-300 truncate">{{ $institutionName }}</p>

            <div class="flex flex-wrap items-center gap-2 pt-1">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 ring-1 ring-white/15 text-[11px] font-semibold">
                    @include('dashboard.partials.icon', ['name' => 'building', 'class' => 'w-3.5 h-3.5 text-teal-200'])
                    {{ __('shms.dash_scope_label') }}: {{ $scopeLabel }}
                </span>
                @if(count($allRoleSlugs) > 1)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 ring-1 ring-white/15 text-[11px] font-semibold">
                        @include('dashboard.partials.icon', ['name' => 'shield', 'class' => 'w-3.5 h-3.5 text-teal-200'])
                        {{ count($allRoleSlugs) }} {{ __('shms.roles') }}
                    </span>
                @endif

                @if($attentionTotal > 0)
                    <a href="#management-attention" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-400/15 ring-1 ring-amber-300/40 text-amber-200 text-[11px] font-bold hover:bg-amber-400/25 transition">
                        <span class="relative flex w-2 h-2"><span class="absolute inline-flex h-full w-full rounded-full bg-amber-300 opacity-60 animate-ping"></span><span class="relative inline-flex w-2 h-2 rounded-full bg-amber-300"></span></span>
                        {{ $attentionTotal }} {{ __('shms.dash_items_need_attention') }}
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-400/15 ring-1 ring-emerald-300/40 text-emerald-200 text-[11px] font-bold">
                        @include('dashboard.partials.icon', ['name' => 'check', 'class' => 'w-3.5 h-3.5'])
                        {{ __('shms.dash_all_clear') }}
                    </span>
                @endif

                @if($activeCentre && $canSwitchCentres)
                    <form method="POST" action="{{ route('context.centre') }}" class="inline">
                        @csrf
                        <input type="hidden" name="centre_id" value="all">
                        <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white text-[#0F172A] text-[11px] font-bold hover:bg-teal-50 cursor-pointer transition">
                            &larr; {{ __('shms.dash_return_all_centres') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if(!empty($headerCtas))
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @foreach($headerCtas as $cta)
                    <a href="{{ $cta['url'] }}"
                       class="px-4 py-2 min-h-[40px] inline-flex items-center gap-1.5 rounded-xl text-xs font-bold transition {{ $cta['primary'] ? 'bg-[#0D9488] hover:bg-teal-500 text-white shadow-lg shadow-teal-900/30' : 'bg-white/10 hover:bg-white/20 ring-1 ring-white/20 text-white' }}">
                        {{ $cta['label'] }}
                        @include('dashboard.partials.icon', ['name' => 'arrow-right', 'class' => 'w-3.5 h-3.5'])
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
