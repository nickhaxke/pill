{{-- Centre Performance Matrix (independent column auth + active centre context switching + mobile cards) --}}
@if($matrix['show'])
    @php
        $cols = $matrix['cols'];
        $statusPill = fn (bool $ok, string $pendingTone = 'red') => $ok
            ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
            : ($pendingTone === 'amber' ? 'bg-amber-50 text-[#D97706] ring-amber-200' : ($pendingTone === 'slate' ? 'bg-slate-100 text-slate-600 ring-slate-200' : 'bg-red-50 text-[#DC2626] ring-red-200'));
    @endphp
    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-slate-100 text-[#0F172A] flex items-center justify-center">
                    @include('dashboard.partials.icon', ['name' => 'building', 'class' => 'w-5 h-5'])
                </span>
                <div>
                    <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.dash_centre_performance') }}</h2>
                </div>
            </div>
            <span class="px-2 py-1 rounded-lg bg-slate-50 ring-1 ring-slate-200 text-[11px] font-mono text-slate-500">{{ today()->format('d M Y') }}</span>
        </div>

        {{-- Desktop & tablet --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.dash_centre_performance') }}</caption>
                <thead class="text-slate-500 text-[10.5px] uppercase tracking-wider">
                    <tr class="border-b border-slate-100">
                        <th scope="col" class="px-5 py-3 font-semibold">{{ __('shms.centre') }}</th>
                        @if($cols['occupancy'])
                            <th scope="col" class="px-3 py-3 font-semibold">{{ __('shms.bed_occupancy') }}</th>
                        @endif
                        @if($cols['ops'])
                            <th scope="col" class="px-3 py-3 font-semibold text-center">{{ __('shms.am_roll') }}</th>
                            <th scope="col" class="px-3 py-3 font-semibold text-center">{{ __('shms.pm_roll') }}</th>
                            <th scope="col" class="px-3 py-3 font-semibold text-center">{{ __('shms.sessions_logged') }}</th>
                        @endif
                        @if($cols['meals'])
                            <th scope="col" class="px-3 py-3 font-semibold text-center">{{ __('shms.meals_logged') }}</th>
                        @endif
                        @if($cols['mar'])
                            <th scope="col" class="px-3 py-3 font-semibold text-center">{{ __('shms.mar_rounds') }}</th>
                        @endif
                        @if($cols['ops'])
                            <th scope="col" class="px-3 py-3 font-semibold text-center">{{ __('shms.handover') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold text-right"><span class="sr-only">{{ __('shms.actions') }}</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($matrix['rows'] as $row)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-lg bg-[#0F172A] text-white text-[10px] font-bold font-mono flex items-center justify-center">{{ \Illuminate\Support\Str::substr($row['centre']->code, -2) }}</span>
                                    @if($matrix['can_switch'])
                                        <form method="POST" action="{{ route('context.centre') }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="centre_id" value="{{ $row['centre']->id }}">
                                            <button type="submit" class="text-left cursor-pointer group">
                                                <span class="block font-semibold text-slate-900 group-hover:text-[#0D9488] transition">{{ $row['centre']->name }}</span>
                                                <span class="block font-mono text-[10.5px] text-slate-400">{{ $row['centre']->code }}</span>
                                            </button>
                                        </form>
                                    @else
                                        <div>
                                            <span class="block font-semibold text-slate-900">{{ $row['centre']->name }}</span>
                                            <span class="block font-mono text-[10.5px] text-slate-400">{{ $row['centre']->code }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            @if($cols['occupancy'])
                                <td class="px-3 py-3 min-w-[160px]">
                                    <div class="flex items-center justify-between text-[11px] mb-1">
                                        <span class="font-bold text-slate-800 tabular-nums">{{ $row['active_count'] }}/{{ $row['beds_count'] }}</span>
                                        <span class="font-semibold tabular-nums {{ $row['occupancy_pct'] >= 90 ? 'text-[#D97706]' : 'text-slate-500' }}">{{ $row['occupancy_pct'] }}%</span>
                                    </div>
                                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $row['occupancy_pct'] >= 90 ? 'bg-[#D97706]' : 'bg-[#0D9488]' }}" style="width: {{ min(100, $row['occupancy_pct']) }}%"></div>
                                    </div>
                                </td>
                            @endif

                            @if($cols['ops'])
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full ring-1 text-[10.5px] font-semibold {{ $statusPill($row['am_done']) }}">{{ $row['am_done'] ? __('shms.completed') : __('shms.pending') }}</span>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full ring-1 text-[10.5px] font-semibold {{ $statusPill($row['pm_done'], 'amber') }}">{{ $row['pm_done'] ? __('shms.completed') : __('shms.pending') }}</span>
                                </td>
                                <td class="px-3 py-3 text-center font-bold text-slate-700 tabular-nums">{{ $row['sessions_count'] }}</td>
                            @endif

                            @if($cols['meals'])
                                <td class="px-3 py-3 text-center font-bold text-slate-700 tabular-nums">{{ $row['meals_count'] }}/4</td>
                            @endif

                            @if($cols['mar'])
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full ring-1 text-[10.5px] font-semibold {{ $statusPill($row['mar_done']) }}">{{ $row['mar_done'] ? __('shms.completed') : __('shms.pending') }}</span>
                                </td>
                            @endif

                            @if($cols['ops'])
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full ring-1 text-[10.5px] font-semibold {{ $statusPill($row['handover_done'], 'slate') }}">{{ $row['handover_done'] ? __('shms.completed') : __('shms.pending') }}</span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('operations.roll-call', ['centre_id' => $row['centre']->id]) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold text-[#0D9488] hover:bg-teal-50 transition">
                                        {{ __('shms.nav_roll_call') }}
                                        @include('dashboard.partials.icon', ['name' => 'arrow-right', 'class' => 'w-3 h-3'])
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile per-centre cards --}}
        <div class="md:hidden p-3 space-y-2.5">
            @foreach($matrix['rows'] as $row)
                <div class="p-3.5 rounded-xl border border-slate-200/80 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-[#0F172A] truncate">{{ $row['centre']->name }}</div>
                            <div class="font-mono text-[10px] text-slate-400">{{ $row['centre']->code }}</div>
                        </div>
                        @if($matrix['can_switch'])
                            <form method="POST" action="{{ route('context.centre') }}" class="shrink-0">
                                @csrf
                                <input type="hidden" name="centre_id" value="{{ $row['centre']->id }}">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-[#0F172A] text-white text-[11px] font-semibold cursor-pointer">
                                    {{ __('shms.dash_switch_context') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    @if($cols['occupancy'])
                        <div>
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="text-slate-500">{{ __('shms.bed_occupancy') }}</span>
                                <span class="font-bold text-slate-800 tabular-nums">{{ $row['active_count'] }}/{{ $row['beds_count'] }} · {{ $row['occupancy_pct'] }}%</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $row['occupancy_pct'] >= 90 ? 'bg-[#D97706]' : 'bg-[#0D9488]' }}" style="width: {{ min(100, $row['occupancy_pct']) }}%"></div>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-1.5 text-[10.5px]">
                        @if($cols['ops'])
                            <span class="px-2 py-0.5 rounded-full ring-1 font-semibold {{ $statusPill($row['am_done']) }}">AM: {{ $row['am_done'] ? __('shms.completed') : __('shms.pending') }}</span>
                            <span class="px-2 py-0.5 rounded-full ring-1 font-semibold {{ $statusPill($row['pm_done'], 'amber') }}">PM: {{ $row['pm_done'] ? __('shms.completed') : __('shms.pending') }}</span>
                        @endif
                        @if($cols['meals'])
                            <span class="px-2 py-0.5 rounded-full ring-1 ring-slate-200 bg-slate-50 text-slate-700 font-semibold">{{ __('shms.nav_meals') }}: {{ $row['meals_count'] }}/4</span>
                        @endif
                        @if($cols['mar'])
                            <span class="px-2 py-0.5 rounded-full ring-1 font-semibold {{ $statusPill($row['mar_done']) }}">MAR: {{ $row['mar_done'] ? __('shms.completed') : __('shms.pending') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
