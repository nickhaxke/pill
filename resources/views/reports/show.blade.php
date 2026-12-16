@extends('layouts.app')

@section('title', $code . ' Report — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canSeePsychNotes = auth()->user()->roleEnum()->canViewConfidentialPsychologyNotes();
@endphp
<div class="max-w-6xl mx-auto space-y-5 pb-16 lg:pb-6">
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('reports.hub') }}" class="text-xs font-semibold text-[#0B1F3A] hover:underline">&larr; {{ __('shms.nav_reports') }}</a>
        <div class="flex items-center gap-2">
            @if(in_array($code, ['RPT-12', 'RPT-16', 'RPT-19', 'RPT-20'], true))
                <a href="{{ route('reports.csv', $code) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-mono font-bold hover:bg-slate-50">
                    &#11015; Export CSV
                </a>
            @endif
            <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">
                &#128424; {{ $sw ? 'Chapisha Ripoti (A4)' : 'Print Report (A4)' }}
            </button>
        </div>
    </div>

    <div class="bg-white border-2 border-[#0B1F3A] rounded-2xl overflow-hidden shadow-sm">
        <div class="bg-[#0B1F3A] text-white p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-xs font-mono text-teal-300 uppercase tracking-widest">Official SHMS Report &bull; {{ $code }}</div>
                <h1 class="text-xl font-extrabold mt-0.5">Sober House Clinical & Operations HMIS</h1>
            </div>
            <div class="text-right text-xs font-mono text-slate-300">
                <div>Generated: {{ now()->format('Y-m-d H:i') }}</div>
                <div>By: {{ auth()->user()->name }}</div>
            </div>
        </div>

        <div class="p-5 overflow-x-auto text-xs sm:text-sm">
            @if(in_array($code, ['RPT-02', 'RPT-03'], true))
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Admission No</th><th class="py-2 px-3">Client</th><th class="py-2 px-3">Centre / Bed</th><th class="py-2 px-3">Belongings</th><th class="py-2 px-3">Status</th><th class="py-2 px-3 text-right no-print">Document</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payload as $adm)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold">{{ $adm->admission_code }}</td>
                                <td class="py-2 px-3">
                                    @if($adm->client)
                                        <a href="{{ route('clients.show', $adm->client) }}" class="font-semibold text-[#0B1F3A] hover:underline">{{ $adm->client->full_name }}</a>
                                        <span class="font-mono text-xs text-slate-500">({{ $adm->client->client_code }})</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3">{{ $adm->centre?->name }} / {{ $adm->bed?->displayLabel() ?? '-' }}</td>
                                <td class="py-2 px-3 font-mono">{{ $adm->belongings->count() }} item(s)</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $adm->admission_status }}</td>
                                <td class="py-2 px-3 text-right no-print">
                                    <a href="{{ $code === 'RPT-02' ? route('reports.client.intake', $adm) : route('reports.client.clearance', $adm) }}" class="inline-block px-2.5 py-1 rounded bg-[#0D9488] text-white text-xs font-bold hover:bg-[#0F766E]">
                                        {{ $code === 'RPT-02' ? ($sw ? 'Fomu (A4)' : 'Print Sheet') : ($sw ? 'Cheti (A4)' : 'Clearance Cert') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400">No records.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif(in_array($code, ['RPT-04', 'RPT-05'], true))
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Code</th><th class="py-2 px-3">Centre</th><th class="py-2 px-3">Region / Tier</th><th class="py-2 px-3 text-right">Occupancy / Capacity</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $c)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold">{{ $c->code }}</td>
                                <td class="py-2 px-3 font-semibold text-[#0B1F3A]">{{ $c->name }}</td>
                                <td class="py-2 px-3">{{ $c->region }} &bull; {{ strtoupper($c->tier) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold">{{ $c->active_admissions_count }} / {{ $c->bed_capacity }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-06')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Date / Shift</th><th class="py-2 px-3">Centre</th><th class="py-2 px-3">Client</th><th class="py-2 px-3">Status</th><th class="py-2 px-3">Recorded By</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $rc)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $rc->roll_date?->format('Y-m-d') }} ({{ $rc->shift }})</td>
                                <td class="py-2 px-3">{{ $rc->centre?->name }}</td>
                                <td class="py-2 px-3">{{ $rc->client?->full_name }}</td>
                                <td class="py-2 px-3 uppercase font-bold {{ $rc->status === 'absent_missing' ? 'text-red-600' : 'text-emerald-700' }}">{{ $rc->status }}</td>
                                <td class="py-2 px-3">{{ $rc->recorder?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-07')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Date</th><th class="py-2 px-3">Client</th><th class="py-2 px-3">Category / Severity</th><th class="py-2 px-3">Summary</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $bi)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $bi->occurred_at?->format('Y-m-d H:i') }}</td>
                                <td class="py-2 px-3">{{ $bi->client?->full_name }} ({{ $bi->centre?->name }})</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $bi->category }} / {{ $bi->severity }}</td>
                                <td class="py-2 px-3">
                                    <span class="font-bold text-[#0B1F3A]">{{ $bi->title }}</span>
                                    @if($bi->description)<div class="text-xs text-slate-600">{{ $bi->description }}</div>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-08')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Date / Slot</th><th class="py-2 px-3">Client</th><th class="py-2 px-3">Medication</th><th class="py-2 px-3">MAR Status</th><th class="py-2 px-3">Nurse</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $mar)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $mar->scheduled_date?->format('Y-m-d') }} ({{ $mar->slot }})</td>
                                <td class="py-2 px-3">{{ $mar->client?->full_name }}</td>
                                <td class="py-2 px-3 font-semibold">{{ $mar->prescription?->drug_name }} {{ $mar->prescription?->dosage }}</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $mar->status }}</td>
                                <td class="py-2 px-3">{{ $mar->nurse?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-09')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Tested Date</th><th class="py-2 px-3">Client</th><th class="py-2 px-3">Test Type</th><th class="py-2 px-3">Facility / Summary</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $lab)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $lab->tested_at?->format('Y-m-d') }}</td>
                                <td class="py-2 px-3">{{ $lab->client?->full_name }}</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $lab->test_type }}</td>
                                <td class="py-2 px-3">{{ $lab->facility_name ?: 'On-site' }} — {{ $lab->result_summary }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-10')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Date</th><th class="py-2 px-3">Client</th><th class="py-2 px-3">Risk / Progress</th><th class="py-2 px-3">Summary</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $ts)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $ts->session_date?->format('Y-m-d') }}</td>
                                <td class="py-2 px-3">{{ $ts->client?->full_name }} ({{ $ts->psychologist?->name }})</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $ts->relapse_risk }} risk &bull; {{ $ts->progress_score }}/5</td>
                                <td class="py-2 px-3">
                                    {{ $ts->parent_safe_summary }}
                                    @if($canSeePsychNotes)
                                        <div class="text-[11px] text-red-800 mt-1"><strong>Confidential Note:</strong> {{ $ts->confidential_clinical_notes }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif(in_array($code, ['RPT-11', 'RPT-12'], true))
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2 px-3">Invoice / Status</th>
                            <th class="py-2 px-3">Client / Centre</th>
                            <th class="py-2 px-3">Due / Aging</th>
                            <th class="py-2 px-3 text-right">Net Total</th>
                            <th class="py-2 px-3 text-right">Paid</th>
                            <th class="py-2 px-3 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @forelse($payload as $inv)
                            @php
                                $daysPastDue = $inv->due_date && $inv->due_date->isPast() && $inv->balanceDue() > 0 ? (int) $inv->due_date->diffInDays(now()) : 0;
                            @endphp
                            <tr>
                                <td class="py-2 px-3">
                                    <div class="font-bold text-[#0B1F3A]">{{ $inv->invoice_no }}</div>
                                    <span class="text-[10px] uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">{{ $inv->status }}</span>
                                </td>
                                <td class="py-2 px-3 font-sans">
                                    @if($inv->client)
                                        <a href="{{ route('reports.client.statement', $inv->client) }}" class="font-semibold text-[#0B1F3A] hover:underline">{{ $inv->client->full_name }}</a>
                                    @else
                                        -
                                    @endif
                                    <div class="text-[11px] text-slate-500">{{ $inv->centre?->name }} &bull; {{ ucfirst($inv->payer_type ?? 'family') }}</div>
                                </td>
                                <td class="py-2 px-3 text-xs">
                                    <div>{{ $inv->due_date?->format('Y-m-d') ?? '-' }}</div>
                                    @if($daysPastDue > 0)
                                        <span class="text-[10px] font-bold text-red-600">{{ $daysPastDue }}d overdue</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-right">{{ number_format($inv->net_total) }}</td>
                                <td class="py-2 px-3 text-right text-emerald-700">{{ number_format($inv->amount_paid) }}</td>
                                <td class="py-2 px-3 text-right font-bold text-red-700">{{ number_format($inv->balanceDue()) }} TZS</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400 font-sans">No unpaid or matching invoices found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($code === 'RPT-13')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Shift No</th><th class="py-2 px-3">Centre / Cashier</th><th class="py-2 px-3 text-right">Cash</th><th class="py-2 px-3 text-right">Mobile/Bank</th><th class="py-2 px-3 text-right">Variance</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @foreach($payload as $sh)
                            <tr>
                                <td class="py-2 px-3 font-bold">{{ $sh->shift_no }}</td>
                                <td class="py-2 px-3 font-sans">{{ $sh->centre?->name }} — {{ $sh->cashier?->name }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($sh->cash_collected) }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($sh->mobile_collected + $sh->bank_collected) }}</td>
                                <td class="py-2 px-3 text-right font-bold">{{ number_format($sh->variance_amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-14')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Client / Invoice</th><th class="py-2 px-3">Type</th><th class="py-2 px-3 text-right">Amount</th><th class="py-2 px-3">Reason</th><th class="py-2 px-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $adj)
                            <tr>
                                <td class="py-2 px-3">{{ $adj->client?->full_name }} ({{ $adj->invoice?->invoice_no }})</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $adj->adjustment_type }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ number_format($adj->amount) }} TZS</td>
                                <td class="py-2 px-3">{{ $adj->reason }}</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $adj->status }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-15')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Date / Slot</th><th class="py-2 px-3">Centre</th><th class="py-2 px-3">Menu</th><th class="py-2 px-3 text-right">Portions / Headcount</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $ml)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $ml->meal_date?->format('Y-m-d') }} ({{ $ml->meal_slot }})</td>
                                <td class="py-2 px-3">{{ $ml->centre?->name }}</td>
                                <td class="py-2 px-3">{{ $ml->menu_description }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ $ml->portions_served }} / {{ $ml->active_headcount }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-16')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">SKU</th><th class="py-2 px-3">Item & Store</th><th class="py-2 px-3 text-right">Stock</th><th class="py-2 px-3 text-right">Valuation (TZS)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @foreach($payload as $it)
                            <tr>
                                <td class="py-2 px-3 font-bold">{{ $it->sku }}</td>
                                <td class="py-2 px-3 font-sans">{{ $it->item_name }} ({{ strtoupper($it->store_category) }} • {{ $it->centre?->name }})</td>
                                <td class="py-2 px-3 text-right {{ $it->isLowStock() ? 'text-red-600 font-bold' : '' }}">{{ number_format($it->current_stock, 1) }} {{ $it->unit }}</td>
                                <td class="py-2 px-3 text-right font-bold">{{ number_format($it->stockValue()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-17')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Date</th><th class="py-2 px-3">Item / Centre</th><th class="py-2 px-3">Type</th><th class="py-2 px-3 text-right">Qty</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $mv)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $mv->moved_at?->format('Y-m-d H:i') }}</td>
                                <td class="py-2 px-3">{{ $mv->item?->item_name }} ({{ $mv->centre?->name }})</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ str_replace('_', ' ', $mv->movement_type) }}</td>
                                <td class="py-2 px-3 text-right font-mono">{{ number_format($mv->quantity, 1) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-18')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Ticket</th><th class="py-2 px-3">Centre / Title</th><th class="py-2 px-3">Urgency</th><th class="py-2 px-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payload as $t)
                            <tr>
                                <td class="py-2 px-3 font-mono font-bold">{{ $t->ticket_no }}</td>
                                <td class="py-2 px-3">{{ $t->title }} ({{ $t->centre?->name }})</td>
                                <td class="py-2 px-3 uppercase font-bold">{{ $t->urgency }}</td>
                                <td class="py-2 px-3 uppercase">{{ str_replace('_', ' ', $t->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-19')
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2 px-3">Req No</th><th class="py-2 px-3">Centre / Title</th><th class="py-2 px-3">Status</th><th class="py-2 px-3 text-right">Disbursed</th><th class="py-2 px-3 text-right">Actual Spent</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @foreach($payload as $r)
                            <tr>
                                <td class="py-2 px-3 font-bold">{{ $r->req_no }}</td>
                                <td class="py-2 px-3 font-sans">{{ $r->title }} ({{ $r->centre?->name }})</td>
                                <td class="py-2 px-3 uppercase">{{ $r->status }}</td>
                                <td class="py-2 px-3 text-right">{{ number_format($r->disbursement?->disbursed_amount ?? 0) }}</td>
                                <td class="py-2 px-3 text-right font-bold">{{ number_format($r->disbursement?->retirement?->actual_spent ?? 0) }} TZS</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($code === 'RPT-20')
                <div class="space-y-4">
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-xs text-slate-500 font-semibold uppercase">Total Cumulative Admissions</div>
                            <div class="text-2xl font-extrabold font-mono text-[#0B1F3A]">{{ $payload['admissions']->count() }}</div>
                        </div>
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                            <div class="text-xs text-emerald-800 font-semibold uppercase">Total Collected Revenue</div>
                            <div class="text-2xl font-extrabold font-mono text-emerald-800">{{ number_format($payload['revenue']) }} TZS</div>
                        </div>
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200">
                            <div class="text-xs text-amber-800 font-semibold uppercase">Approved Ops Expenses</div>
                            <div class="text-2xl font-extrabold font-mono text-amber-900">{{ number_format($payload['expenses']) }} TZS</div>
                        </div>
                    </div>
                    <table class="w-full text-left border border-slate-200">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr><th class="py-2 px-3">Centre</th><th class="py-2 px-3">Region</th><th class="py-2 px-3 text-right">Active Residents</th><th class="py-2 px-3 text-right">Bed Capacity</th></tr>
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

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="border border-slate-200 rounded-xl p-4">
                            <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">DCEA Gender Demographics</h3>
                            <div class="grid grid-cols-2 gap-3 text-center">
                                <div class="p-3 rounded-lg bg-slate-50">
                                    <div class="text-[11px] text-slate-500">Male</div>
                                    <div class="text-xl font-extrabold font-mono text-[#0B1F3A]">{{ $payload['male_count'] ?? 0 }}</div>
                                </div>
                                <div class="p-3 rounded-lg bg-slate-50">
                                    <div class="text-[11px] text-slate-500">Female</div>
                                    <div class="text-xl font-extrabold font-mono text-[#0B1F3A]">{{ $payload['female_count'] ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="border border-slate-200 rounded-xl p-4">
                            <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">DCEA Primary Substance Distribution</h3>
                            <div class="space-y-1.5 text-xs">
                                @forelse(($payload['substances'] ?? []) as $sub => $cnt)
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-1">
                                        <span class="font-semibold text-[#0B1F3A]">{{ $sub ?: 'Unspecified' }}</span>
                                        <span class="font-mono font-bold text-[#0F766E]">{{ $cnt }}</span>
                                    </div>
                                @empty
                                    <div class="text-slate-400">No substance data recorded yet.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
