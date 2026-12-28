{{-- Stage 1 Pure-SVG Visual Analytics Grid (Strictly Permission-Gated & Centre-Scoped; Zero PHI) --}}
@php
    $chartsData = $charts ?? [];
    $hasOccupancy = !empty($chartsData['occupancy']);
    $hasRevenue = !empty($chartsData['revenue_trend']);
    $hasAdmissions = !empty($chartsData['admissions_trend']);
    $hasOps = !empty($chartsData['ops_compliance']);
    $specialist = $chartsData['specialist'] ?? null;
    $hasAnyChart = $hasOccupancy || $hasRevenue || $hasAdmissions || $hasOps || !empty($specialist);
@endphp

@if($hasAnyChart)
    <section aria-label="Operational Analytics" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Chart #1: Centre Bed Occupancy Horizontal Bars --}}
        @if($hasOccupancy)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ __('shms.dash_chart_occupancy') }}</h2>
                    <span class="text-[11px] font-mono text-slate-400">{{ count($chartsData['occupancy']) }} {{ __('shms.active_centres') }}</span>
                </div>
                <x-charts.bar-group :items="$chartsData['occupancy']" mode="horizontal" />
            </div>
        @endif

        {{-- Chart #2: 6-Month Collections vs Arrears Trend --}}
        @if($hasRevenue)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ __('shms.dash_chart_revenue_trend') }}</h2>
                    <a href="{{ route('cashier.dashboard') }}" class="text-[11px] font-semibold text-[#0D9488] hover:underline">{{ __('shms.cash_dashboard_title') }} &rarr;</a>
                </div>
                <x-charts.trend
                    :labels="$chartsData['revenue_trend']['labels']"
                    :primary="$chartsData['revenue_trend']['collections']"
                    :secondary="$chartsData['revenue_trend']['unpaid']"
                    :primaryLabel="__('shms.dash_collections')"
                    :secondaryLabel="__('shms.dash_unpaid_billed')"
                    primaryColor="#0D9488"
                    secondaryColor="#D97706"
                    :currency="$currency"
                />
            </div>
        @endif

        {{-- Chart #4: 6-Month Admissions vs Discharges Paired Bars --}}
        @if($hasAdmissions)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ __('shms.dash_chart_admissions_trend') }}</h2>
                    <span class="text-[11px] font-mono text-slate-400">6M</span>
                </div>
                <x-charts.bar-group
                    :items="$chartsData['admissions_trend']"
                    mode="vertical"
                    :seriesALabel="__('shms.dash_admitted')"
                    :seriesBLabel="__('shms.dash_graduated')"
                    seriesAColor="#0D9488"
                    seriesBColor="#0F172A"
                />
            </div>
        @endif

        {{-- Chart #5: 7-Day Daily Ops Compliance Spark-Bars --}}
        @if($hasOps)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ __('shms.dash_chart_ops_compliance') }}</h2>
                    <a href="{{ route('operations.hub') }}" class="text-[11px] font-semibold text-[#0D9488] hover:underline">{{ __('shms.nav_domain_operations') }} &rarr;</a>
                </div>
                <x-charts.bar-group :items="$chartsData['ops_compliance']" mode="vertical" unit="%" />
            </div>
        @endif

        {{-- Role-Specific Specialist Chart (when Centre Matrix is hidden) --}}
        @if(!empty($specialist))
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-4 sm:p-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A] mb-3">{{ $specialist['title'] }}</h2>
                @if($specialist['type'] === 'cook_portions')
                    <x-charts.bar-group :items="$specialist['items']" mode="vertical" />
                @elseif(in_array($specialist['type'], ['mar_donut', 'itp_donut'], true))
                    <x-charts.donut
                        :value="$specialist['done']"
                        :total="$specialist['total']"
                        :centerLabel="$specialist['type'] === 'mar_donut' ? 'MAR' : 'ITP'"
                        tone="teal"
                    />
                @endif
            </div>
        @endif
    </section>
@endif
