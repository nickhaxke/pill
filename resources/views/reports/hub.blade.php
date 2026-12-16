@extends('layouts.app')

@section('title', __('shms.nav_reports') . ' — SHMS')

@section('content')
@php $sw = app()->getLocale() === 'sw'; @endphp
<div class="max-w-7xl mx-auto space-y-5 pb-16 lg:pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#0B1F3A]">{{ __('shms.nav_reports') }}</h1>
        <div class="font-mono text-xs px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600">
            {{ count($catalogue) }} / 20 {{ $sw ? 'Ripoti' : 'Reports' }}
        </div>
    </div>

    {{-- Live Executive Snapshot KPIs --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-[#0B1F3A] text-white rounded-xl p-4">
            <div class="text-[11px] uppercase text-teal-300 font-semibold">{{ $sw ? 'Wateja Hai / Waliotoka Wema' : 'Active / Graduated Clients' }}</div>
            <div class="text-2xl font-extrabold font-mono mt-1">{{ $dceaStats['active_residents'] }} <span class="text-sm font-normal text-slate-300">/ {{ $dceaStats['graduated'] }} grad</span></div>
            <div class="text-[11px] text-slate-300 mt-0.5">Total Admitted: {{ $dceaStats['total_admissions'] }} (M:{{ $dceaStats['male_count'] }} F:{{ $dceaStats['female_count'] }})</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ $sw ? 'Makusanyo ya Ada vs Deni' : 'Fee Collections vs Arrears' }}</div>
            <div class="text-xl font-extrabold font-mono text-emerald-700 mt-1"><span class="text-xs">TZS</span> {{ number_format($totalCollected) }}</div>
            <div class="text-xs font-mono text-red-600 mt-0.5">Arrears: TZS {{ number_format($arrearsBalance) }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ $sw ? 'Thamani ya Stoo (4 Stores)' : 'Total Stock Valuation' }}</div>
            <div class="text-xl font-extrabold font-mono text-[#0B1F3A] mt-1"><span class="text-xs">TZS</span> {{ number_format($totalStockValue) }}</div>
            <div class="text-xs text-amber-700 font-semibold mt-0.5">{{ $lowStockCount }} low stock alert(s)</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ $sw ? 'Matumizi & Marejesho' : 'Disbursed vs Retired Cash' }}</div>
            <div class="text-xl font-extrabold font-mono text-[#0B1F3A] mt-1"><span class="text-xs">TZS</span> {{ number_format($totalDisbursed) }}</div>
            <div class="text-xs font-mono text-[#0F766E] mt-0.5">Retired Verified: TZS {{ number_format($totalRetiredSpent) }}</div>
        </div>
    </div>

    {{-- Quick RPT-01 Guardian Report Launcher --}}
    @if(auth()->user()->roleEnum()->canDispatchParentReports() && $clients->isNotEmpty())
        <form onsubmit="event.preventDefault(); window.location.href = '{{ url('/reports/parent') }}/' + this.client_id.value;" class="bg-teal-50 border border-teal-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="font-bold text-[#0B1F3A] text-sm">RPT-01: {{ $sw ? 'Fungua Ripoti ya Maendeleo ya Mteja kwa Mzazi (Faili Moja)' : 'Quick-Launch RPT-01 Unified Parent Progress Report' }}</div>
                <div class="text-xs text-slate-600">{{ $sw ? 'Chagua mteja yeyote kutoa ripoti kamili bila taarifa za siri za saikolojia.' : 'Includes attendance, facilitators, milestones, fee balance & parent-safe medical/therapy summaries.' }}</div>
            </div>
            <div class="flex flex-wrap sm:flex-nowrap gap-2 items-center w-full sm:w-auto">
                <select name="client_id" class="flex-1 min-w-0 w-full sm:w-auto rounded-lg border border-teal-300 bg-white px-3 py-2 text-xs font-medium">
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->client_code }} — {{ $c->full_name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer shrink-0">Open RPT-01 &rarr;</button>
            </div>
        </form>
    @endif

    {{-- Grouped 20-Report Catalogue --}}
    @php $grouped = collect($catalogue)->groupBy('cat'); @endphp
    <div class="grid md:grid-cols-2 gap-5 items-start">
        @foreach($grouped as $category => $items)
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-3">
                <h2 class="font-bold text-[#0B1F3A] text-sm uppercase tracking-wide border-b border-slate-100 pb-2">{{ $category }}</h2>
                <div class="space-y-2.5">
                    @foreach($items as $item)
                        @php $viewUrl = $item['url'] ?? route('reports.show', $item['code']); @endphp
                        <div class="p-3 rounded-lg border border-slate-200 hover:border-teal-300 bg-slate-50/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[11px] font-extrabold px-2 py-0.5 rounded bg-[#0B1F3A] text-white whitespace-nowrap shrink-0">{{ $item['code'] }}</span>
                                    <span class="font-semibold text-xs sm:text-sm text-[#0B1F3A] leading-snug">{{ $item['title'] }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ $viewUrl }}" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold">
                                    {{ $sw ? 'Fungua' : 'View' }}
                                </a>
                                @if(!empty($item['csv']))
                                    <a href="{{ route('reports.csv', $item['code']) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-mono font-bold">
                                        CSV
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
