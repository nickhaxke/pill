{{-- Smart KPI Cards (max 4; zero fake filler for narrow roles) --}}
@if(!empty($kpiCards))
    @php
        $gridCols = match (count($kpiCards)) {
            1 => 'grid-cols-1 sm:max-w-sm',
            2 => 'grid-cols-1 sm:grid-cols-2',
            3 => 'grid-cols-3 sm:grid-cols-3',  // Fixed: 3 KPIs use 3 columns, no empty 4th
            default => 'grid-cols-2 lg:grid-cols-4',
        };
        $kpiIcons = [
            'active_residents' => 'users',
            'collections' => 'banknotes',
            'arrears' => 'scale',
            'pending_approvals' => 'check-badge',
            'doctor_opd' => 'heart',
            'mar_today' => 'beaker',
            'active_high_risk' => 'alert',
            'itp_completion' => 'clipboard',
            'opd_queue' => 'user-plus',
            'meals_today' => 'fire',
            'low_stock' => 'cube',
            'expiring_stock' => 'clock',
            'active_staff' => 'briefcase',
            'pending_leave' => 'clock',
            'aftercare_due' => 'refresh',
            'sessions_week' => 'chat',
            'pending_finance_queue' => 'banknotes',
            'pending_requests' => 'document',
        ];
    @endphp
    <section aria-label="Key Performance Indicators" class="grid {{ $gridCols }} gap-3 sm:gap-4">
        @foreach($kpiCards as $card)
            @php
                $tone = $card['tone'] ?? 'teal';
                $iconTile = match ($tone) {
                    'red' => 'bg-red-50 text-[#DC2626] ring-red-100',
                    'amber' => 'bg-amber-50 text-[#D97706] ring-amber-100',
                    'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
                    default => 'bg-teal-50 text-[#0D9488] ring-teal-100',
                };
                $barTone = match ($tone) {
                    'red' => 'bg-[#DC2626]',
                    'amber' => 'bg-[#D97706]',
                    'emerald' => 'bg-emerald-500',
                    default => 'bg-[#0D9488]',
                };
                $tag = !empty($card['url']) ? 'a' : 'div';
            @endphp

            <{{ $tag }} @if(!empty($card['url'])) href="{{ $card['url'] }}" @endif
                class="group relative bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 flex flex-col gap-3 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition duration-200 {{ $tag === 'a' ? 'hover:-translate-y-0.5 hover:shadow-md hover:border-[#0D9488]/40' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <span class="w-10 h-10 rounded-xl ring-1 {{ $iconTile }} flex items-center justify-center shrink-0">
                        @include('dashboard.partials.icon', ['name' => $kpiIcons[$card['key']] ?? 'chart', 'class' => 'w-5 h-5'])
                    </span>

                    @if(!empty($card['sparkline']) && count($card['sparkline']) > 1)
                        @php
                            $pts = $card['sparkline'];
                            $maxVal = max(1, (float) max(array_column($pts, 'amount')));
                            $stepX = 72 / max(1, count($pts) - 1);
                            $coords = [];
                            foreach ($pts as $idx => $p) {
                                $coords[] = round($idx * $stepX, 1) . ',' . round(26 - (($p['amount'] / $maxVal) * 22), 1);
                            }
                            $line = implode(' ', $coords);
                            $area = '0,28 ' . $line . ' 72,28';
                        @endphp
                        <svg class="w-[72px] h-7 text-[#0D9488]" viewBox="0 0 72 28" fill="none" aria-hidden="true">
                            <polygon points="{{ $area }}" fill="currentColor" opacity="0.10"/>
                            <polyline points="{{ $line }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    @elseif($tag === 'a')
                        <span class="text-slate-300 group-hover:text-[#0D9488] transition" aria-hidden="true">
                            @include('dashboard.partials.icon', ['name' => 'arrow-right', 'class' => 'w-4 h-4'])
                        </span>
                    @endif
                </div>

                <div class="min-w-0">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ $card['label'] }}</div>
                    <div class="mt-1 text-xl sm:text-2xl font-extrabold text-[#0F172A] tabular-nums tracking-tight truncate">{{ $card['value'] }}</div>
                </div>

                @if(isset($card['progress']))
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden" role="progressbar" aria-valuenow="{{ $card['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full {{ $barTone }}" style="width: {{ min(100, max(0, (int) $card['progress'])) }}%"></div>
                    </div>
                @endif

                @if(!empty($card['sub']))
                    <div class="text-[11.5px] text-slate-500 truncate -mt-1">{{ $card['sub'] }}</div>
                @endif
            </{{ $tag }}>
        @endforeach
    </section>
@endif
