@extends('layouts.app')

@section('title', $code . ' — ' . $client->full_name . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $docTitle = match ($docType) {
        'intake' => $sw ? 'Fomu Rasmi ya Mapokezi na Dhamana ya Vifaa (RPT-02)' : 'Client Intake & Belongings Custody Sheet (RPT-02)',
        'clearance' => $sw ? 'Cheti cha Kuhitimu & Kutoka Kituoni (RPT-03)' : 'Graduation & Discharge Clearance Certificate (RPT-03)',
        default => $sw ? 'Taarifa Rasmi ya Fedha ya Mteja (RPT-11)' : 'Official Client Financial Statement (RPT-11)',
    };
@endphp
<div class="max-w-5xl mx-auto space-y-5 pb-16 lg:pb-8">
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 text-xs">
            <a href="{{ route('clients.show', $client) }}" class="font-semibold text-[#0B1F3A] hover:underline">&larr; {{ $sw ? 'Rudi kwenye Faili Moja' : 'Back to Client 360°' }}</a>
            <a href="{{ route('reports.hub') }}" class="text-slate-500 hover:underline">{{ __('shms.nav_reports') }}</a>
        </div>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">
            &#128424; {{ $sw ? 'Chapisha Hati (A4)' : 'Print Document (A4)' }}
        </button>
    </div>

    <div class="bg-white border-2 border-[#0B1F3A] rounded-2xl overflow-hidden shadow-sm">
        {{-- Header --}}
        <div class="bg-[#0B1F3A] text-white p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                @if($client->photoUrl())
                    <img src="{{ $client->photoUrl() }}" alt="{{ $client->full_name }}" class="w-16 h-16 rounded-xl object-cover border-2 border-teal-400">
                @else
                    <div class="w-16 h-16 rounded-xl bg-teal-600 flex items-center justify-center text-xl font-extrabold">{{ $client->initials() }}</div>
                @endif
                <div>
                    <div class="text-xs font-mono text-teal-300 uppercase tracking-widest">{{ $code }} &bull; Sober House HMIS</div>
                    <h1 class="text-xl font-extrabold mt-0.5">{{ $docTitle }}</h1>
                    <div class="text-xs text-slate-300 mt-1">{{ $client->full_name }} &bull; <span class="font-mono">{{ $client->client_code }}</span></div>
                </div>
            </div>
            <div class="text-right text-xs font-mono text-slate-300">
                <div>Issued: {{ now()->format('Y-m-d H:i') }}</div>
                <div>Centre: {{ $admission?->centre?->name ?? 'SHMS Network' }}</div>
                @if($admission)<div>Admission: {{ $admission->admission_code }}</div>@endif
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

                <div class="grid sm:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-xs uppercase text-slate-500 font-semibold">{{ $sw ? 'Jumla ya Bili' : 'Total Billed' }}</div>
                        <div class="text-xl font-extrabold font-mono text-[#0B1F3A] mt-1">TZS {{ number_format($totalInvoiced) }}</div>
                    </div>
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                        <div class="text-xs uppercase text-emerald-800 font-semibold">{{ $sw ? 'Jumla Iliyolipwa' : 'Total Paid' }}</div>
                        <div class="text-xl font-extrabold font-mono text-emerald-700 mt-1">TZS {{ number_format($totalPaid) }}</div>
                    </div>
                    <div class="p-4 rounded-xl {{ $balanceDue > 0 ? 'bg-red-50 border-red-200' : 'bg-teal-50 border-teal-200' }} border">
                        <div class="text-xs uppercase {{ $balanceDue > 0 ? 'text-red-800' : 'text-teal-800' }} font-semibold">{{ $sw ? 'Salio Linalodaiwa' : 'Balance Due' }}</div>
                        <div class="text-xl font-extrabold font-mono {{ $balanceDue > 0 ? 'text-red-700' : 'text-teal-800' }} mt-1">TZS {{ number_format($balanceDue) }}</div>
                    </div>
                </div>

                @if($agreement)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 grid sm:grid-cols-4 gap-3 text-xs">
                        <div><span class="text-slate-500">Monthly Agreed Fee:</span><div class="font-mono font-bold">TZS {{ number_format($agreement->monthly_agreed_fee) }}</div></div>
                        <div><span class="text-slate-500">Family Share:</span><div class="font-mono font-bold">TZS {{ number_format($agreement->family_monthly_share) }}</div></div>
                        <div><span class="text-slate-500">Sponsor Share:</span><div class="font-mono font-bold">TZS {{ number_format($agreement->sponsor_monthly_share) }}</div></div>
                        <div><span class="text-slate-500">Clearance Status:</span><div class="font-mono font-bold uppercase">{{ $agreement->financial_clearance_status }}</div></div>
                    </div>
                @endif

                <div>
                    <h2 class="text-sm font-bold text-[#0B1F3A] uppercase mb-2">{{ $sw ? 'Orodha ya Ankara (Invoices)' : 'Invoices Ledger' }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Invoice No</th>
                                    <th class="px-3 py-2">Period</th>
                                    <th class="px-3 py-2">Payer</th>
                                    <th class="px-3 py-2 text-right">Net Total</th>
                                    <th class="px-3 py-2 text-right">Paid</th>
                                    <th class="px-3 py-2 text-right">Balance</th>
                                    <th class="px-3 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-mono">
                                @forelse($client->invoices as $inv)
                                    <tr>
                                        <td class="px-3 py-2 font-bold text-[#0B1F3A]">{{ $inv->invoice_no }}</td>
                                        <td class="px-3 py-2 font-sans">{{ $inv->period_start?->format('Y-m-d') }} &rarr; {{ $inv->period_end?->format('Y-m-d') }}</td>
                                        <td class="px-3 py-2 font-sans">{{ ucfirst($inv->payer_type ?? 'family') }} ({{ $inv->payer_name }})</td>
                                        <td class="px-3 py-2 text-right">{{ number_format($inv->net_total) }}</td>
                                        <td class="px-3 py-2 text-right text-emerald-700">{{ number_format($inv->amount_paid) }}</td>
                                        <td class="px-3 py-2 text-right font-bold {{ $inv->balanceDue() > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($inv->balanceDue()) }}</td>
                                        <td class="px-3 py-2 uppercase">{{ $inv->status }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-3 py-4 text-center text-slate-400 font-sans">No invoices generated.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-[#0B1F3A] uppercase mb-2">{{ $sw ? 'Risiti za Malipo (Receipts)' : 'Payment Receipts History' }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Receipt No</th>
                                    <th class="px-3 py-2">Date</th>
                                    <th class="px-3 py-2">Method / Ref</th>
                                    <th class="px-3 py-2">Payer</th>
                                    <th class="px-3 py-2">Cashier</th>
                                    <th class="px-3 py-2 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-mono">
                                @forelse($payments as $pmt)
                                    <tr>
                                        <td class="px-3 py-2 font-bold text-[#0F766E]">{{ $pmt->receipt_no }}</td>
                                        <td class="px-3 py-2">{{ $pmt->paid_at?->format('Y-m-d H:i') }}</td>
                                        <td class="px-3 py-2 uppercase">{{ $pmt->payment_method }} {{ $pmt->reference_no ? '— ' . $pmt->reference_no : '' }}</td>
                                        <td class="px-3 py-2 font-sans">{{ $pmt->payer_name }}</td>
                                        <td class="px-3 py-2 font-sans">{{ $pmt->receiver?->name ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right font-bold">TZS {{ number_format($pmt->amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-3 py-4 text-center text-slate-400 font-sans">No payments recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif($docType === 'intake')
                <div class="grid sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                        <div class="font-bold text-[#0B1F3A] uppercase border-b border-slate-100 pb-1 mb-2">{{ $sw ? 'Taarifa za Mteja' : 'Client Demographics & Clinical Profile' }}</div>
                        <div><span class="text-slate-500">Full Name:</span> <strong>{{ $client->full_name }}</strong></div>
                        <div><span class="text-slate-500">Gender / Age:</span> {{ $client->gender }} &bull; {{ $client->ageYears() !== null ? $client->ageYears() . ' yrs' : '-' }} (DOB: {{ $client->dob?->format('Y-m-d') ?? '-' }})</div>
                        <div><span class="text-slate-500">Phone / NIDA:</span> {{ $client->phone ?: '-' }} &bull; {{ $client->national_id ?: '-' }}</div>
                        <div><span class="text-slate-500">Region / District / Address:</span> {{ $client->region ?: '-' }} / {{ $client->district_ward ?: '-' }} &mdash; {{ $client->home_address ?: '-' }}</div>
                        <div><span class="text-slate-500">Primary Substance:</span> <strong>{{ $client->substancesSummary() ?: ($client->primary_substance ?: '-') }}</strong></div>
                        @if($client->allergies || $client->chronic_conditions)
                            <div><span class="text-slate-500">Allergies / Conditions:</span> {{ $client->allergies ?: 'None' }} &bull; {{ $client->chronic_conditions ?: 'None' }}</div>
                        @endif
                    </div>
                    <div class="p-4 rounded-xl border border-slate-200 space-y-1.5">
                        <div class="font-bold text-[#0B1F3A] uppercase border-b border-slate-100 pb-1 mb-2">{{ $sw ? 'Taarifa za Kulazwa' : 'Admission & Bed Allocation' }}</div>
                        <div><span class="text-slate-500">Admission Code:</span> <strong class="font-mono">{{ $admission->admission_code }}</strong></div>
                        <div><span class="text-slate-500">Centre / Bed:</span> {{ $admission->centre?->name }} / {{ $admission->bed?->displayLabel() ?? 'Unassigned' }}</div>
                        <div><span class="text-slate-500">Admitted At:</span> {{ $admission->admitted_at?->format('Y-m-d') }}</div>
                        <div><span class="text-slate-500">Expected Plan:</span> {{ $admission->planned_months }} months ({{ $admission->expected_discharge_at?->format('Y-m-d') ?? '-' }})</div>
                        <div><span class="text-slate-500">Referral Source:</span> {{ $client->referral_source ?: '-' }}</div>
                        <div><span class="text-slate-500">Screening (HIV / HepB / TB):</span> {{ strtoupper($admission->screening_hiv) }} / {{ strtoupper($admission->screening_hep_b) }} / {{ strtoupper($admission->screening_tb_general) }}</div>
                        <div><span class="text-slate-500">Admitting Officer:</span> {{ $admission->admittedByUser?->name ?? '-' }}</div>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-[#0B1F3A] uppercase mb-2">{{ $sw ? 'Wazazi / Walezi Waliothibitishwa' : 'Guardians & Emergency Contacts' }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 uppercase text-slate-500">
                                <tr><th class="px-3 py-2">Name</th><th class="px-3 py-2">Relation</th><th class="px-3 py-2">Phone</th><th class="px-3 py-2">RPT-01 Whitelist</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($client->guardians as $g)
                                    <tr>
                                        <td class="px-3 py-2 font-bold">{{ $g->full_name }}</td>
                                        <td class="px-3 py-2">{{ $g->relationship }}</td>
                                        <td class="px-3 py-2 font-mono">{{ $g->phone }}</td>
                                        <td class="px-3 py-2 font-bold {{ $g->is_authorized_for_reports ? 'text-emerald-700' : 'text-red-600' }}">{{ $g->is_authorized_for_reports ? 'AUTHORIZED' : 'RESTRICTED' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-3 text-center text-slate-400">No guardian recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-[#0B1F3A] uppercase mb-2">{{ $sw ? 'Dhamana ya Vifaa vya Mteja' : 'Client Belongings Custody Manifest' }}</h2>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 uppercase text-slate-500">
                                <tr><th class="px-3 py-2">Item Name</th><th class="px-3 py-2 text-right">Qty</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Condition / Notes</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($admission->belongings as $b)
                                    <tr>
                                        <td class="px-3 py-2 font-bold">{{ $b->item_name }}</td>
                                        <td class="px-3 py-2 text-right font-mono">{{ $b->quantity }}</td>
                                        <td class="px-3 py-2 uppercase font-bold">{{ $b->custody_status }}</td>
                                        <td class="px-3 py-2">{{ $b->condition_notes ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-3 text-center text-slate-400">No belongings logged at intake.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-6 pt-8 text-xs">
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0B1F3A]">Resident / Client Signature</div>
                        <div class="text-slate-500">{{ $client->full_name }} &bull; Date: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0B1F3A]">Guardian / Witness Signature</div>
                        <div class="text-slate-500">Name &amp; Date: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0B1F3A]">Admitting Officer &amp; Stamp</div>
                        <div class="text-slate-500">{{ $admission->admittedByUser?->name ?? '-' }} &bull; Date: _____________</div>
                    </div>
                </div>
            @elseif($docType === 'clearance')
                @php
                    $balanceDue = $client->outstandingBalance();
                    $heldBelongings = $admission->belongings->where('custody_status', 'held_in_safe')->count();
                    $stayDays = $admission->stayDayCount();
                @endphp
                <div class="p-4 rounded-xl bg-teal-50 border border-teal-200 text-xs sm:text-sm leading-relaxed text-[#0B1F3A]">
                    @if($sw)
                        Hati hii inathibitisha kuwa <strong>{{ $client->full_name }}</strong> (Kodi: <span class="font-mono">{{ $client->client_code }}</span>) amepata huduma na programu ya marekebisho katika kituo cha <strong>{{ $admission->centre?->name }}</strong> kuanzia <strong>{{ $admission->admitted_at?->format('Y-m-d') }}</strong> (siku {{ $stayDays }}), chini ya taratibu rasmi za SHMS.
                    @else
                        This certifies the official status and three-gate clearance verification for <strong>{{ $client->full_name }}</strong> (Client Code: <span class="font-mono">{{ $client->client_code }}</span>) admitted at <strong>{{ $admission->centre?->name }}</strong> on <strong>{{ $admission->admitted_at?->format('Y-m-d') }}</strong> ({{ $stayDays }} days in care).
                    @endif
                </div>

                <div class="grid sm:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-xl border {{ $admission->discharge_type ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold uppercase text-slate-500">1. Clinical &amp; Program Gate</div>
                        <div class="mt-2 font-bold text-sm text-[#0B1F3A] uppercase">{{ $admission->admission_status }} {{ $admission->discharge_type ? '— ' . $admission->discharge_type : '' }}</div>
                        <div class="text-slate-600 mt-1">{{ $admission->intake_notes ?: 'Admission clinical record verified on file.' }}</div>
                    </div>
                    <div class="p-4 rounded-xl border {{ $balanceDue <= 0 ? 'border-emerald-300 bg-emerald-50/50' : 'border-red-300 bg-red-50/50' }}">
                        <div class="font-bold uppercase text-slate-500">2. Financial Gate</div>
                        <div class="mt-2 font-bold font-mono text-sm {{ $balanceDue <= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                            {{ $balanceDue <= 0 ? 'CLEARED (TZS 0)' : 'BALANCE: TZS ' . number_format($balanceDue) }}
                        </div>
                        <div class="text-slate-600 mt-1">Agreement Status: {{ strtoupper($admission->billingAgreement?->financial_clearance_status ?? 'open') }}</div>
                    </div>
                    <div class="p-4 rounded-xl border {{ $heldBelongings === 0 ? 'border-emerald-300 bg-emerald-50/50' : 'border-amber-300 bg-amber-50/50' }}">
                        <div class="font-bold uppercase text-slate-500">3. Belongings Gate</div>
                        <div class="mt-2 font-bold text-sm {{ $heldBelongings === 0 ? 'text-emerald-700' : 'text-amber-800' }}">
                            {{ $heldBelongings === 0 ? 'ALL RETURNED / NONE HELD' : $heldBelongings . ' ITEM(S) STILL IN SAFE' }}
                        </div>
                        <div class="text-slate-600 mt-1">Total logged items: {{ $admission->belongings->count() }}</div>
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-6 pt-10 text-xs">
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0B1F3A]">Resident / Client Sign-off</div>
                        <div class="text-slate-500">{{ $client->full_name }} &bull; Date: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0B1F3A]">Head Supervisor Clearance</div>
                        <div class="text-slate-500">Signature &amp; Date: _____________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-2">
                        <div class="font-bold text-[#0B1F3A]">Centre Manager / Director Stamp</div>
                        <div class="text-slate-500">Authorized Sign &amp; Official Seal</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
