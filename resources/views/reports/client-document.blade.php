@extends('layouts.app')

@section('title', $code . ' — ' . $client->full_name . ' — SHMS')

@section('content')
@php
    $docTitle = match ($docType) {
        'intake' => __('shms.doc_intake_title'),
        'clearance' => __('shms.doc_clearance_title'),
        default => __('shms.doc_statement_title'),
    };
    $reference = 'SHMS-' . $code . '-' . $client->client_code . '-' . now()->format('Ymd-His');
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
    .document-page { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
    .report-table thead { display: table-header-group; }
    .report-table tr { break-inside: avoid; }
    a { text-decoration: none !important; color: inherit !important; }
}
</style>

<div class="max-w-5xl mx-auto space-y-4 pb-16 lg:pb-8">
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <a href="{{ route('clients.show', $client) }}" class="inline-flex items-center gap-1.5 font-semibold text-[#0F172A] hover:underline min-h-[36px]">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ __('shms.doc_back_client') }}
            </a>
            <a href="{{ route('reports.hub') }}" class="text-slate-500 hover:underline">{{ __('shms.doc_back_reports') }}</a>
        </div>
        <button type="button" onclick="window.print()" class="px-3.5 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg bg-[#0F172A] text-white text-xs font-bold cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
            {{ __('shms.doc_print_a4') }}
        </button>
    </div>

    <div class="document-page bg-white border-2 border-[#0F172A] rounded-2xl overflow-hidden shadow-sm">
        {{-- Screen Header --}}
        <div class="no-print bg-[#0F172A] text-white p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                @if($client->photoUrl())
                    <img src="{{ $client->photoUrl() }}" alt="{{ $client->full_name }}" class="w-16 h-16 rounded-xl object-cover border-2 border-teal-400">
                @else
                    <div class="w-16 h-16 rounded-xl bg-teal-600 flex items-center justify-center text-xl font-extrabold">{{ $client->initials() }}</div>
                @endif
                <div>
                    <div class="text-[11px] font-mono text-teal-300 uppercase tracking-widest">{{ $code }} &bull; SHMS</div>
                    <h1 class="text-lg font-extrabold mt-0.5">{{ $docTitle }}</h1>
                    <div class="text-xs text-slate-300 mt-1">{{ $client->full_name }} &bull; <span class="font-mono">{{ $client->client_code }}</span></div>
                </div>
            </div>
            <div class="text-right text-[11px] font-mono text-slate-300 space-y-0.5">
                <div>{{ __('shms.doc_issued') }}: {{ now()->format('d M Y H:i') }}</div>
                <div>{{ __('shms.doc_centre') }}: {{ $admission?->centre?->name ?? __('shms.all_centres') }}</div>
                @if($admission)<div>{{ __('shms.doc_admission') }}: {{ $admission->admission_code }}</div>@endif
                <div>{{ __('shms.report_reference') }}: {{ $reference }}</div>
            </div>
        </div>

        {{-- Print Header --}}
        <div class="print-only border-b-2 border-slate-800 pb-3 mb-4 px-1">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="font-extrabold text-base">SHMS — {{ __('shms.app_name') }}</div>
                    <div class="text-xs font-bold mt-0.5">{{ $docTitle }} ({{ $code }})</div>
                    <div class="text-[11px] mt-0.5">{{ $client->full_name }} &bull; {{ $client->client_code }}</div>
                </div>
                <div class="text-right text-[10px] font-mono text-slate-600 space-y-0.5">
                    <div>{{ __('shms.doc_centre') }}: {{ $admission?->centre?->name ?? __('shms.all_centres') }}</div>
                    @if($admission)<div>{{ __('shms.doc_admission') }}: {{ $admission->admission_code }}</div>@endif
                    <div>{{ __('shms.doc_issued') }}: {{ now()->format('d M Y H:i') }}</div>
                    <div>{{ __('shms.report_reference') }}: {{ $reference }}</div>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-6 text-xs sm:text-sm">
            @if($docType === 'statement')
                @php
                    $totalInvoiced = (float) $client->invoices->whereNotIn('status', ['voided', 'waived'])->sum('net_total');
                    $totalPaid = (float) $client->invoices->whereNotIn('status', ['voided', 'waived'])->sum('amount_paid');
                    $balanceDue = $client->outstandingBalance();
                    $agreement = $admission?->billingAgreement;
                    $payments = $client->invoices->flatMap->payments->sortByDesc('paid_at');
                @endphp

                <div class="grid sm:grid-cols-3 gap-3">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ __('shms.doc_total_billed') }}</div>
                        <div class="text-xl font-extrabold font-mono text-[#0F172A] mt-1">TZS {{ number_format($totalInvoiced) }}</div>
                    </div>
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                        <div class="text-[11px] uppercase text-emerald-800 font-semibold">{{ __('shms.doc_total_paid') }}</div>
                        <div class="text-xl font-extrabold font-mono text-emerald-700 mt-1">TZS {{ number_format($totalPaid) }}</div>
                    </div>
                    <div class="p-4 rounded-xl {{ $balanceDue > 0 ? 'bg-red-50 border-red-200' : 'bg-teal-50 border-teal-200' }} border">
                        <div class="text-[11px] uppercase {{ $balanceDue > 0 ? 'text-red-800' : 'text-teal-800' }} font-semibold">{{ __('shms.doc_balance_due') }}</div>
                        <div class="text-xl font-extrabold font-mono {{ $balanceDue > 0 ? 'text-red-700' : 'text-teal-800' }} mt-1">TZS {{ number_format($balanceDue) }}</div>
                    </div>
                </div>

                @if($agreement)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 grid sm:grid-cols-4 gap-3 text-xs">
                        <div><span class="text-slate-500">{{ __('shms.doc_monthly_fee') }}:</span><div class="font-mono font-bold">TZS {{ number_format($agreement->monthly_agreed_fee) }}</div></div>
                        <div><span class="text-slate-500">{{ __('shms.doc_family_share') }}:</span><div class="font-mono font-bold">TZS {{ number_format($agreement->family_monthly_share) }}</div></div>
                        <div><span class="text-slate-500">{{ __('shms.doc_sponsor_share') }}:</span><div class="font-mono font-bold">TZS {{ number_format($agreement->sponsor_monthly_share) }}</div></div>
                        <div><span class="text-slate-500">{{ __('shms.doc_clearance_status') }}:</span><div class="font-mono font-bold uppercase">{{ $statusLabel($agreement->financial_clearance_status) }}</div></div>
                    </div>
                @endif

                <div>
                    <h2 class="text-sm font-bold text-[#0F172A] uppercase mb-2">{{ __('shms.doc_invoices_ledger') }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="report-table w-full text-left text-xs">
                            <caption class="sr-only">{{ __('shms.doc_invoices_ledger') }}</caption>
                            <thead class="bg-slate-50 uppercase text-slate-500 text-[11px]">
                                <tr>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_invoice_no') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_period') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_payer') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right">{{ __('shms.col_net_total') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right">{{ __('shms.col_paid') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right">{{ __('shms.col_balance') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-mono">
                                @forelse($client->invoices as $inv)
                                    <tr>
                                        <td class="px-3 py-2 font-bold text-[#0F172A]">{{ $inv->invoice_no }}</td>
                                        <td class="px-3 py-2 font-sans">{{ $inv->period_start?->format('d M Y') }} &rarr; {{ $inv->period_end?->format('d M Y') }}</td>
                                        <td class="px-3 py-2 font-sans">{{ $statusLabel($inv->payer_type ?? 'family') }} ({{ $inv->payer_name }})</td>
                                        <td class="px-3 py-2 text-right">{{ number_format($inv->net_total) }}</td>
                                        <td class="px-3 py-2 text-right text-emerald-700">{{ number_format($inv->amount_paid) }}</td>
                                        <td class="px-3 py-2 text-right font-bold {{ $inv->balanceDue() > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($inv->balanceDue()) }}</td>
                                        <td class="px-3 py-2 uppercase">{{ $statusLabel($inv->status) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-3 py-4 text-center text-slate-400 font-sans">{{ __('shms.doc_no_invoices') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-[#0F172A] uppercase mb-2">{{ __('shms.doc_receipts_history') }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="report-table w-full text-left text-xs">
                            <caption class="sr-only">{{ __('shms.doc_receipts_history') }}</caption>
                            <thead class="bg-slate-50 uppercase text-slate-500 text-[11px]">
                                <tr>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_receipt_no') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_date') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_method_ref') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_payer') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_cashier') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right">{{ __('shms.col_amount') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-mono">
                                @forelse($payments as $pmt)
                                    <tr>
                                        <td class="px-3 py-2 font-bold text-[#0F766E]">{{ $pmt->receipt_no }}</td>
                                        <td class="px-3 py-2">{{ $pmt->paid_at?->format('d M Y H:i') }}</td>
                                        <td class="px-3 py-2 uppercase">{{ $pmt->payment_method }} {{ $pmt->reference_no ? '— ' . $pmt->reference_no : '' }}</td>
                                        <td class="px-3 py-2 font-sans">{{ $pmt->payer_name }}</td>
                                        <td class="px-3 py-2 font-sans">{{ $pmt->receiver?->name ?? '—' }}</td>
                                        <td class="px-3 py-2 text-right font-bold">TZS {{ number_format($pmt->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-slate-400 font-sans">{{ __('shms.doc_no_payments') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif($docType === 'intake')
                @php $showClinicalIntakeFields = (bool) ($canViewClinical ?? false); @endphp
                <div class="grid sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                        <div class="font-bold text-[#0F172A] uppercase border-b border-slate-100 pb-1 mb-2">{{ __('shms.doc_client_profile') }}</div>
                        <div><span class="text-slate-500">{{ __('shms.doc_full_name') }}:</span> <strong>{{ $client->full_name }}</strong></div>
                        <div><span class="text-slate-500">{{ __('shms.doc_gender_age') }}:</span> {{ $client->gender }} &bull; {{ $client->ageYears() !== null ? $client->ageYears() . ' ' . __('shms.years') : '—' }} ({{ __('shms.dob') }}: {{ $client->dob?->format('d M Y') ?? '—' }})</div>
                        <div><span class="text-slate-500">{{ __('shms.doc_phone_nida') }}:</span> {{ $client->phone ?: '—' }} &bull; {{ $client->national_id ?: '—' }}</div>
                        <div><span class="text-slate-500">{{ __('shms.doc_region_address') }}:</span> {{ $client->region ?: '—' }} / {{ $client->district_ward ?: '—' }} &mdash; {{ $client->home_address ?: '—' }}</div>
                        @if($showClinicalIntakeFields)
                            <div><span class="text-slate-500">{{ __('shms.doc_primary_substance') }}:</span> <strong>{{ $client->substancesSummary() ?: ($client->primary_substance ?: '—') }}</strong></div>
                            @if($client->allergies || $client->chronic_conditions)
                                <div><span class="text-slate-500">{{ __('shms.doc_allergies_conditions') }}:</span> {{ $client->allergies ?: __('shms.none') }} &bull; {{ $client->chronic_conditions ?: __('shms.none') }}</div>
                            @endif
                        @endif
                    </div>
                    <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                        <div class="font-bold text-[#0F172A] uppercase border-b border-slate-100 pb-1 mb-2">{{ __('shms.doc_admission_bed') }}</div>
                        <div><span class="text-slate-500">{{ __('shms.doc_admission_code') }}:</span> <strong class="font-mono">{{ $admission->admission_code }}</strong></div>
                        <div><span class="text-slate-500">{{ __('shms.doc_centre_bed') }}:</span> {{ $admission->centre?->name }} / {{ $admission->bed?->displayLabel() ?? '—' }}</div>
                        <div><span class="text-slate-500">{{ __('shms.doc_admitted_at') }}:</span> {{ $admission->admitted_at?->format('d M Y') }}</div>
                        <div><span class="text-slate-500">{{ __('shms.doc_planned_plan') }}:</span> {{ __('shms.doc_stay_months', ['months' => $admission->planned_months, 'date' => $admission->expected_discharge_at?->format('d M Y') ?? '—']) }}</div>
                        <div><span class="text-slate-500">{{ __('shms.doc_referral_source') }}:</span> {{ $client->referral_source ?: '—' }}</div>
                        @if($showClinicalIntakeFields)
                            <div><span class="text-slate-500">{{ __('shms.doc_screening') }}:</span> {{ strtoupper($admission->screening_hiv) }} / {{ strtoupper($admission->screening_hep_b) }} / {{ strtoupper($admission->screening_tb_general) }}</div>
                        @endif
                        <div><span class="text-slate-500">{{ __('shms.doc_admitting_officer') }}:</span> {{ $admission->admittedByUser?->name ?? '—' }}</div>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-[#0F172A] uppercase mb-2">{{ __('shms.doc_guardians_heading') }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="report-table w-full text-left text-xs">
                            <caption class="sr-only">{{ __('shms.doc_guardians_heading') }}</caption>
                            <thead class="bg-slate-50 uppercase text-slate-500 text-[11px]">
                                <tr>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.doc_full_name') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_relation') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_phone') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_whitelist') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($client->guardians as $g)
                                    <tr>
                                        <td class="px-3 py-2 font-bold">{{ $g->full_name }}</td>
                                        <td class="px-3 py-2">{{ $g->relationship }}</td>
                                        <td class="px-3 py-2 font-mono">{{ $g->phone }}</td>
                                        <td class="px-3 py-2 font-bold {{ $g->can_receive_reports ? 'text-emerald-700' : 'text-red-600' }}">{{ $g->can_receive_reports ? __('shms.doc_authorized') : __('shms.doc_restricted') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-3 text-center text-slate-400">{{ __('shms.doc_no_guardian') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-[#0F172A] uppercase mb-2">{{ __('shms.doc_belongings_heading') }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="report-table w-full text-left text-xs">
                            <caption class="sr-only">{{ __('shms.doc_belongings_heading') }}</caption>
                            <thead class="bg-slate-50 uppercase text-slate-500 text-[11px]">
                                <tr>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_item_name') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right">{{ __('shms.col_qty') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_status') }}</th>
                                    <th scope="col" class="px-3 py-2">{{ __('shms.col_condition_notes') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($admission->belongings as $b)
                                    <tr>
                                        <td class="px-3 py-2 font-bold">{{ $b->item_name }}</td>
                                        <td class="px-3 py-2 text-right font-mono">{{ $b->quantity }}</td>
                                        <td class="px-3 py-2 uppercase font-bold">{{ $statusLabel($b->custody_status) }}</td>
                                        <td class="px-3 py-2">{{ $b->condition_notes ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-3 text-center text-slate-400">{{ __('shms.doc_no_belongings') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-6 pt-8 text-xs">
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0F172A]">{{ __('shms.doc_signature_client') }}</div>
                        <div class="text-slate-500">{{ $client->full_name }} &bull; {{ __('shms.doc_signature_date') }}: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0F172A]">{{ __('shms.doc_signature_guardian') }}</div>
                        <div class="text-slate-500">{{ __('shms.doc_signature_stamp') }}: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0F172A]">{{ __('shms.doc_signature_officer') }}</div>
                        <div class="text-slate-500">{{ $admission->admittedByUser?->name ?? '—' }} &bull; {{ __('shms.doc_signature_date') }}: _____________</div>
                    </div>
                </div>
            @elseif($docType === 'clearance')
                @php
                    $balanceDue = $client->outstandingBalance();
                    $heldBelongings = $admission->belongings->where('custody_status', 'held_in_safe')->count();
                    $stayDays = $admission->stayDayCount();
                @endphp
                <div class="p-4 rounded-xl bg-teal-50 border border-teal-200 text-xs sm:text-sm leading-relaxed text-[#0F172A]">
                    {{ __('shms.doc_clearance_certify', [
                        'name' => $client->full_name,
                        'code' => $client->client_code,
                        'centre' => $admission->centre?->name ?? '—',
                        'date' => $admission->admitted_at?->format('d M Y') ?? '—',
                        'days' => $stayDays,
                    ]) }}
                </div>

                <div class="grid sm:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-xl border {{ $admission->discharge_type ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold uppercase text-slate-500">{{ __('shms.doc_gate_clinical') }}</div>
                        <div class="mt-2 font-bold text-sm text-[#0F172A] uppercase">{{ $statusLabel($admission->admission_status) }} {{ $admission->discharge_type ? '— ' . $statusLabel($admission->discharge_type) : '' }}</div>
                        <div class="text-slate-600 mt-1">{{ $admission->intake_notes ?: __('shms.doc_clinical_default') }}</div>
                    </div>
                    <div class="p-4 rounded-xl border {{ $balanceDue <= 0 ? 'border-emerald-300 bg-emerald-50/50' : 'border-red-300 bg-red-50/50' }}">
                        <div class="font-bold uppercase text-slate-500">{{ __('shms.doc_gate_financial') }}</div>
                        <div class="mt-2 font-bold font-mono text-sm {{ $balanceDue <= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                            {{ $balanceDue <= 0 ? __('shms.doc_gate_cleared') : __('shms.doc_gate_balance', ['amount' => number_format($balanceDue)]) }}
                        </div>
                        <div class="text-slate-600 mt-1">{{ __('shms.doc_gate_agreement') }}: {{ $statusLabel($admission->billingAgreement?->financial_clearance_status ?? 'open') }}</div>
                    </div>
                    <div class="p-4 rounded-xl border {{ $heldBelongings === 0 ? 'border-emerald-300 bg-emerald-50/50' : 'border-amber-300 bg-amber-50/50' }}">
                        <div class="font-bold uppercase text-slate-500">{{ __('shms.doc_gate_belongings') }}</div>
                        <div class="mt-2 font-bold text-sm {{ $heldBelongings === 0 ? 'text-emerald-700' : 'text-amber-800' }}">
                            {{ $heldBelongings === 0 ? __('shms.doc_gate_all_returned') : __('shms.doc_gate_items_safe', ['count' => $heldBelongings]) }}
                        </div>
                        <div class="text-slate-600 mt-1">{{ __('shms.doc_gate_total_items') }}: {{ $admission->belongings->count() }}</div>
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-6 pt-10 text-xs">
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0F172A]">{{ __('shms.doc_signoff_client') }}</div>
                        <div class="text-slate-500">{{ $client->full_name }} &bull; {{ __('shms.doc_signature_date') }}: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0F172A]">{{ __('shms.doc_head_supervisor_clearance') }}</div>
                        <div class="text-slate-500">{{ __('shms.doc_signature_stamp') }}: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0F172A]">{{ __('shms.doc_manager_stamp') }}</div>
                        <div class="text-slate-500">{{ __('shms.doc_authorized_sign_seal') }}</div>
                    </div>
                </div>
            @endif
        </div>

        <div class="print-only border-t border-slate-400 mt-6 pt-3 px-1 text-[10px] flex items-center justify-between text-slate-500">
            <span>{{ __('shms.report_print_footer_note') }}</span>
            <span class="font-mono">{{ $reference }}</span>
        </div>
    </div>
</div>
@endsection
