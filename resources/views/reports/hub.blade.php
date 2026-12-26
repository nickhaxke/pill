@extends('layouts.app')

@section('title', __('shms.nav_reports') . ' — SHMS')

@section('content')
@php
    $categoryLabels = [
        '1. Client & Guardian' => __('shms.report_cat_1'),
        '2. Daily Centre Operations' => __('shms.report_cat_2'),
        '3. Clinical & Psychosocial' => __('shms.report_cat_3'),
        '4. Client Billing & Revenue' => __('shms.report_cat_4'),
        '5. Kitchen, Stock & Marejesho' => __('shms.report_cat_5'),
        '6. Executive & DCEA Statutory' => __('shms.report_cat_6'),
    ];
    $catKeys = array_keys($categoryLabels);
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-16 lg:pb-6">
    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_reports') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.reports_subtitle') }}</p>
        </div>
        <div class="font-mono text-xs px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600">
            @if($canViewExecutiveReport ?? false)
                {{ __('shms.reports_count', ['shown' => count($catalogue), 'total' => 20]) }}
            @else
                {{ count($catalogue) }} {{ app()->getLocale() === 'sw' ? 'Ripoti Zako' : 'Authorized Reports' }}
            @endif
        </div>
    </div>

    {{-- Consistent Snapshot KPIs (Permission-Scoped) --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center gap-1.5 text-[11px] uppercase text-slate-500 font-semibold">
                <span class="w-2 h-2 rounded-full bg-[#0D9488]" aria-hidden="true"></span>
                @if($canViewExecutiveReport ?? false)
                    {{ __('shms.report_title_RPT_20') }}
                @else
                    {{ __('shms.status_active') }} Residents
                @endif
            </div>
            <div class="text-2xl font-extrabold font-mono text-slate-900 mt-1">
                {{ $dceaStats['active_residents'] }}
                @if(($canViewExecutiveReport ?? false) && $dceaStats['graduated'] > 0)
                    <span class="text-sm font-normal text-slate-400">· {{ $dceaStats['graduated'] }} graduated</span>
                @endif
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">
                {{ __('shms.report_dcea_admissions') }}: {{ $dceaStats['total_admissions'] }}
                ({{ __('shms.male') }}: {{ $dceaStats['male_count'] }} · {{ __('shms.female') }}: {{ $dceaStats['female_count'] }})
            </div>
        </div>
        @if($canManageBilling ?? false)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center gap-1.5 text-[11px] uppercase text-slate-500 font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ __('shms.doc_total_paid') }}
            </div>
            <div class="text-xl font-extrabold font-mono text-emerald-700 mt-1"><span class="text-xs">TZS</span> {{ number_format($totalCollected) }}</div>
            <div class="text-xs font-mono text-red-600 mt-0.5">{{ __('shms.doc_balance_due') }}: TZS {{ number_format($arrearsBalance) }}</div>
        </div>
        @endif
        @if($canAccessInventory ?? false)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center gap-1.5 text-[11px] uppercase text-slate-500 font-semibold">
                <span class="w-2 h-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                {{ __('shms.col_valuation') }}
            </div>
            <div class="text-xl font-extrabold font-mono text-slate-900 mt-1"><span class="text-xs">TZS</span> {{ number_format($totalStockValue) }}</div>
            <div class="text-xs text-amber-700 font-semibold mt-0.5">{{ __('shms.low_stock_count', ['count' => $lowStockCount]) }}</div>
        </div>
        @endif
        @if($canManageBilling ?? false)
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center gap-1.5 text-[11px] uppercase text-slate-500 font-semibold">
                <span class="w-2 h-2 rounded-full bg-sky-500" aria-hidden="true"></span>
                {{ __('shms.doc_receipts_history') }}
            </div>
            <div class="text-xl font-extrabold font-mono text-slate-900 mt-1"><span class="text-xs">TZS</span> {{ number_format($totalDisbursed) }}</div>
            <div class="text-xs font-mono text-teal-700 mt-0.5">{{ __('shms.col_actual_spent') }}: TZS {{ number_format($totalRetiredSpent) }}</div>
        </div>
        @endif
    </div>

    {{-- Compact RPT-01 Parent Report Launcher --}}
    @if(($canDispatchParentReports ?? false) && $clients->isNotEmpty())
        <form onsubmit="event.preventDefault(); window.location.href = '{{ url('/reports/parent') }}/' + this.client_id.value;"
              class="bg-teal-50 border border-teal-200 rounded-xl p-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="font-bold text-[#0B1F3A] text-xs">{{ __('shms.report_quick_parent_title') }}</div>
                <div class="text-[11px] text-slate-600">{{ __('shms.report_quick_parent_desc') }}</div>
            </div>
            <div class="flex flex-wrap sm:flex-nowrap gap-2 items-center w-full sm:w-auto">
                <label for="quickParentClient" class="sr-only">{{ __('shms.client') }}</label>
                <select id="quickParentClient" name="client_id" class="flex-1 min-w-0 w-full sm:w-auto rounded-lg border border-teal-300 bg-white px-3 py-1.5 min-h-[36px] text-xs font-medium">
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->client_code }} — {{ $c->full_name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer shrink-0">
                    {{ __('shms.report_open_rpt01') }} &rarr;
                </button>
            </div>
        </form>
    @endif

    {{-- Search & Category Filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center gap-2">
        <div class="relative flex-1 min-w-[220px]">
            <label for="reportSearch" class="sr-only">{{ __('shms.reports_search_placeholder') }}</label>
            <input id="reportSearch" type="search" placeholder="{{ __('shms.reports_search_placeholder') }}"
                   class="w-full rounded-lg border border-slate-300 bg-slate-50 focus:bg-white px-3 py-1.5 min-h-[36px] text-xs focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
        </div>
        <div>
            <label for="reportCategoryFilter" class="sr-only">{{ __('shms.report_category_all') }}</label>
            <select id="reportCategoryFilter"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 min-h-[36px] text-xs font-semibold text-slate-700">
                <option value="">{{ __('shms.report_category_all') }}</option>
                @foreach($categoryLabels as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div id="reportRecentWrap" class="hidden w-full flex flex-wrap items-center gap-1.5 pt-1 border-t border-slate-100">
            <span class="text-[11px] font-semibold text-slate-500">{{ __('shms.report_recent') }}:</span>
            <div id="reportRecentList" class="flex flex-wrap gap-1.5"></div>
        </div>
        <p id="reportSearchEmpty" class="hidden w-full text-center py-3 text-xs text-slate-500">{{ __('shms.reports_no_match') }}</p>
    </div>

    {{-- Grouped 20-Report Catalogue --}}
    @php $grouped = collect($catalogue)->groupBy('cat'); @endphp
    <div class="grid md:grid-cols-2 gap-4 items-start" id="reportCatalogue">
        @foreach($grouped as $category => $items)
            @php
                $categoryLabel = $categoryLabels[$category] ?? $category;
                $catIndex = array_search($category, $catKeys, true);
                $isLastOdd = $loop->last && $grouped->count() % 2 === 1;
            @endphp
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs space-y-2.5 {{ $isLastOdd ? 'md:col-span-2' : '' }}"
                 data-report-group data-report-category="{{ $category }}">
                <h2 class="font-bold text-slate-900 text-xs uppercase tracking-wide border-b border-slate-100 pb-2">{{ $categoryLabel }}</h2>
                <div class="space-y-2 {{ $isLastOdd ? 'md:grid md:grid-cols-2 md:gap-2 md:space-y-0' : '' }}">
                    @foreach($items as $item)
                        @php
                            $titleKey = 'shms.report_title_' . str_replace('-', '_', $item['code']);
                            $title = __($titleKey);
                            $viewUrl = $item['url'] ?? route('reports.show', $item['code']);
                            $isInteractive = $item['code'] === 'RPT-01';
                            $csvEmpty = ($csvCounts[$item['code']] ?? 1) === 0;
                        @endphp
                        <div class="p-3 rounded-lg border border-slate-200 hover:border-teal-300 bg-slate-50/60 flex items-center justify-between gap-3"
                             data-report-card
                             data-report-code="{{ $item['code'] }}"
                             data-report-category="{{ $category }}"
                             data-report-search="{{ strtolower($item['code'] . ' ' . $title . ' ' . $categoryLabel) }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-mono text-[11px] font-extrabold px-2 py-0.5 rounded bg-[#0B1F3A] text-white whitespace-nowrap shrink-0">{{ $item['code'] }}</span>
                                    <span class="font-semibold text-xs text-slate-900 leading-snug">{{ $title }}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1 mt-1.5">
                                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-white border border-slate-200 text-slate-600">
                                        {{ $isInteractive ? __('shms.report_type_interactive') : __('shms.report_type_print') }}
                                    </span>
                                    @if(!empty($item['csv']))
                                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700">{{ __('shms.report_type_csv') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ $viewUrl }}" data-report-open="{{ $item['code'] }}"
                                   class="px-3 py-1.5 min-h-[32px] inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-teal-50 hover:border-teal-300 text-[#0B1F3A] text-xs font-bold">
                                    {{ __('shms.report_open') }}
                                </a>
                                @if(!empty($item['csv']))
                                    <a href="{{ route('reports.csv', $item['code']) }}"
                                       data-csv-link data-csv-empty="{{ $csvEmpty ? '1' : '0' }}"
                                       class="px-2.5 py-1.5 min-h-[32px] inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-[11px] font-mono font-bold"
                                       title="{{ __('shms.report_export_csv') }}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                                        <span data-csv-label>CSV</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const search = document.getElementById('reportSearch');
    const catFilter = document.getElementById('reportCategoryFilter');
    const cards = Array.from(document.querySelectorAll('[data-report-card]'));
    const groups = Array.from(document.querySelectorAll('[data-report-group]'));
    const empty = document.getElementById('reportSearchEmpty');

    function applyReportFilters() {
        const q = (search?.value || '').trim().toLowerCase();
        const cat = catFilter?.value || '';
        let visible = 0;
        cards.forEach(card => {
            const matchQ = !q || (card.dataset.reportSearch || '').includes(q);
            const matchCat = !cat || card.dataset.reportCategory === cat;
            const show = matchQ && matchCat;
            card.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        groups.forEach(group => {
            const any = Array.from(group.querySelectorAll('[data-report-card]')).some(c => !c.classList.contains('hidden'));
            const matchGroupCat = !cat || group.dataset.reportCategory === cat;
            group.classList.toggle('hidden', !(any && matchGroupCat));
        });
        if (empty) empty.classList.toggle('hidden', visible > 0);
    }
    search?.addEventListener('input', applyReportFilters);
    catFilter?.addEventListener('change', applyReportFilters);

    // Recent reports (localStorage key deliberately not prefixed with shms.)
    const recentWrap = document.getElementById('reportRecentWrap');
    const recentList = document.getElementById('reportRecentList');
    const titles = {};
    cards.forEach(c => titles[c.dataset.reportCode] = c.querySelector('span.font-semibold')?.textContent || c.dataset.reportCode);
    const readRecent = () => {
        try { return JSON.parse(localStorage.getItem('report-recent-codes') || '[]').filter(Boolean).slice(0, 5); }
        catch (e) { return []; }
    };
    const renderRecent = () => {
        if (!recentWrap || !recentList) return;
        const recent = readRecent();
        recentList.innerHTML = '';
        if (!recent.length) { recentWrap.classList.add('hidden'); return; }
        recentWrap.classList.remove('hidden');
        recent.forEach(code => {
            const card = cards.find(c => c.dataset.reportCode === code);
            if (!card) return;
            const a = document.createElement('a');
            a.href = card.querySelector('[data-report-open]')?.href || '#';
            a.className = 'px-2 py-0.5 rounded bg-slate-100 hover:bg-teal-50 border border-slate-200 text-[11px] font-mono font-semibold text-slate-700';
            a.textContent = code;
            a.title = titles[code] || code;
            recentList.appendChild(a);
        });
    };
    cards.forEach(card => {
        card.querySelector('[data-report-open]')?.addEventListener('click', () => {
            const code = card.dataset.reportCode;
            const recent = readRecent().filter(c => c !== code);
            recent.unshift(code);
            try { localStorage.setItem('report-recent-codes', JSON.stringify(recent.slice(0, 5))); } catch (e) {}
        });
    });
    renderRecent();

    // CSV export with empty-confirmation + loading state
    document.querySelectorAll('[data-csv-link]').forEach(link => {
        link.addEventListener('click', e => {
            e.preventDefault();
            const href = link.href;
            const start = () => {
                link.classList.add('opacity-60', 'pointer-events-none');
                const label = link.querySelector('[data-csv-label]');
                if (label) label.textContent = @json(__('shms.report_csv_loading'));
                window.location.href = href;
            };
            if (link.dataset.csvEmpty === '1') {
                shmsConfirmAction({
                    title: @json(__('shms.report_csv_empty_title')),
                    message: @json(__('shms.report_csv_empty_message')),
                    confirmLabel: @json(__('shms.report_export_csv')),
                }, start);
            } else {
                start();
            }
        });
    });
})();
</script>
@endpush
