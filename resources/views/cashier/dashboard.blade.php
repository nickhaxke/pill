@extends('layouts.app')

@section('title', __('shms.cash_dashboard_title') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $intakeIdsShown = [];
    $todayDate = today();
    $aging = $agingStats ?? ['not_invoiced' => 0, 'current' => 0, 'overdue_30' => 0, 'overdue_60' => 0, 'payment_plan' => 0, 'overdue_amount' => 0];
    $debtorCount = $approvedIntakesAwaitingFinance->count() + ($openDebtorInvoices instanceof \Illuminate\Pagination\LengthAwarePaginator ? $openDebtorInvoices->total() : $openDebtorInvoices->count());
    $activeFilter = $debtFilter ?? 'all';
    $qSearch = $search ?? '';
@endphp

<div class="max-w-7xl mx-auto space-y-4 pb-12">
    {{-- Compact Enterprise Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap">
            <h1 class="text-xl font-bold text-[#0F172A]">{{ __('shms.cash_dashboard_title') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-semibold text-slate-600">{{ today()->format('d M Y') }}</span>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if($activeShift)
                <a href="{{ route('cashier.shifts.show', $activeShift) }}" class="px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold hover:bg-emerald-100">
                    Shift Open: <span class="font-mono font-bold">{{ $activeShift->shift_no }}</span>
                </a>
            @else
                <a href="{{ route('cashier.shifts.index') }}" class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-300 text-[#D97706] font-bold hover:bg-amber-100">
                    Open Shift &rarr;
                </a>
            @endif
            <button type="button" onclick="openShmsDrawer('cashierGenerateMonthlyDrawer')"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-semibold cursor-pointer">
                {{ __('shms.bill_generate_monthly') }}
            </button>
            <a href="{{ route('cashier.payments.create') }}" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold">
                + {{ __('shms.cash_collect_payment') }}
            </a>
        </div>
    </div>

    {{-- Clean Cashier Sub-Navigation Strip --}}
    <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 pb-2.5 text-xs">
        <a href="{{ route('cashier.dashboard') }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold">Madeni &amp; Overview</a>
        <a href="{{ route('cashier.payments.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_history') }}</a>
        <a href="{{ route('cashier.receipts.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_receipts') }}</a>
        <a href="{{ route('cashier.deposits.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_deposits') }}</a>
        <a href="{{ route('cashier.refunds.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_refunds') }}</a>
        <a href="{{ route('cashier.shifts.index') }}" class="px-3 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium">{{ __('shms.cash_shifts') }}</a>
        @if(auth()->user()->hasPermission('settings.finance'))
            <a href="{{ route('settings.center.show', 'tariffs') }}" class="ml-auto px-3 py-1.5 rounded-lg text-[#0D9488] hover:bg-teal-50 font-semibold">Service Tariffs (Settings) &rarr;</a>
        @endif
    </div>

    {{-- 4 Clean Executive Financial KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">{{ __('shms.cash_total_revenue_today') }}</div>
            <div class="mt-1.5 font-mono text-xl font-extrabold text-[#0F172A]">{{ $currency }} {{ number_format($summary['total_revenue_today'], 0) }}</div>
            <div class="mt-1 text-[11px] text-[#0D9488] font-medium">{{ __('shms.cash_excludes_deposits') }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Total Unpaid (Madeni)</div>
            <div class="mt-1.5 font-mono text-xl font-extrabold text-[#D97706]">{{ $currency }} {{ number_format($summary['outstanding_receivables'] ?? 0, 0) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">{{ $debtorCount }} client(s) matching current view</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Overdue Balances</div>
            <div class="mt-1.5 font-mono text-xl font-extrabold {{ ($aging['overdue_amount'] ?? 0) > 0 ? 'text-[#DC2626]' : 'text-emerald-700' }}">
                {{ $currency }} {{ number_format((float) ($aging['overdue_amount'] ?? 0), 0) }}
            </div>
            <div class="mt-1 text-[11px] text-slate-500">31–60d: <strong>{{ $aging['overdue_30'] }}</strong> &middot; 60+d: <strong class="text-[#DC2626]">{{ $aging['overdue_60'] }}</strong></div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">{{ __('shms.cash_total_liabilities_held') }}</div>
            <div class="mt-1.5 font-mono text-xl font-extrabold text-slate-700">{{ $currency }} {{ number_format($summary['total_liabilities_held'], 0) }}</div>
            <div class="mt-1 text-[11px] text-slate-500">{{ __('shms.cash_liability_not_income') }}</div>
        </div>
    </div>

    {{-- Chart #3 (Payment Method Mix Donut) + 7-Day Collections Bar --}}
    <div class="grid md:grid-cols-2 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center justify-between mb-2.5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ __('shms.cash_method_summary') }}</h2>
                <span class="font-mono text-[11px] text-slate-400">MTD</span>
            </div>
            @php
                $mixTotal = collect($paymentMixSegments ?? [])->sum('value');
            @endphp
            <x-charts.donut
                :segments="$paymentMixSegments ?? []"
                :centerValue="$mixTotal >= 1000000 ? round($mixTotal/1000000, 1).'M' : ($mixTotal >= 1000 ? round($mixTotal/1000).'k' : number_format($mixTotal))"
                :centerLabel="$currency"
                :size="92"
            />
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <div class="flex items-center justify-between mb-2.5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#0F172A]">{{ $sw ? 'Makusanyo ya Siku 7' : '7-Day Collections' }}</h2>
                <span class="font-mono text-[11px] text-slate-400">{{ $currency }}</span>
            </div>
            <x-charts.bar-group :items="$collections7dBars ?? []" mode="vertical" :height="98" />
        </div>
    </div>

    {{-- Search + Debtor Aging Filter Bar --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-3.5 space-y-3 text-xs">
        <form method="GET" action="{{ route('cashier.dashboard') }}" class="flex flex-wrap items-center gap-2">
            @if($activeFilter !== 'all')<input type="hidden" name="filter" value="{{ $activeFilter }}">@endif
            <input type="search" name="q" value="{{ $qSearch }}" placeholder="{{ $sw ? 'Tafuta mteja kwa jina, SH code, simu au namba ya invoice...' : 'Search client by name, SH code, phone, or invoice #...' }}"
                   class="flex-1 min-w-[240px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs focus:border-[#0D9488] outline-none">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">Search</button>
            @if($qSearch !== '' || $activeFilter !== 'all')
                <a href="{{ route('cashier.dashboard') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50">Reset</a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $debtPills = [
                    'all' => ['label' => 'All Unpaid', 'count' => null, 'tone' => 'slate'],
                    'not_invoiced' => ['label' => 'Not Invoiced', 'count' => $aging['not_invoiced'], 'tone' => 'amber'],
                    'current' => ['label' => 'Current (0–30d)', 'count' => $aging['current'], 'tone' => 'teal'],
                    'overdue_30' => ['label' => 'Overdue (31–60d)', 'count' => $aging['overdue_30'], 'tone' => 'amber'],
                    'overdue_60' => ['label' => 'Critical (60+d)', 'count' => $aging['overdue_60'], 'tone' => 'red'],
                    'payment_plan' => ['label' => 'Payment Plans', 'count' => $aging['payment_plan'], 'tone' => 'slate'],
                ];
            @endphp
            @foreach($debtPills as $pKey => $pMeta)
                @php $isAct = $activeFilter === $pKey; @endphp
                <a href="{{ route('cashier.dashboard', array_filter(['filter' => $pKey === 'all' ? null : $pKey, 'q' => $qSearch ?: null])) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-semibold transition {{ $isAct ? 'bg-[#0F172A] text-white' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                    <span>{{ $pMeta['label'] }}</span>
                    @if($pMeta['count'] !== null)
                        <span class="px-1.5 py-0.5 rounded font-mono text-[10px] font-bold {{ $isAct ? 'bg-white/20 text-white' : ($pMeta['tone'] === 'red' && $pMeta['count'] > 0 ? 'bg-red-100 text-[#DC2626]' : 'bg-white text-slate-600') }}">
                            {{ $pMeta['count'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    {{-- Unified Full-Width Debtors & Pending Billing Table --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden text-xs">
        <div class="px-5 py-3 bg-slate-50/80 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-[#0F172A]">Clients &amp; Unpaid Balances (Wateja Wanaodaiwa)</h2>
            <span class="text-[11px] text-slate-500">Unpaid balances never block Room/Bed after Doctor clearance — tracked live here.</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Client</th>
                        <th class="px-3 py-3">Stage &amp; Scheme</th>
                        <th class="px-3 py-3">Services / Invoice</th>
                        <th class="px-3 py-3 text-right">Balance Due</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($approvedIntakesAwaitingFinance as $ai)
                        @php
                            $intakeIdsShown[] = $ai->id;
                            $validInvs = $ai->billingAgreement ? $ai->billingAgreement->invoices->whereNotIn('status', ['voided', 'waived']) : collect();
                            $primaryInv = $validInvs->first();
                            $caseTotal = (float) $validInvs->sum('net_total');
                            $casePaid = (float) $validInvs->sum('amount_paid');
                            $caseDue = (float) $validInvs->sum(fn ($i) => $i->balanceDue());
                            $itemNames = $validInvs->flatMap(fn ($i) => $i->items->pluck('description'))->take(2)->implode(', ');
                            $schemeTag = match ($ai->billingAgreement?->payer_mode) {
                                'partial_sponsor' => 'Partial Sponsor',
                                'full_sponsor' => 'Full Sponsor',
                                default => $ai->billingAgreement ? 'Family Self-Pay' : 'No Scheme Yet',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-[#0F172A]">
                                    {{ $ai->client?->full_name }}
                                    @if($ai->hasValidEmergencyBypass())
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[9.5px] font-bold">EMERGENCY BYPASS</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $ai->client?->client_code }} &middot; {{ $ai->centre?->code }} &middot; {{ $ai->intake_ref }}</div>
                            </td>
                            <td class="px-3 py-3.5 space-y-1">
                                <div>
                                    @if($ai->admission?->bed)
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold text-[10.5px]">Admitted ({{ $ai->admission->bed->displayLabel() }})</span>
                                    @elseif($ai->hasValidDoctorClearance())
                                        <span class="px-2 py-0.5 rounded bg-teal-50 text-[#0F766E] border border-teal-200 font-semibold text-[10.5px]">Doctor Cleared</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10.5px]">{{ $ai->stageLabel() }}</span>
                                    @endif
                                </div>
                                <div class="text-[10.5px] text-slate-500">{{ $schemeTag }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-slate-600">
                                @if($ai->billingAgreement)
                                    <div class="truncate max-w-[260px] font-medium text-slate-800" title="{{ $itemNames }}">{{ $itemNames ?: 'Residential Admission Bill' }}</div>
                                    <div class="font-mono text-[10.5px] text-slate-400">Billed: {{ $currency }} {{ number_format($caseTotal, 0) }} &middot; Paid: {{ $currency }} {{ number_format($casePaid, 0) }}</div>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-[#D97706] font-semibold text-[10.5px]">Not invoiced yet</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold {{ $caseDue > 0 || !$ai->billingAgreement ? 'text-[#D97706]' : 'text-emerald-700' }}">
                                {{ $ai->billingAgreement ? $currency . ' ' . number_format($caseDue, 0) : 'Pending Bill' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @php
                                    $quickPayIntake = ($primaryInv && $primaryInv->balanceDue() > 0) ? [
                                        'invoice_id' => $primaryInv->id,
                                        'invoice_no' => $primaryInv->invoice_no,
                                        'client_name' => $ai->client?->full_name,
                                        'client_code' => $ai->client?->client_code,
                                        'balance' => round($primaryInv->balanceDue(), 2),
                                        'payer_name' => $ai->client?->full_name,
                                        'centre_id' => $ai->centre_id,
                                    ] : null;
                                @endphp
                                <div class="inline-flex items-center gap-1.5">
                                    @if($quickPayIntake)
                                        <button type="button" onclick='openQuickPayDrawer(@json($quickPayIntake))'
                                                class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                            Pay
                                        </button>
                                    @endif
                                    @if($primaryInv)
                                        <a href="{{ route('cashier.invoices.show', $primaryInv) }}" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0F172A] text-slate-700 font-semibold">
                                            Invoice
                                        </a>
                                    @endif
                                    <a href="{{ route('cashier.payments.create', ['intake_id' => $ai->id]) }}" class="px-2.5 py-1.5 rounded-lg {{ $quickPayIntake ? 'border border-slate-200 bg-white hover:border-[#0F172A] text-slate-700' : 'bg-[#0D9488] hover:bg-[#0F766E] text-white' }} font-semibold">
                                        {{ $quickPayIntake ? 'Bill' : 'Setup Bill →' }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @foreach($openDebtorInvoices as $inv)
                        @if($inv->agreement?->admission_intake_id && in_array($inv->agreement->admission_intake_id, $intakeIdsShown, true))
                            @continue
                        @endif
                        @php
                            $itemNames = $inv->items->pluck('description')->take(2)->implode(', ');
                            $daysPast = ($inv->due_date && $inv->due_date->isPast()) ? (int) $inv->due_date->diffInDays($todayDate) : 0;
                            $schemeTag = match ($inv->agreement?->payer_mode) {
                                'partial_sponsor' => 'Partial Sponsor',
                                'full_sponsor' => 'Full Sponsor',
                                default => 'Family Self-Pay',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-[#0F172A]">{{ $inv->client?->full_name }}</div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $inv->client?->client_code }} &middot; {{ $inv->centre?->code }} &middot; {{ $inv->invoice_no }}</div>
                            </td>
                            <td class="px-3 py-3.5 space-y-1">
                                <div>
                                    @if($inv->client?->activeAdmission?->bed)
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold text-[10.5px]">Resident ({{ $inv->client->activeAdmission->bed->displayLabel() }})</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10.5px]">Open Account</span>
                                    @endif
                                    @if($daysPast > 60)
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-red-100 text-[#DC2626] font-mono text-[10px] font-bold">{{ $daysPast }}d overdue</span>
                                    @elseif($daysPast > 0)
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-mono text-[10px] font-bold">{{ $daysPast }}d overdue</span>
                                    @endif
                                </div>
                                <div class="text-[10.5px] text-slate-500">{{ $schemeTag }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-slate-600">
                                <div class="truncate max-w-[260px] font-medium text-slate-800" title="{{ $itemNames }}">{{ $itemNames ?: 'Invoice ' . $inv->invoice_no }}</div>
                                <div class="font-mono text-[10.5px] text-slate-400">Billed: {{ $currency }} {{ number_format((float) $inv->net_total, 0) }} &middot; Paid: {{ $currency }} {{ number_format((float) $inv->amount_paid, 0) }}</div>
                            </td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold {{ $daysPast > 60 ? 'text-[#DC2626]' : 'text-[#D97706]' }}">
                                {{ $currency }} {{ number_format($inv->balanceDue(), 0) }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @php
                                    $quickPayInv = [
                                        'invoice_id' => $inv->id,
                                        'invoice_no' => $inv->invoice_no,
                                        'client_name' => $inv->client?->full_name,
                                        'client_code' => $inv->client?->client_code,
                                        'balance' => round($inv->balanceDue(), 2),
                                        'payer_name' => $inv->client?->full_name,
                                        'centre_id' => $inv->centre_id,
                                    ];
                                @endphp
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" onclick='openQuickPayDrawer(@json($quickPayInv))'
                                            class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                        Pay
                                    </button>
                                    <a href="{{ route('cashier.invoices.show', $inv) }}" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0F172A] text-slate-700 font-semibold">
                                        Invoice
                                    </a>
                                    <a href="{{ route('cashier.payments.create', ['client_id' => $inv->client_id]) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:border-[#0F172A] text-slate-700 font-semibold">
                                        Bill
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if($debtorCount === 0)
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                <div class="text-sm font-bold text-[#0F172A]">All Clear &#10003;</div>
                                <p class="text-xs text-slate-500 mt-1">No unpaid balances or pending invoices matching this filter.</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($openDebtorInvoices instanceof \Illuminate\Pagination\LengthAwarePaginator && $openDebtorInvoices->hasPages())
            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="text-slate-500">{{ $openDebtorInvoices->firstItem() }}–{{ $openDebtorInvoices->lastItem() }} / {{ $openDebtorInvoices->total() }}</span>
                {{ $openDebtorInvoices->links() }}
            </div>
        @endif
    </div>

    {{-- Approved Refunds Ready to Disburse (Only shown if pending) --}}
    @if($pendingApprovedRefunds->isNotEmpty())
        <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-950">
            <span><strong>{{ $pendingApprovedRefunds->count() }}</strong> approved refund(s) awaiting payout.</span>
            <a href="{{ route('cashier.refunds.index') }}" class="font-bold underline">Go to Refunds &rarr;</a>
        </div>
    @endif
    {{-- Generate Monthly Bills Slide-Over Drawer --}}
    <div id="cashierGenerateMonthlyDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="cashierGenerateMonthlyDrawer-title">
        <div onclick="closeShmsDrawer('cashierGenerateMonthlyDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="cashierGenerateMonthlyDrawer-title" class="text-sm font-bold text-[#0F172A]">{{ __('shms.bill_generate_monthly') }}</h2>
                <button type="button" onclick="closeShmsDrawer('cashierGenerateMonthlyDrawer')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>
            <form method="POST" action="{{ route('billing.generate-monthly') }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                @csrf
                <div class="p-3.5 rounded-xl bg-teal-50 border border-teal-200 text-teal-900">
                    Generates monthly residential invoices for up to <strong class="font-mono">{{ $monthlyPreviewCount ?? 0 }}</strong> active resident(s) in your scoped centre(s). Already-billed residents for the selected month are automatically skipped (idempotent).
                </div>
                <div>
                    <label for="cashierBillingMonth" class="block font-semibold text-slate-700 mb-1">Billing Month *</label>
                    <input id="cashierBillingMonth" type="month" name="billing_period" value="{{ now()->format('Y-m') }}" required
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono focus:border-[#0D9488] outline-none">
                </div>
                <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('cashierGenerateMonthlyDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Generate Invoices</button>
                </div>
            </form>
        </div>
    </div>
    {{-- Quick Pay Slide-Over Drawer (Pay right from the Debtors List without leaving the page!) --}}
    <div id="cashierQuickPayDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="cashierQuickPayDrawer-title">
        <div onclick="closeShmsDrawer('cashierQuickPayDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="h-14 px-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 id="cashierQuickPayDrawer-title" class="text-sm font-bold text-[#0F172A]">Receive &amp; Confirm Payment</h2>
                    <div id="qpClientMeta" class="text-[11px] font-mono text-[#0D9488] font-semibold"></div>
                </div>
                <button type="button" onclick="closeShmsDrawer('cashierQuickPayDrawer')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">&times;</button>
            </div>

            @if(!$activeShift)
                <form method="POST" action="{{ route('cashier.shifts.open') }}" class="p-5 space-y-4 text-xs">
                    @csrf
                    <input id="qpShiftCentreId" type="hidden" name="centre_id" value="{{ $accessibleCentres->first()?->id ?? 1 }}">
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 space-y-1">
                        <div class="font-bold">Open your Cashier Shift first</div>
                        <p class="text-[11px]">To confirm cash or mobile money payments with accountability, open today's shift below.</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Opening Cash Float ({{ $currency }}) *</label>
                        <input type="number" name="opening_cash" value="0" min="0" step="1000" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('cashierQuickPayDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#D97706] hover:bg-amber-700 text-white font-bold cursor-pointer">Open Shift Now</button>
                    </div>
                </form>
            @else
                <form method="POST" action="{{ route('cashier.payments.store') }}" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                    @csrf
                    <input id="qpInvoiceId" type="hidden" name="invoice_id" value="">

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Invoice Balance Due</div>
                            <div id="qpBalanceDisplay" class="font-mono text-lg font-extrabold text-[#D97706] mt-0.5"></div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Confirmed By</div>
                            <div class="font-bold text-[#0F172A] mt-0.5">{{ auth()->user()->name }}</div>
                            <div class="font-mono text-[10px] text-emerald-700">{{ $activeShift->shift_no }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Amount Received ({{ $currency }}) *</label>
                            <input id="qpAmount" type="number" name="amount" step="0.01" min="0.01" required class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold focus:border-[#0D9488] outline-none">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Payment Method *</label>
                            <select name="payment_method" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                <option value="cash">Cash</option>
                                <option value="mpesa">M-Pesa</option>
                                <option value="mixx">Mixx by Yas</option>
                                <option value="airtel">Airtel Money</option>
                                <option value="bank">Bank Transfer</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Payer Name *</label>
                        <input id="qpPayerName" type="text" name="payer_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-[#0D9488] outline-none">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Reference # (M-Pesa / Bank — Optional for Cash)</label>
                        <input type="text" name="reference_no" placeholder="e.g. QK48F29A10" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Notes</label>
                        <input type="text" name="notes" placeholder="Optional payment note..." class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('cashierQuickPayDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Confirm Payment</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script>
    function openQuickPayDrawer(cfg) {
        document.getElementById('qpClientMeta').textContent = (cfg.client_name || '') + ' · ' + (cfg.invoice_no || '');
        const invEl = document.getElementById('qpInvoiceId');
        if (invEl) {
            invEl.value = cfg.invoice_id;
            document.getElementById('qpBalanceDisplay').textContent = @json($currency) + ' ' + Number(cfg.balance || 0).toLocaleString();
            const amtEl = document.getElementById('qpAmount');
            amtEl.value = Number(cfg.balance || 0).toFixed(2);
            amtEl.max = Number(cfg.balance || 0).toFixed(2);
            document.getElementById('qpPayerName').value = cfg.payer_name || cfg.client_name || '';
        }
        const cEl = document.getElementById('qpShiftCentreId');
        if (cEl && cfg.centre_id) cEl.value = cfg.centre_id;
        openShmsDrawer('cashierQuickPayDrawer');
    }
    </script>

    @include('cashier.partials.payment-confirmed-modal')
</div>
@endsection
