@extends('layouts.app')

@section('title', __('shms.nav_billing') . ' — SHMS')

@section('content')
@php
    $canApprove = auth()->user()->hasPermission('finance.approve');
    $cautionToneMap = ['held' => 'border-amber-200 text-amber-800 bg-amber-50', 'refunded' => 'border-emerald-200 text-emerald-700 bg-emerald-50', 'forfeited' => 'border-rose-200 text-rose-700 bg-rose-50'];
    $cautionKeyMap = ['held' => 'caution_held', 'refunded' => 'caution_refunded', 'forfeited' => 'caution_forfeited'];
    $payerKeyMap = ['family' => 'status_family', 'sponsor' => 'status_sponsor'];
    $statusKey = fn ($s) => \Illuminate\Support\Facades\Lang::has('shms.status_' . $s) ? __('shms.status_' . $s) : ucfirst(str_replace('_', ' ', (string) $s));
@endphp

<div class="space-y-4">
    {{-- Page header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_billing') }}</h1>
            <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-mono text-xs font-bold">
                {{ __('shms.bill_with_balance', ['count' => $clientSummaries->where('unpaid_balance', '>', 0)->count()]) }}
            </span>
        </div>
        <button type="button" class="px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer" onclick="openGenerateMonthlyConfirm()">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            {{ __('shms.bill_generate_monthly') }}
        </button>
    </div>

    @if(session('success'))
        <div role="status" class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2.5 text-xs font-bold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 text-xs text-rose-800 space-y-0.5">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif
    @if(session('receipt_payment_id'))
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2.5 flex items-center justify-between text-xs">
            <span class="font-bold text-emerald-800">{{ __('shms.bill_receipt_generated') }}</span>
            <a href="{{ route('billing.receipt', session('receipt_payment_id')) }}" class="px-3 py-1.5 min-h-[32px] inline-flex items-center rounded-lg bg-emerald-600 text-white font-bold">{{ __('shms.bill_print_receipt') }}</a>
        </div>
    @endif

    {{-- Generate Monthly confirm dialog (idempotent server-side; preview count here) --}}
    <x-confirm-dialog id="generateMonthlyConfirm"
                      title="{{ __('shms.bill_generate_monthly') }}"
                      message="{{ __('shms.bill_generate_monthly_warn', ['count' => $monthlyPreviewCount]) }}"
                      confirmLabel="{{ __('shms.bill_generate_confirm') }}"
                      confirmVariant="primary"
                      cancelLabel="{{ __('shms.cancel') }}">
        <form id="generateMonthlyForm" method="POST" action="{{ route('billing.generate-monthly') }}" class="space-y-3">
            @csrf
            <div>
                <label for="generateBillingPeriod" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('shms.bill_billing_month') }}</label>
                <input id="generateBillingPeriod" type="month" name="billing_period" value="{{ now()->format('Y-m') }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-[#0D9488] outline-none">
            </div>
            <div class="p-3 rounded-lg bg-teal-50 border border-teal-200 text-xs text-teal-900">
                {{ __('shms.bill_generate_eta', ['count' => $monthlyPreviewCount, 'month' => now()->format('M Y')]) }}
            </div>
            <p class="text-[11px] text-slate-500">{{ __('shms.bill_generate_idempotent') }}</p>
        </form>
    </x-confirm-dialog>

    {{-- Billing desk layout --}}
    <div class="grid lg:grid-cols-12 gap-4 items-start">
        {{-- Balances queue --}}
        <div class="lg:col-span-4 xl:col-span-3 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="p-2.5 bg-slate-50 border-b border-slate-200 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-900">{{ __('shms.bill_client_balances') }}</span>
                    <span class="font-mono text-[11px] text-slate-500">{{ $clientSummaries->count() }}</span>
                </div>
                <label for="billing-client-filter" class="sr-only">{{ __('shms.bill_search_client') }}</label>
                <input type="search" id="billing-client-filter" placeholder="{{ __('shms.bill_search_placeholder') }}"
                       class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 min-h-[36px] text-xs">
                <div class="flex gap-0.5 text-[10px]" role="tablist" aria-label="{{ __('shms.filter') }}">
                    <button type="button" role="tab" aria-selected="true" onclick="setBillingBalanceFilter('all', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.all') }}</button>
                    <button type="button" role="tab" aria-selected="false" onclick="setBillingBalanceFilter('due', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer">{{ __('shms.arrears') }}</button>
                    <button type="button" role="tab" aria-selected="false" onclick="setBillingBalanceFilter('overdue', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer">{{ __('shms.overdue') }}</button>
                    <button type="button" role="tab" aria-selected="false" onclick="setBillingBalanceFilter('cleared', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer">{{ __('shms.bill_cleared') }}</button>
                </div>
            </div>

            <div class="overflow-x-auto lg:max-h-[70vh] lg:overflow-y-auto">
                <table class="w-full text-xs text-left" id="billing-queue-table">
                    <caption class="sr-only">{{ __('shms.bill_client_balances') }}</caption>
                    <thead class="lg:sticky lg:top-0 z-10 bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th scope="col" class="py-2 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.client') }}</th>
                            <th scope="col" class="py-2 px-3 text-right font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.balance') }}</th>
                            <th scope="col" class="py-2 px-3 text-right font-semibold text-slate-500 uppercase tracking-wider w-24">{{ __('shms.overdue') }}</th>
                            <th scope="col" class="py-2 px-3 text-center font-semibold text-slate-500 uppercase tracking-wider w-20">0–30</th>
                            <th scope="col" class="py-2 px-3 text-center font-semibold text-slate-500 uppercase tracking-wider w-20">31–60</th>
                            <th scope="col" class="py-2 px-3 text-center font-semibold text-slate-500 uppercase tracking-wider w-20">60+</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($clientSummaries as $row)
                            @php
                                $c = $row['client'];
                                $isSelected = $selectedClient && $selectedClient->id === $c->id;
                                $isOverdue = $row['overdue_balance'] > 0;
                                $balClass = $row['unpaid_balance'] > 0 ? 'text-amber-700' : 'text-emerald-700';
                            @endphp
                            <tr data-search="{{ strtolower($c->client_code . ' ' . $c->full_name . ' ' . $row['centre_name']) }}"
                                data-bal="{{ $row['unpaid_balance'] > 0 ? 'due' : 'cleared' }}"
                                data-overdue="{{ $isOverdue ? '1' : '0' }}"
                                class="billing-queue-row transition {{ $isSelected ? 'bg-teal-50/70' : 'hover:bg-slate-50' }}">
                                <td class="py-2.5 px-3">
                                    <a href="{{ route('billing.index', ['client_id' => $c->id]) }}" class="font-bold text-slate-900 hover:text-[#0F766E] {{ $isSelected ? 'text-[#0F766E]' : '' }} focus:outline-none focus:underline">{{ $c->full_name }}</a>
                                    <div class="font-mono text-[10px] text-slate-400">
                                        {{ $c->client_code }} &bull; <span title="{{ $row['centre_name'] }}">{{ $row['centre_code'] }}</span>
                                        @if($row['pocket_balance'] > 0)
                                            &bull; <span class="text-[#0F766E]">{{ __('shms.bill_pm_short') }} {{ number_format($row['pocket_balance']) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $balClass }}">
                                    {{ number_format($row['unpaid_balance']) }}
                                    <span class="ml-1 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $row['unpaid_balance'] <= 0 ? 'border-emerald-200 text-emerald-700 bg-emerald-50' : ($isOverdue ? 'border-rose-200 text-rose-700 bg-rose-50' : 'border-amber-200 text-amber-700 bg-amber-50') }}">
                                        {{ $isOverdue ? __('shms.overdue') : ($row['unpaid_balance'] <= 0 ? __('shms.clear') : __('shms.balance_due')) }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $isOverdue ? 'text-rose-700' : 'text-slate-500' }}">{{ number_format($row['overdue_balance']) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono text-slate-600 whitespace-nowrap">{{ number_format($row['aging']['current']) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono text-slate-600 whitespace-nowrap">{{ number_format($row['aging']['31_60']) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono text-slate-600 whitespace-nowrap">{{ number_format($row['aging']['60_plus']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($clients->hasPages())
                <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span class="text-slate-500">{{ __('shms.showing_range', ['from' => $clients->firstItem() ?? 0, 'to' => $clients->lastItem() ?? 0, 'total' => $clients->total()]) }}</span>
                    {{ $clients->links() }}
                </div>
            @endif
        </div>

        {{-- Selected client folio --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-4">
            @if(!$selectedClient)
                <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-slate-400 text-xs">
                    {{ __('shms.bill_select_client') }}
                </div>
            @else
                @php
                    $adm = $selectedClient->activeAdmission ?? $selectedClient->latestAdmission;
                    $agreement = $adm?->billingAgreement;
                    $totalBilled = (float) $selectedClient->invoices->where('status', '!=', 'voided')->sum('net_total');
                    $totalPaid = (float) $selectedClient->invoices->where('status', '!=', 'voided')->sum('amount_paid');
                    $outstanding = $selectedClient->outstandingBalance();
                    $pocketBalance = $selectedClient->pocketMoneyBalance();
                    $cautionAmount = $adm?->caution_money_amount ?? 0;
                    $cautionStatus = $adm?->caution_money_status ?? 'held';
                    $cautionLabel = __('shms.caution_deposit') . ' — ' . __('shms.' . ($cautionKeyMap[$cautionStatus] ?? 'caution_held'));
                @endphp

                {{-- Header card + action hierarchy --}}
                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('clients.show', $selectedClient) }}" class="text-base font-bold text-slate-900 hover:text-[#0D9488]">{{ $selectedClient->full_name }}</a>
                                <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $selectedClient->client_code }}</span>
                                @if($adm && $cautionAmount > 0)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded border {{ $cautionToneMap[$cautionStatus] ?? 'border-slate-200 text-slate-600 bg-slate-50' }} text-[11px] font-semibold">
                                        {{ $cautionLabel }}
                                        <span class="font-mono font-bold">TZS {{ number_format((float) $cautionAmount) }}</span>
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $adm?->centre?->name ?? 'OPD' }} &bull; {{ __('shms.col_payer') }}: {{ $agreement ? $statusKey($agreement->payer_mode) : __('shms.bill_standard') }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-xs">
                            <button type="button" onclick="openShmsDrawer('receivePaymentDrawer')" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                                + {{ __('shms.bill_payment') }}
                            </button>
                            <details class="relative">
                                <summary class="list-none px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold cursor-pointer select-none">
                                    {{ __('shms.actions') }}
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </summary>
                                <div class="absolute right-0 mt-1 w-48 rounded-lg border border-slate-200 bg-white shadow-lg p-1 z-30">
                                    <button type="button" onclick="this.closest('details').open=false;openShmsDrawer('postChargeDrawer')" class="w-full text-left px-2.5 py-2 rounded-md hover:bg-slate-50 font-semibold text-slate-700 cursor-pointer">+ {{ __('shms.bill_charge') }}</button>
                                    <button type="button" onclick="this.closest('details').open=false;openShmsDrawer('pocketMoneyDrawer')" class="w-full text-left px-2.5 py-2 rounded-md hover:bg-slate-50 font-semibold text-slate-700 cursor-pointer">{{ __('shms.bill_pocket_money') }}</button>
                                    @if($adm)
                                        <button type="button" onclick="this.closest('details').open=false;openShmsDrawer('billingAgreementDrawer')" class="w-full text-left px-2.5 py-2 rounded-md hover:bg-slate-50 font-semibold text-slate-700 cursor-pointer">{{ __('shms.bill_agreement') }}</button>
                                    @endif
                                </div>
                            </details>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 uppercase font-semibold">{{ __('shms.total_billed') }}</div>
                            <div class="mt-1 font-mono text-base font-bold text-slate-900">TZS {{ number_format($totalBilled) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-emerald-50/50 border border-emerald-200">
                            <div class="text-[11px] text-emerald-800 uppercase font-semibold">{{ __('shms.total_paid') }}</div>
                            <div class="mt-1 font-mono text-base font-bold text-emerald-700">TZS {{ number_format($totalPaid) }}</div>
                        </div>
                        <div class="p-3 rounded-lg border {{ $outstanding > 0 ? 'border-amber-300 bg-amber-50/50' : 'border-emerald-200 bg-emerald-50/40' }}">
                            <div class="text-[11px] text-slate-500 uppercase font-semibold">{{ __('shms.doc_balance_due') }}</div>
                            <div class="mt-1 font-mono text-base font-bold {{ $outstanding > 0 ? 'text-amber-700' : 'text-emerald-700' }}">TZS {{ number_format($outstanding) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-teal-50/50 border border-teal-200">
                            <div class="text-[11px] text-teal-800 uppercase font-semibold">{{ __('shms.bill_pocket_money') }}</div>
                            <div class="mt-1 font-mono text-base font-bold text-[#0F766E]">TZS {{ number_format($pocketBalance) }}</div>
                        </div>
                    </div>
                </div>

                {{-- Invoices --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ __('shms.bill_invoices_folio') }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->invoices->count() }}</span>
                    </div>
                    <div class="p-4 space-y-3">
                        @forelse($selectedClient->invoices as $inv)
                            @php
                                $groupedItems = $inv->items->groupBy('description');
                                $displayItems = [];
                                foreach ($groupedItems as $desc => $items) {
                                    $displayItems[] = ['description' => $desc, 'quantity' => $items->sum('quantity'), 'line_total' => $items->sum('line_total'), 'count' => $items->count()];
                                }
                            @endphp
                            <div class="border border-slate-200 rounded-xl p-3.5 space-y-2.5 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono font-bold text-slate-900">{{ $inv->invoice_no }}</span>
                                        <span class="text-slate-500">{{ $statusKey($inv->payer_type) }} &bull; <span class="font-mono">{{ $inv->billing_period }}</span></span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase border {{ in_array($inv->status, ['paid', 'closed']) ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ($inv->status === 'overdue' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-amber-200 bg-amber-50 text-amber-800') }}">{{ $statusKey($inv->status) }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 font-mono">
                                        <span>{{ __('shms.invoice_net') }}: <strong class="text-slate-900">TZS {{ number_format((float) $inv->net_total) }}</strong></span>
                                        <span class="text-emerald-700">{{ __('shms.invoice_paid') }}: <strong>TZS {{ number_format((float) $inv->amount_paid) }}</strong></span>
                                        <span class="{{ $inv->balanceDue() > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ __('shms.invoice_balance') }}: <strong class="text-slate-900">TZS {{ number_format((float) $inv->balanceDue()) }}</strong></span>
                                        @if($inv->balanceDue() > 0)
                                            <button type="button" onclick="openAdjustmentDrawer('{{ route('billing.adjustments.store', $inv) }}', '{{ $inv->invoice_no }}')"
                                                    class="font-sans px-2.5 py-1 min-h-[32px] rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                                {{ __('shms.bill_adjust') }}
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs text-left">
                                        <caption class="sr-only">{{ __('shms.bill_invoice_items', ['no' => $inv->invoice_no]) }}</caption>
                                        <thead class="bg-slate-50 border-b border-slate-100 uppercase text-[10px] text-slate-500 font-semibold">
                                            <tr>
                                                <th scope="col" class="py-1.5 px-2">{{ __('shms.col_description') }}</th>
                                                <th scope="col" class="py-1.5 px-2 text-right">{{ __('shms.col_qty') }}</th>
                                                <th scope="col" class="py-1.5 px-2 text-right">{{ __('shms.col_amount_tzs') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach($displayItems as $it)
                                                <tr>
                                                    <td class="py-1.5 px-2 font-medium text-slate-800">
                                                        {{ $it['description'] }}
                                                        @if($it['count'] > 1)
                                                            <span class="ml-1 text-[10px] font-mono text-slate-400">&times;{{ $it['count'] }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="py-1.5 px-2 text-right font-mono text-slate-500">x{{ $it['quantity'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-mono font-semibold">TZS {{ number_format((float) $it['line_total']) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-4">{{ __('shms.no_invoices') }}</p>
                        @endforelse
                    </div>
                </div>

                {{-- Pocket money + receipts --}}
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800">{{ __('shms.bill_pocket_ledger') }}</span>
                            <span class="font-mono font-bold text-[#0F766E]">TZS {{ number_format($pocketBalance) }}</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <caption class="sr-only">{{ __('shms.bill_pocket_ledger') }}</caption>
                                <thead class="bg-slate-50 border-b border-slate-100 uppercase text-[10px] text-slate-500 font-semibold">
                                    <tr>
                                        <th scope="col" class="py-2 px-3">{{ __('shms.date') }}</th>
                                        <th scope="col" class="py-2 px-3">{{ __('shms.col_description') }}</th>
                                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_amount') }}</th>
                                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.balance') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($selectedClient->pocketTransactions as $pt)
                                        <tr>
                                            <td class="px-3 py-2 font-mono text-slate-500 whitespace-nowrap">{{ $pt->created_at?->format('d M Y') }}</td>
                                            <td class="px-3 py-2 font-medium text-slate-800">{{ $pt->description }}</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold {{ $pt->txn_type === 'deposit' ? 'text-emerald-700' : 'text-amber-700' }}">
                                                {{ $pt->txn_type === 'deposit' ? '+' : '-' }}TZS {{ number_format((float) $pt->amount) }}
                                            </td>
                                            <td class="px-3 py-2 text-right font-mono text-slate-500">TZS {{ number_format((float) $pt->balance_after) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="py-5 text-center text-slate-400">{{ __('shms.bill_no_pocket') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-100 text-xs font-bold text-slate-800">{{ __('shms.receipts') }}</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <caption class="sr-only">{{ __('shms.receipts') }}</caption>
                                <thead class="bg-slate-50 border-b border-slate-100 uppercase text-[10px] text-slate-500 font-semibold">
                                    <tr>
                                        <th scope="col" class="py-2 px-3">{{ __('shms.col_receipt_no') }}</th>
                                        <th scope="col" class="py-2 px-3">{{ __('shms.col_payer') }}</th>
                                        <th scope="col" class="py-2 px-3 text-right">{{ __('shms.col_amount') }}</th>
                                        <th scope="col" class="py-2 px-3 text-right"><span class="sr-only">{{ __('shms.actions') }}</span></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($selectedClient->payments as $pay)
                                        <tr>
                                            <td class="px-3 py-2 font-mono font-bold text-slate-900 whitespace-nowrap">{{ $pay->receipt_no }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $pay->payer_name }} ({{ strtoupper($pay->payment_method) }})</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700">TZS {{ number_format((float) $pay->amount) }}</td>
                                            <td class="px-3 py-2 text-right"><a href="{{ route('billing.receipt', $pay) }}" class="text-[#0D9488] font-semibold hover:underline">{{ __('shms.print') }}</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="py-5 text-center text-slate-400">{{ __('shms.no_receipts') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Drawer 1: receive payment --}}
                <div id="receivePaymentDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="receivePaymentDrawer-title">
                    <div onclick="closeShmsDrawer('receivePaymentDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                            <h2 id="receivePaymentDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.bill_receive_payment') }}</h2>
                            <button type="button" onclick="closeShmsDrawer('receivePaymentDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
                        </div>
                        <form method="POST" action="{{ route('billing.payments.store', $selectedClient) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                            @csrf
                            <div>
                                <label for="payInvoice" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_target_invoice') }}</label>
                                <select id="payInvoice" name="invoice_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                                    <option value="">{{ __('shms.bill_auto_allocate') }}</option>
                                    @foreach($selectedClient->invoices->where('status', '!=', 'voided') as $inv)
                                        <option value="{{ $inv->id }}">{{ $inv->invoice_no }} ({{ __('shms.balance') }}: TZS {{ number_format((float) $inv->balanceDue()) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="payAmount" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_amount_tzs') }} *</label>
                                    <input id="payAmount" type="number" name="amount" min="100" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                                </div>
                                <div>
                                    <label for="payMethod" class="block font-semibold text-slate-700 mb-1">{{ __('shms.method') }} *</label>
                                    <select id="payMethod" name="payment_method" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[40px] bg-white">
                                        <option value="mpesa">{{ __('shms.pay_mpesa') }}</option>
                                        <option value="mixx">{{ __('shms.pay_mixx') }}</option>
                                        <option value="airtel">{{ __('shms.pay_airtel_money') }}</option>
                                        <option value="bank">{{ __('shms.pay_bank') }}</option>
                                        <option value="cash">{{ __('shms.pay_cash') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="payRef" class="block font-semibold text-slate-700 mb-1">{{ __('shms.reference') }}</label>
                                <input id="payRef" type="text" name="reference_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                            </div>
                            <div>
                                <label for="payPayer" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_payer_name') }} *</label>
                                <input id="payPayer" type="text" name="payer_name" required value="{{ $selectedClient->guardians->first()?->full_name ?? $selectedClient->full_name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                            </div>
                            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('receivePaymentDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.bill_post_payment') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Drawer 2: post charge --}}
                <div id="postChargeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="postChargeDrawer-title">
                    <div onclick="closeShmsDrawer('postChargeDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                            <h2 id="postChargeDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.bill_post_charge') }}</h2>
                            <button type="button" onclick="closeShmsDrawer('postChargeDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
                        </div>
                        <form method="POST" action="{{ route('billing.charges.store', $selectedClient) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                            @csrf
                            <div>
                                <label for="chargeTariff" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_official_tariff') }}</label>
                                <select id="chargeTariff" name="tariff_id" onchange="fillBillingTariff(this)" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                                    <option value="" data-name="" data-price="">{{ __('shms.bill_custom_desc') }}</option>
                                    @foreach($tariffs as $t)
                                        @php $cPrice = $tariffPrices[$t->id] ?? $t->default_price; @endphp
                                        <option value="{{ $t->id }}" data-name="{{ $t->name }}" data-price="{{ (int) $cPrice }}">{{ $t->code }} — {{ $t->name }} ({{ number_format($cPrice) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="chargeDescriptionInput" class="block font-semibold text-slate-700 mb-1">{{ __('shms.col_description') }} *</label>
                                <input id="chargeDescriptionInput" type="text" name="description" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="chargeQty" class="block font-semibold text-slate-700 mb-1">{{ __('shms.col_qty') }} *</label>
                                    <input id="chargeQty" type="number" name="quantity" value="1" min="0.5" step="0.5" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                                </div>
                                <div>
                                    <label for="chargeUnitPriceInput" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_unit_price') }} *</label>
                                    <input id="chargeUnitPriceInput" type="number" name="unit_price" min="0" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                                </div>
                            </div>
                            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('postChargeDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.bill_add_charge') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Drawer 3: pocket money --}}
                <div id="pocketMoneyDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="pocketMoneyDrawer-title">
                    <div onclick="closeShmsDrawer('pocketMoneyDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                            <h2 id="pocketMoneyDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.bill_pocket_money') }}</h2>
                            <button type="button" onclick="closeShmsDrawer('pocketMoneyDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
                        </div>
                        <form method="POST" action="{{ route('billing.pocket.store', $selectedClient) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                            @csrf
                            <div class="p-3 rounded-lg bg-teal-50 border border-teal-200 flex justify-between font-semibold text-teal-900">
                                <span>{{ __('shms.bill_pocket_available') }}</span>
                                <span class="font-mono font-bold">TZS {{ number_format($pocketBalance) }}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="pocketType" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_txn_type') }} *</label>
                                    <select id="pocketType" name="txn_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[40px] bg-white font-semibold">
                                        <option value="deposit">{{ __('shms.bill_deposit') }}</option>
                                        <option value="spend">{{ __('shms.bill_spend') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="pocketAmount" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_amount_tzs') }} *</label>
                                    <input id="pocketAmount" type="number" name="amount" min="100" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                                </div>
                            </div>
                            <div>
                                <label for="pocketDesc" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_item_desc') }} *</label>
                                <input id="pocketDesc" type="text" name="description" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                            </div>
                            <div>
                                <label for="pocketRef" class="block font-semibold text-slate-700 mb-1">{{ __('shms.reference') }} ({{ __('shms.optional') }})</label>
                                <input id="pocketRef" type="text" name="reference_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                            </div>
                            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('pocketMoneyDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Drawer 4: agreement --}}
                @if($adm)
                    <div id="billingAgreementDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="billingAgreementDrawer-title">
                        <div onclick="closeShmsDrawer('billingAgreementDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                                <h2 id="billingAgreementDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.bill_agreement_title') }}</h2>
                                <button type="button" onclick="closeShmsDrawer('billingAgreementDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
                            </div>
                            <div class="flex-1 overflow-y-auto p-5 space-y-5 text-xs">
                                <form method="POST" action="{{ route('billing.agreement.store', $adm) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="agreementPayerMode" class="block font-semibold text-slate-700 mb-1">{{ __('shms.payer_mode') }}</label>
                                        <select id="agreementPayerMode" name="payer_mode" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[40px] bg-white">
                                            <option value="family" @selected($agreement?->payer_mode === 'family')>{{ __('shms.payer_family') }}</option>
                                            <option value="partial_sponsor" @selected($agreement?->payer_mode === 'partial_sponsor')>{{ __('shms.payer_split') }}</option>
                                            <option value="full_sponsor" @selected($agreement?->payer_mode === 'full_sponsor')>{{ __('shms.payer_full_sponsor') }}</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="agreementSponsor" class="block font-semibold text-slate-700 mb-1">{{ __('shms.sponsor_name') }}</label>
                                        <input id="agreementSponsor" type="text" name="sponsor_name" value="{{ $agreement?->sponsor_name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div>
                                            <label for="agreementFee" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_monthly_fee') }}</label>
                                            <input id="agreementFee" type="number" name="monthly_agreed_fee" value="{{ $agreement?->monthly_agreed_fee ?? (int) $defaultMonthlyFee }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                                        </div>
                                        <div>
                                            <label for="agreementSponsorShare" class="block font-semibold text-slate-700 mb-1">{{ __('shms.sponsor_monthly_share') }}</label>
                                            <input id="agreementSponsorShare" type="number" name="sponsor_monthly_share" value="{{ $agreement?->sponsor_monthly_share ?? 0 }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                                        </div>
                                    </div>
                                    <button type="submit" class="w-full py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                                </form>

                                @if($canApprove && $outstanding > 0)
                                    <form method="POST" action="{{ route('billing.credit-clearance', $adm) }}" class="pt-4 border-t border-slate-200 space-y-2">
                                        @csrf
                                        <div class="font-bold text-amber-900">{{ __('shms.bill_credit_override') }}</div>
                                        <div class="flex gap-2">
                                            <label for="creditDueDate" class="sr-only">{{ __('shms.bill_credit_due') }}</label>
                                            <input id="creditDueDate" type="date" name="credit_due_date" value="{{ now()->addDays(14)->toDateString() }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[40px] font-mono">
                                            <button type="submit" class="px-3 py-1.5 min-h-[40px] rounded-lg bg-amber-600 text-white font-bold cursor-pointer">{{ __('shms.bill_approve_credit') }}</button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Drawer 5: request adjustment --}}
                <div id="requestAdjustmentDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="requestAdjustmentDrawer-title">
                    <div onclick="closeShmsDrawer('requestAdjustmentDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                            <h2 id="requestAdjustmentDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.bill_request_adjustment') }}</h2>
                            <button type="button" onclick="closeShmsDrawer('requestAdjustmentDrawer')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg></button>
                        </div>
                        <form id="requestAdjustmentForm" method="POST" action="" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                            @csrf
                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 font-mono text-slate-700" id="adjustmentInvoiceLabel"></div>
                            <div>
                                <label for="adjustmentType" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_adjustment_type') }} *</label>
                                <select id="adjustmentType" name="adjustment_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                                    <option value="discount">{{ __('shms.bill_discount') }}</option>
                                    <option value="waiver">{{ __('shms.bill_waiver') }}</option>
                                    <option value="credit_note">{{ __('shms.bill_credit_note') }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="adjustmentAmount" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_amount_tzs') }} *</label>
                                <input id="adjustmentAmount" type="number" name="amount" min="100" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                            </div>
                            <div>
                                <label for="adjustmentReason" class="block font-semibold text-slate-700 mb-1">{{ __('shms.bill_reason') }} *</label>
                                <input id="adjustmentReason" type="text" name="reason" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                            </div>
                            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('requestAdjustmentDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                                <button type="submit" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.bill_submit_request') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let billingBalMode = 'all';
function applyBillingQueueFilter() {
    const q = (document.getElementById('billing-client-filter')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.billing-queue-row').forEach(tr => {
        const hay = tr.dataset.search || '';
        const bal = tr.dataset.bal || 'cleared';
        const overdue = tr.dataset.overdue === '1';
        const matchText = !q || hay.includes(q);
        const matchBal = billingBalMode === 'all' || (billingBalMode === 'due' && bal === 'due') || (billingBalMode === 'cleared' && bal === 'cleared') || (billingBalMode === 'overdue' && overdue);
        tr.classList.toggle('hidden', !(matchText && matchBal));
    });
}
function setBillingBalanceFilter(mode, btn) {
    billingBalMode = mode;
    document.querySelectorAll('.bill-bal-btn').forEach(b => {
        b.setAttribute('aria-selected', 'false');
        b.className = 'bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer';
    });
    btn.setAttribute('aria-selected', 'true');
    btn.className = 'bill-bal-btn flex-1 py-1.5 rounded-md bg-[#0F172A] text-white font-semibold cursor-pointer';
    applyBillingQueueFilter();
}
(function () {
    const filter = document.getElementById('billing-client-filter');
    if (filter) filter.addEventListener('input', applyBillingQueueFilter);
})();

function fillBillingTariff(select) {
    const opt = select.options[select.selectedIndex];
    if (!opt || !opt.value) return;
    const desc = document.getElementById('chargeDescriptionInput');
    const price = document.getElementById('chargeUnitPriceInput');
    if (desc && opt.dataset.name) desc.value = opt.dataset.name;
    if (price && opt.dataset.price !== undefined) price.value = opt.dataset.price;
}

function openAdjustmentDrawer(actionUrl, invoiceNo) {
    const form = document.getElementById('requestAdjustmentForm');
    const lbl = document.getElementById('adjustmentInvoiceLabel');
    if (form) form.action = actionUrl;
    if (lbl) lbl.textContent = invoiceNo;
    openShmsDrawer('requestAdjustmentDrawer');
}

function openGenerateMonthlyConfirm() {
    openShmsConfirm('generateMonthlyConfirm');
}

document.getElementById('generateMonthlyConfirm')?.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-shms-action]');
    if (!btn) return;
    if (btn.dataset.shmsAction === 'confirm') {
        const form = document.getElementById('generateMonthlyForm');
        if (form) {
            form.submit();
        }
    }
    closeShmsConfirm('generateMonthlyConfirm');
});
</script>
@endpush
