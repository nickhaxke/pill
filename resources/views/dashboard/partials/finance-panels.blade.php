{{-- Financial Overview (F1-F2 permission-gated; institutional Marejesho F5 hidden) --}}
@if($finance['show_billing'])
    @php
        $aging = $finance['aging'];
        $agingTotal = max(1, $aging['d0_30'] + $aging['d31_60'] + $aging['d60_plus']);
        $buckets = [
            ['label' => __('shms.dash_aging_0_30'), 'value' => $aging['d0_30'], 'dot' => 'bg-[#0D9488]'],
            ['label' => __('shms.dash_aging_31_60'), 'value' => $aging['d31_60'], 'dot' => 'bg-[#D97706]'],
            ['label' => __('shms.dash_aging_60_plus'), 'value' => $aging['d60_plus'], 'dot' => 'bg-[#DC2626]'],
        ];
        $finTiles = [
            ['label' => __('shms.dash_open_shifts'), 'value' => $finance['open_shifts_count'], 'warn' => false],
            ['label' => __('shms.dash_unverified_shifts'), 'value' => $finance['unverified_shifts_count'], 'warn' => $finance['unverified_shifts_count'] > 0],
            ['label' => __('shms.dash_pending_adj'), 'value' => $finance['pending_adjustments_count'], 'warn' => $finance['pending_adjustments_count'] > 0],
        ];
    @endphp
    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100 flex items-center justify-center">
                    @include('dashboard.partials.icon', ['name' => 'banknotes', 'class' => 'w-5 h-5'])
                </span>
                <div>
                    <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.dash_financial_overview') }}</h2>
                </div>
            </div>
            <a href="{{ route('cashier.dashboard') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-[#0D9488] hover:bg-teal-50 shrink-0 transition">
                {{ __('shms.cash_dashboard_title') }}
                @include('dashboard.partials.icon', ['name' => 'arrow-right', 'class' => 'w-3 h-3'])
            </a>
        </div>

        <div class="p-4 sm:p-5 space-y-5">
            <div class="space-y-3">
                <div class="flex items-end justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('shms.arrears') }}</div>
                        <div class="text-2xl font-extrabold text-[#0F172A] tabular-nums tracking-tight">{{ $currency }} {{ number_format($finance['arrears_balance']) }}</div>
                    </div>
                    <span class="text-[11px] font-semibold text-slate-500">{{ $finance['overdue_invoices_count'] }} {{ __('shms.dash_overdue_invoices') }}</span>
                </div>
                <div class="h-3 w-full rounded-full bg-slate-100 overflow-hidden flex gap-0.5">
                    @foreach($buckets as $b)
                        @if($b['value'] > 0)
                            <div class="h-full {{ $b['dot'] }} first:rounded-l-full last:rounded-r-full" style="width: {{ round(($b['value'] / $agingTotal) * 100, 1) }}%"></div>
                        @endif
                    @endforeach
                </div>
                <div class="grid grid-cols-3 gap-2 text-[11px]">
                    @foreach($buckets as $b)
                        <div>
                            <div class="flex items-center gap-1.5 text-slate-500"><span class="w-2 h-2 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}</div>
                            <div class="mt-0.5 font-bold text-slate-800 tabular-nums truncate">{{ $currency }} {{ number_format($b['value']) }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3 pt-4 border-t border-slate-100">
                @foreach($finTiles as $t)
                    <a href="{{ route('cashier.shifts.index') }}" class="p-3 rounded-xl bg-slate-50 hover:bg-teal-50/60 ring-1 ring-slate-200/70 hover:ring-[#0D9488]/40 transition">
                        <div class="text-[10.5px] font-semibold text-slate-500 leading-tight">{{ $t['label'] }}</div>
                        <div class="mt-1 text-lg font-extrabold tabular-nums {{ $t['warn'] ? 'text-[#D97706]' : 'text-[#0F172A]' }}">{{ $t['value'] }}</div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
