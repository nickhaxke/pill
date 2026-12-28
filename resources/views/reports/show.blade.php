@extends('layouts.app')

@section('title', __('shms.report_title_' . str_replace('-', '_', $code)) . ' (' . $code . ') — SHMS')

@section('content')
@php
    $reportTitle = __('shms.report_title_' . str_replace('-', '_', $code));
    $isCsv = in_array($code, ['RPT-12', 'RPT-16', 'RPT-19', 'RPT-20'], true);
    $reference = 'SHMS-' . $code . '-' . now()->format('Ymd-His') . '-' . auth()->id();
    $selectedCentre = !empty($filters['centre_id']) ? $centres->firstWhere('id', $filters['centre_id']) : null;
    $centreLabel = $selectedCentre?->name ?? __('shms.report_all_centres');
    $periodLabel = ($filters['date_from'] || $filters['date_to'])
        ? (($filters['date_from'] ? \Illuminate\Support\Carbon::parse($filters['date_from'])->format('d M Y') : '…') . ' → ' . ($filters['date_to'] ? \Illuminate\Support\Carbon::parse($filters['date_to'])->format('d M Y') : '…'))
        : now()->format('d M Y');
    $statusLabel = function ($status) {
        $key = 'shms.status_' . $status;
        return \Illuminate\Support\Facades\Lang::has($key) ? __($key) : ucfirst(str_replace('_', ' ', (string) $status));
    };
@endphp
<style>
.print-only { display: none; }
@media print {
    @page {
        size: A4;
        margin: 14mm 12mm 20mm;
        @bottom-center {
            content: "{{ __('shms.report_page') }} " counter(page) " {{ __('shms.report_of') }} " counter(pages);
            font-size: 9px;
        }
    }
    .print-only { display: block !important; }
    .no-print { display: none !important; }
    body { background: #fff !important; }
    .report-page { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
    .report-table thead { display: table-header-group; }
    .report-table tr { break-inside: avoid; }
    a { text-decoration: none !important; color: inherit !important; }
}
</style>

<div class="max-w-6xl mx-auto space-y-4 pb-16 lg:pb-6">
    <div class="no-print flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('reports.hub') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0F172A] hover:underline min-h-[36px]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            {{ __('shms.nav_reports') }}
        </a>
        <div class="flex items-center gap-2">
            @if($isCsv)
                <a href="{{ route('reports.csv', $code) }}"
                   data-csv-link data-csv-empty="{{ $csvCount === 0 ? '1' : '0' }}"
                   class="px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                    <span data-csv-label>{{ __('shms.report_export_csv') }}</span>
                </a>
            @endif
            <button type="button" onclick="window.print()" class="px-3.5 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg bg-[#0F172A] text-white text-xs font-bold cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                {{ __('shms.report_print_a4') }}
            </button>
        </div>
    </div>

    {{-- Report Filters --}}
    <form method="GET" action="{{ route('reports.show', $code) }}" class="no-print bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-end gap-2 text-xs">
        <div>
            <label for="reportFilterCentre" class="block font-semibold text-slate-600 mb-1">{{ __('shms.report_centre') }}</label>
            <select id="reportFilterCentre" name="centre_id" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 min-h-[36px] text-xs">
                <option value="">{{ __('shms.report_all_centres') }}</option>
                @foreach($centres as $c)
                    <option value="{{ $c->id }}" @selected((int) ($filters['centre_id'] ?? 0) === (int) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="reportFilterFrom" class="block font-semibold text-slate-600 mb-1">{{ __('shms.date_from') }}</label>
            <input id="reportFilterFrom" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 min-h-[36px] font-mono text-xs">
        </div>
        <div>
            <label for="reportFilterTo" class="block font-semibold text-slate-600 mb-1">{{ __('shms.date_to') }}</label>
            <input id="reportFilterTo" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 min-h-[36px] font-mono text-xs">
        </div>
        <button type="submit" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.report_apply_filters') }}</button>
        <a href="{{ route('reports.show', $code) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 font-semibold">{{ __('shms.report_reset_filters') }}</a>
    </form>

    <div class="report-page bg-white border-2 border-[#0F172A] rounded-2xl overflow-hidden shadow-sm">
        {{-- Screen Header --}}
        <div class="no-print bg-[#0F172A] text-white p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-mono text-teal-300 uppercase tracking-widest">{{ __('shms.report_official_label') }} &bull; {{ $code }}</div>
                <h1 class="text-lg font-extrabold mt-0.5">{{ $reportTitle }}</h1>
                <div class="text-[11px] text-slate-300 mt-1">{{ $centreLabel }} &bull; {{ $periodLabel }}</div>
            </div>
            <div class="text-right text-[11px] font-mono text-slate-300 space-y-0.5">
                <div>{{ __('shms.report_generated_at') }}: {{ now()->format('d M Y H:i') }}</div>
                <div>{{ __('shms.report_generated_by') }}: {{ auth()->user()->name }}</div>
                <div>{{ __('shms.report_reference') }}: {{ $reference }}</div>
            </div>
        </div>

        {{-- Print Header --}}
        <div class="print-only border-b-2 border-slate-800 pb-3 mb-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="font-extrabold text-base text-slate-900">SHMS — {{ __('shms.app_name') }}</div>
                    <div class="text-xs font-bold mt-0.5">{{ $reportTitle }} ({{ $code }})</div>
                </div>
                <div class="text-right text-[10px] font-mono text-slate-600 space-y-0.5">
                    <div>{{ __('shms.report_centre') }}: {{ $centreLabel }}</div>
                    <div>{{ __('shms.report_period') }}: {{ $periodLabel }}</div>
                    <div>{{ __('shms.report_generated_at') }}: {{ now()->format('d M Y H:i') }}</div>
                    <div>{{ __('shms.report_reference') }}: {{ $reference }}</div>
                </div>
            </div>
        </div>

        <div class="p-5 overflow-x-auto text-xs">
            @if(in_array($code, ['RPT-02', 'RPT-03'], true))
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_admission_no') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_centre_bed') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_belongings') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_status') }}</th>
                            <th scope="col" class="py-2 px-3 text-right no-print">{{ __('shms.col_document') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $adm)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold">{{ $adm->admission_code }}</td>
                                <td class="py-2 px-3">
                                    @if($adm->client)
                                        <a href="{{ route('clients.show', $adm->client) }}" class="font-semibold text-[#0F172A] hover:underline">{{ $adm->client->full_name }}</a>
                                        <span class="font-mono text-[11px] text-slate-500">({{ $adm->client->client_code }})</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3">{{ $adm->centre?->name }} / {{ $adm->bed?->displayLabel() ?? '—' }}</td>
                                <td class="py-2 px-3 font-mono">{{ $adm->belongings->count() }}</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $statusLabel($adm->admission_status) }}</td>
                                <td class="py-2 px-3 text-right no-print">
                                    <a href="{{ $code === 'RPT-02' ? route('reports.client.intake', $adm) : route('reports.client.clearance', $adm) }}" class="inline-block px-2.5 py-1 rounded bg-[#0D9488] text-white text-[11px] font-bold hover:bg-[#0F766E]">
                                        {{ $code === 'RPT-02' ? __('shms.report_print_sheet') : __('shms.report_clearance_cert') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif(in_array($code, ['RPT-04', 'RPT-05'], true))
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_code') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_centre') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_region_tier') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_occupancy_capacity') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $c)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold">{{ $c->code }}</td>
                                <td class="py-2 px-3 font-semibold text-[#0F172A]">{{ $c->name }}</td>
                                <td class="py-2 px-3">{{ $c->region }} &bull; {{ strtoupper($c->tier) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ $c->active_admissions_count }} / {{ $c->bed_capacity }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-06')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_date_shift') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_centre') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_status') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_recorded_by') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $rc)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $rc->roll_date?->format('d M Y') }} ({{ $rc->shift }})</td>
                                <td class="py-2 px-3">{{ $rc->centre?->name }}</td>
                                <td class="py-2 px-3">{{ $rc->client?->full_name }}</td>
                                <td class="py-2 px-3 font-bold {{ $rc->status === 'absent_missing' ? 'text-red-600' : 'text-emerald-700' }}">{{ $statusLabel($rc->status) }}</td>
                                <td class="py-2 px-3">{{ $rc->recorder?->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($code === 'RPT-07')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_date') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_category_severity') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_summary') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $bi)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $bi->occurred_at?->format('d M Y H:i') }}</td>
                                <td class="py-2 px-3">{{ $bi->client?->full_name }} ({{ $bi->centre?->name }})</td>
                                <td class="py-2 px-3 font-bold">{{ $statusLabel($bi->category) }} / {{ __('shms.severity_' . $bi->severity) }}</td>
                                <td class="py-2 px-3">
                                    <span class="font-bold text-[#0F172A]">{{ $bi->title }}</span>
                                    @if($bi->description)<div class="text-[11px] text-slate-600">{{ $bi->description }}</div>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-08')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_date_slot') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_medication') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_mar_status') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_nurse') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $mar)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $mar->scheduled_date?->format('d M Y') }} ({{ $mar->slot }})</td>
                                <td class="py-2 px-3">{{ $mar->client?->full_name }}</td>
                                <td class="py-2 px-3 font-semibold">{{ $mar->prescription?->drug_name }} {{ $mar->prescription?->dosage }}</td>
                                <td class="py-2 px-3 font-bold">{{ $statusLabel($mar->status) }}</td>
                                <td class="py-2 px-3">{{ $mar->nurse?->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-09')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_tested_date') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_test_type') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_facility_summary') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $lab)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $lab->tested_at?->format('d M Y') }}</td>
                                <td class="py-2 px-3">{{ $lab->client?->full_name }}</td>
                                <td class="py-2 px-3 font-bold">{{ strtoupper($lab->test_type) }}</td>
                                <td class="py-2 px-3">{{ $lab->facility_name ?: __('shms.report_onsite') }} — {{ $lab->result_summary }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-10')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_date') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_risk_progress') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_summary') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $ts)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $ts->session_date?->format('d M Y') }}</td>
                                <td class="py-2 px-3">{{ $ts->client?->full_name }} ({{ $ts->psychologist?->name }})</td>
                                <td class="py-2 px-3 font-bold">{{ __('shms.report_risk_progress', ['risk' => $statusLabel($ts->relapse_risk), 'score' => $ts->progress_score]) }}</td>
                                <td class="py-2 px-3">
                                    {{ $ts->parent_safe_summary }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif(in_array($code, ['RPT-11', 'RPT-12'], true))
                @php
                    $rptPaidSum = (float) $payload->sum('amount_paid');
                    $rptBalSum = (float) $payload->sum(fn ($i) => $i->balanceDue());
                    $methodSums = ['cash' => 0.0, 'mobile_money' => 0.0, 'bank_transfer' => 0.0];
                    foreach ($payload as $invRow) {
                        foreach ($invRow->payments ?? [] as $payRow) {
                            $mKey = (string) ($payRow->payment_method ?? 'cash');
                            $bucket = str_contains($mKey, 'mobile') || str_contains($mKey, 'mpesa') ? 'mobile_money' : (str_contains($mKey, 'bank') ? 'bank_transfer' : 'cash');
                            $methodSums[$bucket] += (float) $payRow->amount;
                        }
                    }
                    $rptMethodSegments = [
                        ['label' => 'Cash', 'value' => $methodSums['cash'], 'display' => 'TZS '.number_format($methodSums['cash'], 0), 'color' => '#0D9488'],
                        ['label' => 'Mobile Money', 'value' => $methodSums['mobile_money'], 'display' => 'TZS '.number_format($methodSums['mobile_money'], 0), 'color' => '#0F172A'],
                        ['label' => 'Bank Transfer', 'value' => $methodSums['bank_transfer'], 'display' => 'TZS '.number_format($methodSums['bank_transfer'], 0), 'color' => '#D97706'],
                    ];
                    $rptRecoverySegments = [
                        ['label' => __('shms.col_paid'), 'value' => $rptPaidSum, 'display' => 'TZS '.number_format($rptPaidSum, 0), 'color' => '#0D9488'],
                        ['label' => __('shms.col_balance'), 'value' => $rptBalSum, 'display' => 'TZS '.number_format($rptBalSum, 0), 'color' => '#DC2626'],
                    ];
                @endphp
                @if($payload->isNotEmpty())
                    <div class="grid md:grid-cols-2 gap-4 mb-4 p-4 rounded-xl bg-slate-50/70 border border-slate-200">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#0F172A] mb-2">Collection Recovery</div>
                            <x-charts.donut :segments="$rptRecoverySegments" :centerValue="($rptPaidSum + $rptBalSum) > 0 ? round(($rptPaidSum / ($rptPaidSum + $rptBalSum)) * 100).'%' : '0%'" centerLabel="Paid" :size="92" />
                        </div>
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#0F172A] mb-2">Payment Method Mix</div>
                            <x-charts.donut :segments="$rptMethodSegments" :centerValue="(string) $payload->count()" centerLabel="Invoices" :size="92" />
                        </div>
                    </div>
                @endif
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_invoice_status') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client_centre') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_due_aging') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_net_total') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_paid') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_balance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @forelse($payload as $inv)
                            @php
                                $daysPastDue = $inv->due_date && $inv->due_date->isPast() && $inv->balanceDue() > 0 ? (int) $inv->due_date->diffInDays(now()) : 0;
                            @endphp
                            <tr>
                                <td class="py-2 px-3">
                                    <div class="font-bold text-[#0F172A]">{{ $inv->invoice_no }}</div>
                                    <span class="text-[10px] uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">{{ $statusLabel($inv->status) }}</span>
                                </td>
                                <td class="py-2 px-3 font-sans">
                                    @if($inv->client)
                                        <a href="{{ route('reports.client.statement', $inv->client) }}" class="font-semibold text-[#0F172A] hover:underline">{{ $inv->client->full_name }}</a>
                                    @else
                                        —
                                    @endif
                                    <div class="text-[11px] text-slate-500">{{ $inv->centre?->name }} &bull; {{ $statusLabel($inv->payer_type ?? 'family') }}</div>
                                </td>
                                <td class="py-2 px-3 text-[11px]">
                                    <div>{{ $inv->due_date?->format('d M Y') ?? '—' }}</div>
                                    @if($daysPastDue > 0)
                                        <span class="text-[10px] font-bold text-red-600">{{ __('shms.report_days_overdue', ['days' => $daysPastDue]) }}</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-right">{{ number_format($inv->net_total) }}</td>
                                <td class="py-2 px-3 text-right text-emerald-700">{{ number_format($inv->amount_paid) }}</td>
                                <td class="py-2 px-3 text-right font-bold text-red-700">TZS {{ number_format($inv->balanceDue()) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400 font-sans">{{ __('shms.report_empty_invoices') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($code === 'RPT-13')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_shift_no') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_centre_cashier') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_cash') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_mobile_bank') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_variance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @forelse($payload as $sh)
                            <tr>
                                <td class="py-2 px-3 font-bold">{{ $sh->shift_no }}</td>
                                <td class="py-2 px-3 font-sans">{{ $sh->centre?->name }} — {{ $sh->cashier?->name }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($sh->cash_collected) }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($sh->mobile_collected + $sh->bank_collected) }}</td>
                                <td class="py-2 px-3 text-right font-bold {{ (float) $sh->variance_amount < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($sh->variance_amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400 font-sans">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-14')
                @php
                    $adjApproved = $payload->where('status', 'approved')->count();
                    $adjPending = $payload->where('status', 'pending')->count();
                    $adjRejected = $payload->where('status', 'rejected')->count();
                    $adjBars = [
                        ['label' => 'Approved', 'value' => $adjApproved, 'max' => max(1, $payload->count()), 'meta' => (string) $adjApproved, 'tone' => 'teal'],
                        ['label' => 'Pending', 'value' => $adjPending, 'max' => max(1, $payload->count()), 'meta' => (string) $adjPending, 'tone' => 'amber'],
                        ['label' => 'Rejected', 'value' => $adjRejected, 'max' => max(1, $payload->count()), 'meta' => (string) $adjRejected, 'tone' => 'red'],
                    ];
                @endphp
                @if($payload->isNotEmpty())
                    <div class="mb-4 p-4 rounded-xl bg-slate-50/70 border border-slate-200">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#0F172A] mb-2">Adjustments Status Breakdown</div>
                        <x-charts.bar-group :items="$adjBars" mode="horizontal" />
                    </div>
                @endif
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_client_invoice') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_type') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_amount') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_reason') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $adj)
                            <tr>
                                <td class="py-2 px-3">{{ $adj->client?->full_name }} ({{ $adj->invoice?->invoice_no }})</td>
                                <td class="py-2 px-3 font-bold">{{ $statusLabel($adj->adjustment_type) }}</td>
                                <td class="py-2 px-3 text-right font-mono">TZS {{ number_format($adj->amount) }}</td>
                                <td class="py-2 px-3">{{ $adj->reason }}</td>
                                <td class="py-2 px-3 font-bold">{{ $statusLabel($adj->status) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-15')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_date_slot') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_centre') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_menu') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_portions_headcount') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $ml)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $ml->meal_date?->format('d M Y') }} ({{ $ml->meal_slot }})</td>
                                <td class="py-2 px-3">{{ $ml->centre?->name }}</td>
                                <td class="py-2 px-3">{{ $ml->menu_description }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ $ml->portions_served }} / {{ $ml->active_headcount }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-16')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_sku') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_item_store') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_stock') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_valuation') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @forelse($payload as $it)
                            <tr>
                                <td class="py-2 px-3 font-bold">{{ $it->sku }}</td>
                                <td class="py-2 px-3 font-sans">{{ $it->item_name }} ({{ strtoupper($it->store_category) }} • {{ $it->centre?->name }})</td>
                                <td class="py-2 px-3 text-right {{ $it->isLowStock() ? 'text-red-600 font-bold' : '' }}">{{ number_format($it->current_stock, 1) }} {{ $it->unit }}</td>
                                <td class="py-2 px-3 text-right font-bold">{{ number_format($it->stockValue()) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400 font-sans">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($code === 'RPT-17')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_date') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_item_store') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_type') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_qty') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $mv)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $mv->moved_at?->format('d M Y H:i') }}</td>
                                <td class="py-2 px-3">{{ $mv->item?->item_name }} ({{ $mv->centre?->name }})</td>
                                <td class="py-2 px-3 font-bold">{{ $statusLabel($mv->movement_type) }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ number_format($mv->quantity, 1) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-18')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_ticket') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_centre_title') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_urgency') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $t)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold">{{ $t->ticket_no }}</td>
                                <td class="py-2 px-3">{{ $t->title }} ({{ $t->centre?->name }})</td>
                                <td class="py-2 px-3 font-bold">{{ $statusLabel($t->urgency) }}</td>
                                <td class="py-2 px-3">{{ $statusLabel($t->status) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-19')
                <table class="report-table w-full text-left">
                    <caption class="sr-only">{{ $reportTitle }}</caption>
                    <thead class="bg-slate-50 text-[11px] uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_req_no') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_centre_title') }}</th>
                            <th scope="col" class="py-2 px-3">{{ __('shms.col_status') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_disbursed') }}</th>
                            <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_actual_spent') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @forelse($payload as $r)
                            <tr>
                                <td class="py-2 px-3 font-bold">{{ $r->req_no }}</td>
                                <td class="py-2 px-3 font-sans">{{ $r->title }} ({{ $r->centre?->name }})</td>
                                <td class="py-2 px-3">{{ $statusLabel($r->status) }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($r->disbursement?->disbursed_amount ?? 0) }}</td>
                                <td class="py-2 px-3 text-right font-bold">TZS {{ number_format($r->disbursement?->retirement?->actual_spent ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400 font-sans">{{ __('shms.report_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payload->hasPages())
                <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload->firstItem() }}–{{ $payload->lastItem() }} {{ __('shms.set_of') }} {{ $payload->total() }}</span>
                    {{ $payload->appends(request()->query())->links() }}
                </div>
                @endif
            @elseif($code === 'RPT-20')
                <div class="space-y-4">
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-semibold uppercase">{{ __('shms.report_dcea_admissions') }}</div>
                            <div class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $payload['admissions']->total() }}</div>
                        </div>
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                            <div class="text-[11px] text-emerald-800 font-semibold uppercase">{{ __('shms.report_dcea_revenue') }}</div>
                            <div class="text-2xl font-extrabold font-mono text-emerald-800">TZS {{ number_format($payload['revenue']) }}</div>
                        </div>
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
                            <div class="text-[11px] text-amber-800 font-semibold uppercase">{{ __('shms.report_dcea_expenses') }}</div>
                            <div class="text-2xl font-extrabold font-mono text-amber-900">TZS {{ number_format($payload['expenses']) }}</div>
                        </div>
                    </div>

                    @php
                        $dceaGenderSegs = [
                            ['label' => __('shms.male'), 'value' => (int) ($payload['male_count'] ?? 0), 'color' => '#0F172A'],
                            ['label' => __('shms.female'), 'value' => (int) ($payload['female_count'] ?? 0), 'color' => '#0D9488'],
                        ];
                        $dceaCentreBars = collect(method_exists($payload['centres'], 'items') ? $payload['centres']->items() : ($payload['centres'] ?? []))->map(fn ($c) => [
                            'label' => $c->name,
                            'value' => (int) $c->active_admissions_count,
                            'max' => max(1, (int) ($c->bed_capacity ?: $c->active_admissions_count ?: 1)),
                            'meta' => $c->active_admissions_count . '/' . ($c->bed_capacity ?: '—'),
                            'tone' => 'teal',
                        ])->values()->all();
                    @endphp
                    <div class="grid md:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50/70 border border-slate-200">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#0F172A] mb-2">Resident Gender Split</div>
                            <x-charts.donut :segments="$dceaGenderSegs" :centerValue="(string) ((int) ($payload['male_count'] ?? 0) + (int) ($payload['female_count'] ?? 0))" centerLabel="Clients" :size="92" />
                        </div>
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-[#0F172A] mb-2">Active Census by Centre</div>
                            <x-charts.bar-group :items="$dceaCentreBars" mode="horizontal" />
                        </div>
                    </div>
                    <div>
                        <h2 class="text-xs font-bold uppercase text-slate-500 mb-2">{{ __('shms.report_dcea_centres') }}</h2>
                        <table class="report-table w-full text-left border border-slate-200">
                            <caption class="sr-only">{{ __('shms.report_dcea_centres') }}</caption>
                            <thead class="bg-slate-50 text-[11px] uppercase text-slate-500">
                                <tr>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.col_centre') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.col_region') }}</th>
                                    <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_active_residents') }}</th>
                                    <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_bed_capacity') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($payload['centres'] as $c)
                                    <tr>
                                        <td class="py-2 px-3 font-bold">{{ $c->name }}</td>
                                        <td class="py-2 px-3">{{ $c->region }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ $c->active_admissions_count }}</td>
                                        <td class="py-2 px-3 text-right font-mono">{{ $c->bed_capacity }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @if($payload['centres']->hasPages())
                    <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                        <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload['centres']->firstItem() }}–{{ $payload['centres']->lastItem() }} {{ __('shms.set_of') }} {{ $payload['centres']->total() }}</span>
                        {{ $payload['centres']->appends(request()->query())->links() }}
                    </div>
                    @endif
                    </div>

                    {{-- Admissions pagination --}}
                    @if($payload['admissions']->hasPages())
                    <div>
                        <h2 class="text-xs font-bold uppercase text-slate-500 mb-2">{{ __('shms.report_dcea_admissions_list') }}</h2>
                        <table class="report-table w-full text-left border border-slate-200">
                            <caption class="sr-only">{{ __('shms.report_dcea_admissions_list') }}</caption>
                            <thead class="bg-slate-50 text-[11px] uppercase text-slate-500">
                                <tr>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.col_admission_no') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.col_client') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.col_centre') }}</th>
                                    <th scope="col" class="py-2 px-3">{{ __('shms.col_status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($payload['admissions'] as $adm)
                                    <tr>
                                        <td class="py-2 px-3 font-mono font-bold">{{ $adm->admission_code }}</td>
                                        <td class="py-2 px-3">{{ $adm->client?->full_name }}</td>
                                        <td class="py-2 px-3">{{ $adm->centre?->name }}</td>
                                        <td class="py-2 px-3 uppercase font-bold">{{ $statusLabel($adm->admission_status) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-6 text-center text-slate-400">{{ __('shms.report_empty') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="no-print px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                            <span class="text-slate-500">{{ __('shms.set_showing') }} {{ $payload['admissions']->firstItem() }}–{{ $payload['admissions']->lastItem() }} {{ __('shms.set_of') }} {{ $payload['admissions']->total() }}</span>
                            {{ $payload['admissions']->appends(request()->query())->links() }}
                        </div>
                    @endif
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="border border-slate-200 rounded-xl p-4">
                            <h2 class="text-[11px] font-bold uppercase text-slate-500 mb-2">{{ __('shms.report_dcea_gender') }}</h2>
                            <div class="grid grid-cols-2 gap-3 text-center">
                                <div class="p-3 rounded-lg bg-slate-50">
                                    <div class="text-[11px] text-slate-500">{{ __('shms.male') }}</div>
                                    <div class="text-xl font-extrabold font-mono text-[#0F172A]">{{ $payload['male_count'] ?? 0 }}</div>
                                </div>
                                <div class="p-3 rounded-lg bg-slate-50">
                                    <div class="text-[11px] text-slate-500">{{ __('shms.female') }}</div>
                                    <div class="text-xl font-extrabold font-mono text-[#0F172A]">{{ $payload['female_count'] ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="border border-slate-200 rounded-xl p-4">
                            <h2 class="text-[11px] font-bold uppercase text-slate-500 mb-2">{{ __('shms.report_dcea_substances') }}</h2>
                            <div class="space-y-1.5 text-xs">
                                @forelse(($payload['substances'] ?? []) as $sub => $cnt)
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-1">
                                        <span class="font-semibold text-[#0F172A]">{{ $sub ?: __('shms.report_unspecified') }}</span>
                                        <span class="font-mono font-bold text-[#0F766E]">{{ $cnt }}</span>
                                    </div>
                                @empty
                                    <div class="text-slate-400">{{ __('shms.report_no_substances') }}</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Print Footer / Signatures --}}
        <div class="print-only border-t border-slate-400 mt-6 pt-4 text-[10px]">
            <div class="grid grid-cols-2 gap-10 mb-4">
                <div class="border-t border-slate-400 pt-1.5">
                    <div class="font-bold">{{ __('shms.report_signature_prepared') }}</div>
                    <div class="text-slate-500">{{ auth()->user()->name }} &bull; {{ __('shms.doc_signature_date') }}: __________________</div>
                </div>
                <div class="border-t border-slate-400 pt-1.5">
                    <div class="font-bold">{{ __('shms.report_signature_verified') }}</div>
                    <div class="text-slate-500">{{ __('shms.doc_signature_stamp') }}: __________________</div>
                </div>
            </div>
            <div class="flex items-center justify-between text-slate-500">
                <span>{{ __('shms.report_print_footer_note') }}</span>
                <span class="font-mono">{{ $reference }}</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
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
