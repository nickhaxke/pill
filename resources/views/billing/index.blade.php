@extends('layouts.app')

@section('title', __('shms.nav_billing') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canApprove = auth()->user()->roleEnum()->canApproveBillingAdjustments();
    $today = today();
@endphp

<div class="space-y-4">
    {{-- Compact Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_billing') }}</h1>
            <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-mono text-xs font-bold">
                {{ $clientSummaries->where('unpaid_balance', '>', 0)->count() }} {{ $sw ? 'wanadaiwa' : 'with balance' }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
            {{-- Generate Monthly with confirm (P0 data-integrity) --}}
            <div class="inline-flex items-center gap-1.5">
                <button type="button" class="px-2.5 py-1 rounded bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer" onclick="openGenerateMonthlyConfirm()">
                    {{ $sw ? 'Toa Bili za Mwezi' : 'Run Monthly' }}
                </button>
            </div>
        </div>
    </div>

    {{-- Generate Monthly confirm dialog --}}
    <x-confirm-dialog id="generateMonthlyConfirm"
                      title="{{ $sw ? 'Toa Bili za Mwezi' : 'Generate Monthly Bills' }}"
                      message="{{ $sw ? 'Hivi ni kuunda bili za wateja wote kwa mwezi huu. Huenda kuunda bili nyingi. Thibitisha.' : 'This will create monthly bills for all clients and may generate many invoices. Confirm.' }}"
                      confirmLabel="{{ $sw ? 'Toa Bili' : 'Generate' }}"
                      cancelLabel="{{ __('shms.cancel') }}">

        <div class="mb-3">
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ $sw ? 'Mwezi wa Bili' : 'Billing Month' }}</label>
            <input type="month" name="billing_period" value="{{ now()->format('Y-m') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-[12px] font-mono focus:ring-2 focus:ring-[#0D9488] outline-none">
        </div>

        <div class="text-[11px] text-slate-500">
            {{ $sw ? 'Huu itakuanda bili za "Monthly Residential Care" kwa kila mteja anaokubali. Bili zisizolipwa zisizopimwa haitaendeshwa.' : 'This creates "Monthly Residential Care" invoices for every active client. Unpaid drafts are skipped.' }}
        </div>
    </x-confirm-dialog>

    @if(session('receipt_payment_id'))
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2.5 flex items-center justify-between text-xs">
            <span class="font-bold text-emerald-800">{{ $sw ? 'Risiti imetengenezwa.' : 'Receipt generated.' }}</span>
            <a href="{{ route('billing.receipt', session('receipt_payment_id')) }}" class="px-3 py-1 rounded-lg bg-emerald-600 text-white font-bold">
                {{ $sw ? 'Chapa Risiti' : 'Print Receipt' }}
            </a>
        </div>
    @endif

    {{-- 2-Column Billing Desk: Balances Queue (Left) + Client Folio (Right) --}}
    <div class="grid lg:grid-cols-12 gap-4 items-start">
        {{-- Left Column: Balances & Arrears Queue --}}
        <div class="lg:col-span-4 xl:col-span-3 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="p-2.5 bg-slate-50 border-b border-slate-200 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-900">{{ $sw ? 'Salio la Wateja' : 'Client Balances' }}</span>
                    <span class="font-mono text-[11px] text-slate-500">{{ $clientSummaries->count() }}</span>
                </div>
                <input type="text" id="billing-client-filter" placeholder="{{ $sw ? 'Tafuta mteja...' : 'Filter name or code...' }}"
                       class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">

                {{-- Small segment control (P1: filter tabs too big before) --}}
                <div class="flex gap-0.5 text-[10px]">
                    <button type="button" onclick="setBillingBalanceFilter('all', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md bg-[#0F172A] text-white font-semibold cursor-pointer shrink-0">{{ $sw ? 'Wote' : 'All' }}</button>
                    <button type="button" onclick="setBillingBalanceFilter('due', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer shrink-0">{{ $sw ? 'Madeni' : 'Arrears' }}</button>
                    <button type="button" onclick="setBillingBalanceFilter('overdue', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer shrink-0">{{ $sw ? 'Zamani' : 'Overdue' }}</button>
                    <button type="button" onclick="setBillingBalanceFilter('cleared', this)" class="bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer shrink-0">{{ $sw ? 'Wamelipa' : 'Cleared' }}</button>
                </div>
            </div>

            <div class="overflow-x-auto max-h-[540px] overflow-y-auto">
                <table class="w-full text-xs text-left" id="billing-queue-table">
                    <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="py-2 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ $sw ? 'Mteja' : 'Client' }}</th>
                            <th class="py-2 px-3 text-right font-semibold text-slate-500 uppercase tracking-wider">{{ $sw ? 'Salio' : 'Balance' }}</th>
                            <th class="py-2 px-3 text-right font-semibold text-slate-500 uppercase tracking-wider w-24">{{ $sw ? 'Zamani' : 'Overdue' }}</th>
                            <th class="py-2 px-3 text-center font-semibold text-slate-500 uppercase tracking-wider w-20">{{ $sw ? '0-30' : '0-30' }}</th>
                            <th class="py-2 px-3 text-center font-semibold text-slate-500 uppercase tracking-wider w-20">{{ $sw ? '31-60' : '31-60' }}</th>
                            <th class="py-2 px-3 text-center font-semibold text-slate-500 uppercase tracking-wider w-20">{{ $sw ? '60+' : '60+' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($clientSummaries as $row)
                            @php
                                $c = $row['client'];
                                $isSelected = $selectedClient && $selectedClient->id === $c->id;
                                $isOverdue = $row['overdue_balance'] > 0;
                                $balClass = $row['unpaid_balance'] > 0 ? 'text-amber-700 font-bold' : 'text-emerald-700 font-bold';
                                $balLabel = $row['unpaid_balance'] <= 0 ? __('shms.clear') : __('shms.balance_due');
                            @endphp
                            <tr data-search="{{ strtolower($c->client_code . ' ' . $c->full_name . ' ' . $row['centre_name']) }}"
                                data-bal="{{ $row['unpaid_balance'] > 0 ? 'due' : 'cleared' }}"
                                data-overdue="{{ $isOverdue ? '1' : '0' }}"
                                class="billing-queue-row cursor-pointer transition {{ $isSelected ? 'bg-teal-50/70' : 'hover:bg-slate-50' }}"
                                onclick="window.location='{{ route('billing.index', ['client_id' => $c->id]) }}'">
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-900 {{ $isSelected ? 'text-[#0F766E]' : '' }}">{{ $c->full_name }}</div>
                                    <div class="font-mono text-[10px] text-slate-400">
                                        {{ $c->client_code }} &bull; <span title="{{ $row['centre_name'] }}">{{ $row['centre_code'] }}</span>
                                        @if($row['pocket_balance'] > 0)
                                            &bull; <span class="text-[#0F766E]">PM {{ number_format($row['pocket_balance']) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $balClass }}">
                                    {{ number_format($row['unpaid_balance']) }}
                                    <span class="ml-1 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $row['unpaid_balance'] <= 0 ? 'border-emerald-200 text-emerald-700 bg-emerald-50' : ($isOverdue ? 'border-rose-200 text-rose-700 bg-rose-50' : 'border-amber-200 text-amber-700 bg-amber-50') }}">
                                        {{ $isOverdue ? __('shms.overdue') : $balLabel }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $isOverdue ? 'text-rose-700' : 'text-slate-500' }}">
                                    {{ number_format($row['overdue_balance']) }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono text-slate-600 whitespace-nowrap">{{ number_format($row['aging']['current']) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono text-slate-600 whitespace-nowrap">{{ number_format($row['aging']['31_60']) }}</td>
                                <td class="py-2.5 px-3 text-center font-mono text-slate-600 whitespace-nowrap">{{ number_format($row['aging']['60_plus']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-6 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse>
                    </tbody>
                </table>
            </div>

            {{-- Pagination (top) --}}
            @if($clients->hasPages())
                <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">{{ $sw ? 'Kuonyesha' : 'Showing' }} {{ $clients->first() }}-{{ $clients->last() }} {{ $sw ? 'ya' : 'of' }} {{ $clients->total() }}</span>
                    {{ $clients->links() }}
                </div>
            @endif
        </div>

        {{-- Right Column: Selected Client Folio --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-4">
            @if(!$selectedClient)
                <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-slate-400 text-xs">
                    {{ $sw ? 'Chagua mteja upande wa kushoto kufungua akaunti yake.' : 'Select a client on the left to open their financial folio.' }}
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
                    $cautionTones = ['held' => 'border-amber-200 text-amber-700 bg-amber-50', 'refunded' => 'border-emerald-200 text-emerald-700 bg-emerald-50', 'forfeited' => 'border-rose-200 text-rose-700 bg-rose-50'];
                    $cautionLabel = $sw ? ('Amana (' . ucfirst(str_replace('_', ' ', $cautionStatus)) . ')') : ('Caution (' . ucfirst(str_replace('_', ' ', $cautionStatus)) . ')');
                @endphp

                {{-- 4-Card Financial Strip + Action Buttons --}}
                <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('clients.show', $selectedClient) }}" class="text-base font-bold text-slate-900 hover:text-[#0D9488]">{{ $selectedClient->full_name }}</a>
                                <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $selectedClient->client_code }}</span>
                                @if($adm && $cautionAmount > 0)
                                    <span class="px-2 py-0.5 rounded {{ $cautionTones[$cautionStatus] ?? 'border-slate-200 text-slate-600 bg-slate-50' }} text-[11px] font-mono font-semibold">
                                        {{ $cautionLabel }}: TZS {{ number_format((float) $cautionAmount) }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $adm?->centre?->name ?? 'OPD' }} &bull; {{ $sw ? 'Mlipaji' : 'Payer' }}: {{ $agreement ? ucfirst(str_replace('_', ' ', $agreement->payer_mode)) : ($sw ? 'Kawaida' : 'Standard') }}
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-xs">
                            <button type="button" onclick="openShmsDrawer('receivePaymentDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                                + {{ $sw ? 'Malipo' : 'Payment' }}
                            </button>
                            <button type="button" onclick="openShmsDrawer('postChargeDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                + {{ $sw ? 'Gharama' : 'Charge' }}
                            </button>
                            <button type="button" onclick="openShmsDrawer('pocketMoneyDrawer')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold cursor-pointer">
                                {{ $sw ? 'Akiba ya Mteja' : 'Pocket Money' }}
                            </button>
                            @if($adm)
                                <button type="button" onclick="openShmsDrawer('billingAgreementDrawer')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold cursor-pointer">
                                    {{ $sw ? 'Mkataba wa Malipo' : 'Agreement' }}
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 uppercase font-semibold">{{ $sw ? 'Jumla ya Bili' : 'Total Billed' }}</div>
                            <div class="mt-1 font-mono text-base font-bold text-slate-900">TZS {{ number_format($totalBilled) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 uppercase font-semibold">{{ $sw ? 'Kilicholipwa' : 'Total Paid' }}</div>
                            <div class="mt-1 font-mono text-base font-bold text-emerald-700">TZS {{ number_format($totalPaid) }}</div>
                        </div>
                        <div class="p-3 rounded-lg border {{ $outstanding > 0 ? 'border-amber-300 bg-amber-50/50' : 'border-emerald-200 bg-emerald-50/40' }}">
                            <div class="text-[11px] text-slate-500 uppercase font-semibold">{{ $sw ? 'Deni Lililobaki' : 'Balance Due' }}</div>
                            <div class="mt-1 font-mono text-base font-bold {{ $outstanding > 0 ? 'text-amber-700' : 'text-emerald-700' }}">TZS {{ number_format($outstanding) }}</div>
                        </div>
                        <div class="p-3 rounded-lg bg-teal-50/50 border border-teal-200">
                            <div class="text-[11px] text-teal-800 uppercase font-semibold">{{ $sw ? 'Akiba ya Mteja' : 'Pocket Money' }}</div>
                            <div class="mt-1 font-mono text-base font-bold text-[#0F766E]">TZS {{ number_format($pocketBalance) }}</div>
                        </div>
                    </div>
                </div>

                {{-- Invoices & Itemized Folio --}}
                <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-900">{{ $sw ? 'Ankara na Orodha ya Gharama' : 'Invoices & Itemized Folio' }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $selectedClient->invoices->count() }}</span>
                    </div>
                    <div class="p-4 space-y-3">
                        @forelse($selectedClient->invoices as $inv)
                            {{-- Group recurring line items (P1: no duplicate 6× lines) --}}
                            @php
                                $groupedItems = $inv->items->groupBy('description');
                                $displayItems = [];
                                foreach ($groupedItems as $desc => $items) {
                                    $qty = $items->sum('quantity');
                                    $total = $items->sum('line_total');
                                    $displayItems[] = ['description' => $desc, 'quantity' => $qty, 'line_total' => $total];
                                }
                            @endphp
                            <div class="border border-slate-200 rounded-xl p-3.5 space-y-2.5 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                    <div>
                                        <span class="font-mono font-bold text-slate-900">{{ $inv->invoice_no }}</span>
                                        <span class="text-slate-500 ml-2">{{ ucfirst($inv->payer_type) }} &bull; {{ $inv->billing_period }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 font-mono">
                                        <span>{{ $sw ? 'Jumla' : 'Net' }}: <strong class="text-slate-900">TZS {{ number_format($inv->net_total) }}</strong></span>
                                        <span class="text-emerald-700">{{ $sw ? 'Lipwa' : 'Paid' }}: <strong>TZS {{ number_format($inv->amount_paid) }}</strong></span>
                                        <span class="{{ $inv->balanceDue() > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $sw ? 'Salio' : 'Bal' }}: <strong class="text-slate-900">TZS {{ number_format($inv->balanceDue()) }}</strong></span>
                                        @if($inv->balanceDue() > 0)
                                            <button type="button" onclick="openAdjustmentDrawer('{{ route('billing.adjustments.store', $inv) }}', '{{ $inv->invoice_no }}')"
                                                    class="font-sans px-2 py-0.5 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                                {{ $sw ? 'Punguzo / Rekebisho' : 'Adjust' }}
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs text-left">
                                        <thead class="bg-slate-50 border-b border-slate-100 uppercase text-[10px] text-slate-500 font-semibold">
                                            <tr>
                                                <th class="py-1.5 px-2">{{ $sw ? 'Maelezo' : 'Description' }}</th>
                                                <th class="py-1.5 px-2 text-right">{{ $sw ? 'Idadi' : 'Qty' }}</th>
                                                <th class="py-1.5 px-2 text-right">{{ $sw ? 'Thamani (TZS)' : 'Total (TZS)' }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach($displayItems as $it)
                                                <tr>
                                                    <td class="py-1.5 px-2 font-medium text-slate-800">{{ $it['description'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-mono text-slate-500">x{{ $it['quantity'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-mono font-semibold">TZS {{ number_format($it['line_total']) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-4">{{ $sw ? 'Hakuna ankara zilizotolewa bado.' : 'No invoices issued yet.' }}</p>
                        @endforelse>
                    </div>
                </div>

                {{-- 2-Column Split: Pocket Money Ledger + Official Receipts --}}
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800">{{ $sw ? 'Leja ya Akiba ya Mteja' : 'Pocket Money Ledger' }}</span>
                            <span class="font-mono font-bold text-[#0F766E]">TZS {{ number_format($pocketBalance) }}</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 border-b border-slate-100 uppercase text-[10px] text-slate-500 font-semibold sticky top-0 z-10">
                                    <tr>
                                        <th class="py-2 px-3">{{ $sw ? 'Tarehe' : 'Date' }}</th>
                                        <th class="py-2 px-3">{{ $sw ? 'Maelezo' : 'Description' }}</th>
                                        <th class="py-2 px-3 text-right">{{ $sw ? 'Kiasi' : 'Amount' }}</th>
                                        <th class="py-2 px-3 text-right">{{ $sw ? 'Salio' : 'Balance' }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($selectedClient->pocketTransactions as $pt)
                                        <tr>
                                            <td class="px-3 py-2 font-mono text-slate-500 whitespace-nowrap">{{ $pt->created_at?->format('d M') }}</td>
                                            <td class="px-3 py-2 font-medium text-slate-800">{{ $pt->description }}</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold {{ $pt->txn_type === 'deposit' ? 'text-emerald-700' : 'text-amber-700' }}">
                                                {{ $pt->txn_type === 'deposit' ? '+' : '-' }}TZS {{ number_format((float) $pt->amount) }}
                                            </td>
                                            <td class="px-3 py-2 text-right font-mono text-slate-500">TZS {{ number_format((float) $pt->balance_after) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="py-5 text-center text-slate-400">{{ $sw ? 'Hakuna miamala ya akiba.' : 'No pocket money entries yet.' }}</td></tr>
                                    @endforelse>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-100 text-xs font-bold text-slate-800 sticky top-0 z-10">{{ $sw ? 'Risiti za Malipo' : 'Payment Receipts' }}</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 border-b border-slate-100 uppercase text-[10px] text-slate-500 font-semibold sticky top-0 z-20">
                                    <tr>
                                        <th class="py-2 px-3">{{ $sw ? 'Namba ya Risiti' : 'Receipt No' }}</th>
                                        <th class="py-2 px-3">{{ $sw ? 'Mlipaji' : 'Payer' }}</th>
                                        <th class="py-2 px-3 text-right">{{ $sw ? 'Kiasi' : 'Amount' }}</th>
                                        <th class="py-2 px-3 text-right"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($selectedClient->payments as $pay)
                                        <tr>
                                            <td class="px-3 py-2 font-mono font-bold text-slate-900 whitespace-nowrap">{{ $pay->receipt_no }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $pay->payer_name }} ({{ strtoupper($pay->payment_method) }})</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700">TZS {{ number_format((float) $pay->amount) }}</td>
                                            <td class="px-3 py-2 text-right"><a href="{{ route('billing.receipt', $pay) }}" class="text-[#0D9488] font-semibold hover:underline">{{ $sw ? 'Chapa' : 'Print' }}</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="py-5 text-center text-slate-400">{{ $sw ? 'Hakuna risiti bado.' : 'No receipts yet.' }}</td></tr>
                                    @endforelse>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- DRAWERS (unchanged behavior, retained) --}}
                {{-- DRAWER 1: RECEIVE PAYMENT --}}
                <div id="receivePaymentDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
                    <div onclick="closeShmsDrawer('receivePaymentDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Pokea Malipo & Toa Risiti' : 'Receive Payment & Issue Receipt' }}</h2>
                            <button type="button" onclick="closeShmsDrawer('receivePaymentDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                        </div>
                        <form method="POST" action="{{ route('billing.payments.store', $selectedClient) }}" class="p-5 space-y-3.5 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Ankara Lengwa' : 'Target Invoice' }}</label>
                                <select name="invoice_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                    <option value="">{{ $sw ? 'Punguza deni la zamani zaidi' : 'Auto-Allocate Oldest Unpaid' }}</option>
                                    @foreach($selectedClient->invoices->where('status', '!=', 'voided') as $inv)
                                        <option value="{{ $inv->id }}">{{ $inv->invoice_no }} (Bal: TZS {{ number_format($inv->balanceDue()) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiasi (TZS) *' : 'Amount (TZS) *' }}</label>
                                    <input type="number" name="amount" min="100" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Njia *' : 'Method *' }}</label>
                                    <select name="payment_method" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                        <option value="mpesa">M-Pesa</option>
                                        <option value="mixx">Mixx</option>
                                        <option value="airtel">Airtel Money</option>
                                        <option value="bank">Bank</option>
                                        <option value="cash">Cash</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Namba ya Kumbukumbu' : 'Reference No' }}</label>
                                <input type="text" name="reference_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Mlipaji *' : 'Payer Name *' }}</label>
                                <input type="text" name="payer_name" required value="{{ $selectedClient->guardians->first()?->full_name ?? $selectedClient->full_name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div class="pt-3 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('receivePaymentDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ $sw ? 'Hifadhi Malipo' : 'Post Payment' }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- DRAWER 2: POST CHARGE --}}
                <div id="postChargeDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
                    <div onclick="closeShmsDrawer('postChargeDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Ongeza Gharama Kwenye Bili' : 'Post Charge Item' }}</h2>
                            <button type="button" onclick="closeShmsDrawer('postChargeDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                        </div>
                        <form method="POST" action="{{ route('billing.charges.store', $selectedClient) }}" class="p-5 space-y-3.5 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Bei Rasmi (Hiari)' : 'Official Tariff (Optional)' }}</label>
                                <select name="tariff_id" onchange="fillBillingTariff(this)" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                    <option value="" data-name="" data-price="">{{ $sw ? 'Maelezo Binafsi' : 'Custom Description' }}</option>
                                    @foreach($tariffs as $t)
                                        @php $cPrice = $tariffPrices[$t->id] ?? $t->default_price; @endphp
                                        <option value="{{ $t->id }}" data-name="{{ $t->name }}" data-price="{{ (int) $cPrice }}">{{ $t->code }} — {{ $t->name }} ({{ number_format($cPrice) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelezo *' : 'Description *' }}</label>
                                <input id="chargeDescriptionInput" type="text" name="description" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Idadi *' : 'Qty *' }}</label>
                                    <input type="number" name="quantity" value="1" min="0.5" step="0.5" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Bei (TZS) *' : 'Unit Price (TZS) *' }}</label>
                                    <input id="chargeUnitPriceInput" type="number" name="unit_price" min="0" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                </div>
                            </div>
                            <div class="pt-3 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('postChargeDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ $sw ? 'Ongeza Gharama' : 'Add Charge' }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- DRAWER 3: CLIENT POCKET MONEY --}}
                <div id="pocketMoneyDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
                    <div onclick="closeShmsDrawer('pocketMoneyDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Akiba ya Matumizi Binafsi' : 'Client Pocket Money Trust' }}</h2>
                            <button type="button" onclick="closeShmsDrawer('pocketMoneyDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                        </div>
                        <form method="POST" action="{{ route('billing.pocket.store', $selectedClient) }}" class="p-5 space-y-3.5 text-xs">
                            @csrf
                            <div class="p-3 rounded-lg bg-teal-50 border border-teal-200 flex justify-between font-semibold text-teal-900">
                                <span>{{ $sw ? 'Salio Lililopo:' : 'Available Balance:' }}</span>
                                <span class="font-mono font-bold">TZS {{ number_format($pocketBalance) }}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Aina *' : 'Transaction *' }}</label>
                                    <select name="txn_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-semibold">
                                        <option value="deposit">{{ $sw ? 'Weka (+)' : 'Deposit (+)' }}</option>
                                        <option value="spend">{{ $sw ? 'Matumizi (-)' : 'Personal Spend (-)' }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiasi (TZS) *' : 'Amount (TZS) *' }}</label>
                                    <input type="number" name="amount" min="100" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelezo *' : 'Item / Description *' }}</label>
                                <input type="text" name="description" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kumbukumbu (Hiari)' : 'Reference (Optional)' }}</label>
                                <input type="text" name="reference_no" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div class="pt-3 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('pocketMoneyDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- DRAWER 4: SPLIT BILLING AGREEMENT & CREDIT OVERRIDE --}}
                @if($adm)
                    <div id="billingAgreementDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
                        <div onclick="closeShmsDrawer('billingAgreementDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                            <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                                <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Mkataba wa Malipo' : 'Billing Agreement & Clearance' }}</h2>
                                <button type="button" onclick="closeShmsDrawer('billingAgreementDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                            </div>
                            <div class="p-5 space-y-5 text-xs overflow-y-auto">
                                <form method="POST" action="{{ route('billing.agreement.store', $adm) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mfumo wa Mlipaji' : 'Payer Mode' }}</label>
                                        <select name="payer_mode" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                            <option value="family" @selected($agreement?->payer_mode === 'family')>{{ $sw ? 'Familia 100%' : 'Family 100%' }}</option>
                                            <option value="partial_sponsor" @selected($agreement?->payer_mode === 'partial_sponsor')>{{ $sw ? 'Familia + Mfadhili' : 'Split (Family + Sponsor)' }}</option>
                                            <option value="full_sponsor" @selected($agreement?->payer_mode === 'full_sponsor')>{{ $sw ? 'Mfadhili 100%' : 'Full Sponsor' }}</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina la Mfadhili' : 'Sponsor Name' }}</label>
                                        <input type="text" name="sponsor_name" value="{{ $agreement?->sponsor_name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Ada ya Mwezi' : 'Monthly Fee' }}</label>
                                            <input type="number" name="monthly_agreed_fee" value="{{ $agreement?->monthly_agreed_fee ?? (int) $defaultMonthlyFee }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mchango wa Mfadhili' : 'Sponsor Share' }}</label>
                                            <input type="number" name="sponsor_monthly_share" value="{{ $agreement?->sponsor_monthly_share ?? 0 }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                                        </div>
                                    </div>
                                    <button type="submit" class="w-full py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
                                </form>

                                @if($canApprove && $outstanding > 0)
                                    <form method="POST" action="{{ route('billing.credit-clearance', $adm) }}" class="pt-4 border-t border-slate-200 space-y-2">
                                        @csrf
                                        <div class="font-bold text-amber-900">{{ $sw ? 'Ruhusa ya Kuhitimu kwa Mkopo (HQ)' : 'HQ Credit Discharge Override' }}</div>
                                        <div class="flex gap-2">
                                            <input type="date" name="credit_due_date" value="{{ now()->addDays(14)->toDateString() }}" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-bold cursor-pointer">{{ $sw ? 'Idhinisha' : 'Approve Credit' }}</button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- DRAWER 5: REQUEST BILL ADJUSTMENT (REUSABLE) --}}
                <div id="requestAdjustmentDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
                    <div onclick="closeShmsDrawer('requestAdjustmentDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Omba Punguzo / Rekebisho' : 'Request Bill Adjustment' }}</h2>
                            <button type="button" onclick="closeShmsDrawer('requestAdjustmentDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                        </div>
                        <form id="requestAdjustmentForm" method="POST" action="" class="p-5 space-y-3.5 text-xs">
                            @csrf
                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 font-mono text-slate-700" id="adjustmentInvoiceLabel"></div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Aina *' : 'Adjustment Type *' }}</label>
                                <select name="adjustment_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                    <option value="discount">{{ $sw ? 'Punguzo' : 'Discount' }}</option>
                                    <option value="waiver">{{ $sw ? 'Msamaha' : 'Waiver' }}</option>
                                    <option value="credit_note">{{ $sw ? 'Salio la Kurudisha' : 'Credit Note' }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiasi (TZS) *' : 'Amount (TZS) *' }}</label>
                                <input type="number" name="amount" min="100" step="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Sababu *' : 'Reason *' }}</label>
                                <input type="text" name="reason" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div class="pt-3 flex justify-end gap-2">
                                <button type="button" onclick="closeShmsDrawer('requestAdjustmentDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ $sw ? 'Tuma Ombi' : 'Submit Request' }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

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
        b.className = 'bill-bal-btn flex-1 py-1.5 rounded-md border border-slate-200 bg-white text-slate-600 font-semibold cursor-pointer shrink-0';
    });
    btn.className = 'bill-bal-btn flex-1 py-1.5 rounded-md bg-[#0F172A] text-white font-semibold cursor-pointer shrink-0';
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

// Generate Monthly confirm
function openGenerateMonthlyConfirm() {
    document.getElementById('generateMonthlyConfirm')?.classList.remove('hidden');
}
document.getElementById('generateMonthlyConfirm')?.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-shms-action]');
    if (!btn) return;
    if (btn.dataset.shmsAction === 'confirm') {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route('billing.generate-monthly') }}';
        form.innerHTML = '<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="billing_period" value="{{ now()->format('Y-m') }}">';
        document.body.appendChild(form);
        form.submit();
    }
    closeShmsConfirm('generateMonthlyConfirm');
});
</script>
@endsection
