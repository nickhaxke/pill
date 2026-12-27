@extends('layouts.app')

@section('title', __('shms.nav_requisitions') . ' — SHMS')

@section('content')
@php
    $role = auth()->user()->roleEnum();
    $reqStatus = fn ($s) => __('shms.req_st_' . $s);
    $catKey = fn ($c) => \Illuminate\Support\Facades\Lang::has('shms.req_cat_' . $c) ? __('shms.req_cat_' . $c) : ucfirst(str_replace('_', ' ', (string) $c));
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
@endphp

<div class="space-y-4 pb-16 lg:pb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-extrabold text-[#0F172A]">{{ !empty($isPureCook) ? (app()->getLocale() === 'sw' ? 'Maombi ya Manunuzi ya Jiko' : 'Kitchen Requisitions') : __('shms.nav_requisitions') }}</h1>
                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs font-bold">{{ $requisitions->count() }}</span>
            </div>
            @if(!empty($isPureCook))
                <p class="text-xs text-slate-500 mt-0.5">{{ app()->getLocale() === 'sw' ? 'Maombi yako ya ununuzi wa vyakula, gesi na bidhaa za jikoni.' : 'Your kitchen food, gas, and pantry supply purchase requests & Marejesho.' }}</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" onclick="openShmsDrawer('newRequisitionDrawer')" @disabled($userHasOverdueLock)
                    class="px-3.5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold cursor-pointer">
                + {{ !empty($isPureCook) ? (app()->getLocale() === 'sw' ? 'Ombi Jipya la Jiko' : 'New Kitchen Request') : __('shms.req_new') }}
            </button>
            @if(!empty($isPureCook))
                <a href="{{ route('kitchen.meals') }}" class="px-3 py-2 inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">&larr; {{ __('shms.nav_sub_kitchen_service') }}</a>
            @elseif(!empty($canAccessMaintenance))
                <a href="{{ route('maintenance.index') }}" class="px-3 py-2 inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">{{ __('shms.nav_maintenance') }}</a>
            @endif
        </div>
    </div>

    @if($errors->any())
        <div role="alert" class="bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 text-xs text-rose-800 space-y-0.5">
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
    @endif

    {{-- Overdue notice with direct links --}}
    @if($userHasOverdueLock)
        <div role="alert" class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs font-semibold">
            {{ __('shms.req_overdue_lock') }}
        </div>
    @elseif($overdueAdvances->count() > 0)
        <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center gap-2">
            <span class="font-bold">{{ __('shms.req_overdue_count', ['count' => $overdueAdvances->count()]) }}</span>
            @foreach($overdueAdvances as $oa)
                @if($oa->requisition)
                    <button type="button" onclick="openShmsDrawer('viewReqDrawer-{{ $oa->requisition->id }}')" class="font-mono px-2 py-1 min-h-[28px] rounded bg-white border border-amber-300 hover:bg-amber-100 font-bold cursor-pointer">
                        {{ $oa->requisition->req_no }} ({{ $oa->custodian?->name }})
                    </button>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Institutional House Funds KPI Strip (Clean 3-card Cook KPIs vs Full Finance KPIs) --}}
    @if(!empty($fundStats))
        @php $fCur = $fundStats['currency'] ?? 'TZS'; @endphp
        @if(!empty($isPureCook))
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">{{ app()->getLocale() === 'sw' ? 'Jumla ya Maombi ya Jiko' : 'Total Kitchen Requests' }}</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold text-[#0F172A]">{{ $requisitions->count() }}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#D97706]">{{ app()->getLocale() === 'sw' ? 'Yanasubiri Uthibitisho' : 'Pending Confirmation' }}</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold text-[#D97706]">{{ $fundStats['pending_approvals'] }}</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-xl p-4">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-[#0D9488]">{{ app()->getLocale() === 'sw' ? 'Yameingia Stoo ✓' : 'Confirmed & In Store ✓' }}</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold text-[#0D9488]">{{ $fundStats['confirmed_in_store'] ?? 0 }}</div>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-white border border-slate-200 rounded-2xl p-4">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Disbursed (This Month)</div>
                    <div class="mt-1 font-mono text-xl font-extrabold text-[#0F172A]">{{ $fCur }} {{ number_format((float) $fundStats['disbursed_this_month'], 0) }}</div>
                    <div class="mt-1 text-[11px] text-[#0D9488] font-medium">Institutional House Ops Funds</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Active Cash in Hand</div>
                    <div class="mt-1 font-mono text-xl font-extrabold text-[#D97706]">{{ $fCur }} {{ number_format((float) $fundStats['active_cash_in_hand'], 0) }}</div>
                    <div class="mt-1 text-[11px] text-slate-500">Unretired staff advances</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Pending Approvals</div>
                    <div class="mt-1 font-mono text-xl font-extrabold text-[#0F172A]">{{ $fundStats['pending_approvals'] }}</div>
                    <div class="mt-1 text-[11px] text-slate-500">Submitted &amp; endorsed requests</div>
                </div>
                <div class="bg-white border {{ $fundStats['overdue_count'] > 0 ? 'border-red-300 bg-red-50/20' : 'border-slate-200' }} rounded-2xl p-4">
                    <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">Overdue Marejesho (&gt;72h)</div>
                    <div class="mt-1 font-mono text-xl font-extrabold {{ $fundStats['overdue_count'] > 0 ? 'text-[#DC2626]' : 'text-emerald-700' }}">{{ $fundStats['overdue_count'] }}</div>
                    <div class="mt-1 text-[11px] text-slate-500">Rule 7.3 custodian lock status</div>
                </div>
            </div>
            @if(!empty($fundStats['spend_by_category']))
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="font-bold uppercase tracking-wider text-slate-400 mr-1">Spend by Category:</span>
                    @foreach($fundStats['spend_by_category'] as $scKey => $scAmt)
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-semibold text-slate-700">
                            {{ $catKey($scKey) }}: <strong class="font-mono text-[#0F172A]">{{ $fCur }} {{ number_format((float) $scAmt, 0) }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif
        @endif
    @endif

    {{-- Clear Visual 4-Step Request Flow Tracker --}}
    <div class="bg-white border border-slate-200 rounded-xl px-4 py-3 text-[11px]">
        <div class="flex flex-wrap items-center gap-2 text-slate-600">
            <span class="font-bold uppercase tracking-wider text-[#0F172A] mr-1">{{ app()->getLocale() === 'sw' ? 'Mtiririko (Flow):' : 'Request Flow:' }}</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-[#0F172A] font-semibold">
                <span class="w-4 h-4 rounded-full bg-[#0F172A] text-white inline-flex items-center justify-center text-[10px]">1</span>
                {{ !empty($isPureCook) ? (app()->getLocale() === 'sw' ? 'Mpishi Anaomba' : 'Cook Submits List') : 'Staff Requests' }}
            </span>
            <span class="text-slate-400">&rarr;</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-900 font-semibold">
                <span class="w-4 h-4 rounded-full bg-[#D97706] text-white inline-flex items-center justify-center text-[10px]">2</span>
                {{ app()->getLocale() === 'sw' ? 'Msimamizi / Meneja Anakagua' : 'Supervisor Endorses' }}
            </span>
            <span class="text-slate-400">&rarr;</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-teal-50 text-[#0D9488] font-semibold">
                <span class="w-4 h-4 rounded-full bg-[#0D9488] text-white inline-flex items-center justify-center text-[10px]">3</span>
                {{ app()->getLocale() === 'sw' ? 'Meneja / Mkurugenzi Anathibitisha' : 'Manager / Director Confirms' }}
            </span>
            <span class="text-slate-400">&rarr;</span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 font-bold">
                <span class="w-4 h-4 rounded-full bg-emerald-600 text-white inline-flex items-center justify-center text-[10px]">✓</span>
                {{ !empty($isPureCook) ? (app()->getLocale() === 'sw' ? 'Inaingia Stoo ya Jiko Moja kwa Moja' : 'Auto-Added to Kitchen Store') : 'Disbursed / Auto-Added to Store' }}
            </span>
        </div>
    </div>

    {{-- Status filters --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2 flex flex-wrap items-center gap-1 text-xs" role="tablist" aria-label="{{ __('shms.status') }}">
        <button type="button" role="tab" aria-selected="true" onclick="filterReqStatus('all', this)" class="req-filter-btn px-3 py-1.5 min-h-[34px] rounded-lg font-semibold bg-[#0F172A] text-white cursor-pointer">{{ __('shms.all') }}</button>
        <button type="button" role="tab" aria-selected="false" onclick="filterReqStatus('pending', this)" class="req-filter-btn px-3 py-1.5 min-h-[34px] rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">{{ __('shms.req_filter_pending') }}</button>
        <button type="button" role="tab" aria-selected="false" onclick="filterReqStatus('disbursed', this)" class="req-filter-btn px-3 py-1.5 min-h-[34px] rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">{{ __('shms.req_filter_disbursed') }}</button>
        <button type="button" role="tab" aria-selected="false" onclick="filterReqStatus('retired', this)" class="req-filter-btn px-3 py-1.5 min-h-[34px] rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">{{ __('shms.req_filter_closed') }}</button>
    </div>

    {{-- Desktop table --}}
    <div class="hidden md:block bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-xs text-left">
                <caption class="sr-only">{{ __('shms.nav_requisitions') }}</caption>
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.req_col_no') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.req_col_purpose') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.req_col_centre') }}</th>
                        <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.req_col_estimated') }}</th>
                        <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.req_col_approved') }}</th>
                        <th scope="col" class="py-2.5 px-3">{{ __('shms.status') }}</th>
                        <th scope="col" class="py-2.5 px-3 text-right">{{ __('shms.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requisitions as $req)
                        @php
                            $disb = $req->disbursement;
                            $ret = $disb?->retirement;
                            $isOverdue = $req->status === 'disbursed' && $disb && $disb->retirement_due_at->isPast() && !$ret;
                            $bucket = match($req->status) {
                                'submitted', 'endorsed_centre' => 'pending',
                                'disbursed' => 'disbursed',
                                default => 'retired',
                            };
                            $statusTone = match($req->status) {
                                'closed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                'retired_pending_verify' => 'border-teal-200 bg-teal-50 text-[#0F766E]',
                                'disbursed' => $isOverdue ? 'border-rose-300 bg-rose-600 text-white' : 'border-amber-200 bg-amber-50 text-amber-800',
                                'rejected' => 'border-rose-200 bg-rose-50 text-rose-700',
                                default => 'border-sky-200 bg-sky-50 text-sky-800',
                            };
                        @endphp
                        <tr data-bucket="{{ $bucket }}" class="req-row hover:bg-slate-50/70 {{ $isOverdue ? 'bg-rose-50/30' : '' }}">
                            <td class="py-2.5 px-3 align-top">
                                <button type="button" onclick="openShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="font-mono font-bold text-[#0B1F3A] hover:underline cursor-pointer">{{ $req->req_no }}</button>
                            </td>
                            <td class="py-2.5 px-3 align-top max-w-[260px]">
                                <div class="font-semibold text-slate-900 line-clamp-2" title="{{ $req->title }}">{{ $req->title }}</div>
                                <div class="text-[11px] text-slate-500 truncate" title="{{ $req->requester?->name }}">{{ $req->requester?->name }} @if($req->items->isNotEmpty()) &bull; {{ $req->items->pluck('item_name')->implode(', ') }} @endif</div>
                            </td>
                            <td class="py-2.5 px-3 align-top">
                                <div class="text-slate-700">{{ $req->centre?->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $catKey($req->category) }}</div>
                            </td>
                            <td class="py-2.5 px-3 align-top text-right font-mono font-semibold text-slate-700 whitespace-nowrap">{{ number_format((float) $req->estimated_total) }}</td>
                            <td class="py-2.5 px-3 align-top text-right font-mono whitespace-nowrap">
                                @if($req->approved_total)
                                    <div class="font-bold text-[#0F766E]">{{ number_format((float) $req->approved_total) }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                                @if($ret)
                                    <div class="text-[10px] text-slate-500">{{ __('shms.req_spent') }}: {{ number_format((float) $ret->actual_spent) }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 align-top">
                                <span class="inline-block px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase leading-tight {{ $statusTone }}">
                                    {{ $isOverdue ? __('shms.req_overdue_badge') : $reqStatus($req->status) }}
                                </span>
                                @if($req->received_into_stock_at)
                                    <div class="mt-1">
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0D9488] text-[9.5px] font-bold uppercase">In Store &#10003;</span>
                                    </div>
                                @elseif($req->status === 'submitted')
                                    <div class="text-[10px] text-amber-700 mt-1">Waiting: Supervisor / Manager</div>
                                @elseif($req->status === 'endorsed_centre')
                                    <div class="text-[10px] text-teal-700 mt-1">Endorsed · Waiting: Manager / Director</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 align-top text-right">
                                <div class="flex flex-wrap items-center justify-end gap-1">
                                    @if($req->status === 'submitted' && auth()->user()->hasPermission('finance.requisitions.endorse'))
                                        <form method="POST" action="{{ route('requisitions.endorse', $req) }}" class="inline">
                                            @csrf
                                            <button type="submit" data-confirm-title="{{ __('shms.req_endorse') }}" data-confirm="{{ __('shms.req_endorse_confirm', ['no' => $req->req_no]) }}" data-confirm-label="{{ __('shms.req_endorse') }}" data-confirm-variant="primary" class="px-2.5 py-1 min-h-[32px] rounded bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.req_endorse') }}</button>
                                        </form>
                                    @endif
                                    @if(in_array($req->status, ['submitted', 'endorsed_centre'], true) && auth()->user()->hasPermission('finance.requisitions.approve'))
                                        @php $needsDirector = (float)$req->estimated_total > $managerLimit && !auth()->user()->hasPermission('settings.users'); @endphp
                                        @if($needsDirector)
                                            <span class="text-[11px] font-semibold text-amber-700">{{ __('shms.req_director_only') }}</span>
                                        @else
                                            <button type="button" onclick="openShmsDrawer('decideReqDrawer-{{ $req->id }}')" class="px-2.5 py-1 min-h-[32px] rounded bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.req_approve_pay') }}</button>
                                        @endif
                                    @endif
                                    @if(in_array($req->status, ['disbursed', 'retired_pending_verify', 'verified_closed'], true) && !$req->received_into_stock_at && $req->category !== 'utilities' && $req->items->isNotEmpty() && auth()->user()->hasPermission('inventory.manage'))
                                        <button type="button" onclick="openShmsDrawer('receiveStockDrawer-{{ $req->id }}')" class="px-2.5 py-1 min-h-[32px] rounded bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                            {{ app()->getLocale() === 'sw' ? 'Ingiza Stoo ✓' : 'Receive to Store' }}
                                        </button>
                                    @endif
                                    @if($req->status === 'disbursed' && $disb)
                                        <button type="button" onclick="openShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="px-2.5 py-1 min-h-[32px] rounded bg-amber-500 hover:bg-amber-600 text-white font-semibold cursor-pointer">{{ __('shms.req_retire') }}</button>
                                    @endif
                                    @if($req->status === 'retired_pending_verify' && auth()->user()->hasPermission('finance.requisitions.approve'))
                                        <form method="POST" action="{{ route('requisitions.verify', $req) }}" class="inline">
                                            @csrf
                                            <button type="submit" data-confirm-title="{{ __('shms.req_verify_close') }}" data-confirm="{{ __('shms.req_verify_confirm', ['no' => $req->req_no]) }}" data-confirm-label="{{ __('shms.req_verify_close') }}" data-confirm-variant="primary" class="px-2.5 py-1 min-h-[32px] rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">{{ __('shms.req_verify_close') }}</button>
                                        </form>
                                    @endif
                                    @if(empty($isPureCook))
                                        <a href="{{ route('requisitions.pdf', $req) }}" class="px-2 py-1 min-h-[32px] inline-flex items-center rounded border border-teal-200 bg-teal-50 hover:bg-teal-100 text-[#0F766E] font-bold">Voucher PDF</a>
                                    @endif
                                    <button type="button" onclick="openShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="px-2 py-1 min-h-[32px] rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">{{ __('shms.details') }}</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 px-3 text-center text-slate-400">{{ __('shms.req_empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Mobile cards --}}
    <div class="md:hidden space-y-2.5">
        @forelse($requisitions as $req)
            @php
                $disb = $req->disbursement;
                $ret = $disb?->retirement;
                $isOverdue = $req->status === 'disbursed' && $disb && $disb->retirement_due_at->isPast() && !$ret;
                $bucket = match($req->status) { 'submitted', 'endorsed_centre' => 'pending', 'disbursed' => 'disbursed', default => 'retired' };
            @endphp
            <div data-bucket="{{ $bucket }}" class="req-row bg-white border border-slate-200 rounded-xl p-3 space-y-2 text-xs {{ $isOverdue ? 'border-rose-300' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-mono font-bold text-[#0B1F3A]">{{ $req->req_no }}</div>
                        <div class="font-semibold text-slate-900 line-clamp-2">{{ $req->title }}</div>
                        <div class="text-[11px] text-slate-500">{{ $req->centre?->name }} &bull; {{ $req->requester?->name }}</div>
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isOverdue ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $isOverdue ? __('shms.req_overdue_badge') : $reqStatus($req->status) }}</span>
                </div>
                <div class="flex items-center justify-between font-mono">
                    <span class="text-slate-500">{{ __('shms.req_col_estimated') }}: <strong class="text-slate-900">{{ number_format((float) $req->estimated_total) }}</strong></span>
                    @if($req->approved_total)<span class="text-[#0F766E]">{{ __('shms.req_col_approved') }}: <strong>{{ number_format((float) $req->approved_total) }}</strong></span>@endif
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @if($req->status === 'submitted' && auth()->user()->hasPermission('finance.requisitions.endorse'))
                        <form method="POST" action="{{ route('requisitions.endorse', $req) }}">
                            @csrf
                            <button type="submit" data-confirm-title="{{ __('shms.req_endorse') }}" data-confirm="{{ __('shms.req_endorse_confirm', ['no' => $req->req_no]) }}" data-confirm-label="{{ __('shms.req_endorse') }}" data-confirm-variant="primary" class="px-2.5 py-1 min-h-[34px] rounded bg-[#0B1F3A] text-white font-semibold cursor-pointer">{{ __('shms.req_endorse') }}</button>
                        </form>
                    @endif
                    @if($req->status === 'disbursed' && $disb)
                        <button type="button" onclick="openShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="px-2.5 py-1 min-h-[34px] rounded bg-amber-500 text-white font-semibold cursor-pointer">{{ __('shms.req_retire') }}</button>
                    @endif
                    @if(in_array($req->status, ['submitted', 'endorsed_centre'], true) && auth()->user()->hasPermission('finance.requisitions.approve') && ((float)$req->estimated_total <= $managerLimit || auth()->user()->hasPermission('settings.users')))
                        <button type="button" onclick="openShmsDrawer('decideReqDrawer-{{ $req->id }}')" class="px-2.5 py-1 min-h-[34px] rounded bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.req_approve_pay') }}</button>
                    @endif
                    @if($req->status === 'retired_pending_verify' && auth()->user()->hasPermission('finance.requisitions.approve'))
                        <form method="POST" action="{{ route('requisitions.verify', $req) }}">
                            @csrf
                            <button type="submit" data-confirm-title="{{ __('shms.req_verify_close') }}" data-confirm="{{ __('shms.req_verify_confirm', ['no' => $req->req_no]) }}" data-confirm-label="{{ __('shms.req_verify_close') }}" data-confirm-variant="primary" class="px-2.5 py-1 min-h-[34px] rounded bg-emerald-600 text-white font-semibold cursor-pointer">{{ __('shms.req_verify_close') }}</button>
                        </form>
                    @endif
                    <button type="button" onclick="openShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="px-2.5 py-1 min-h-[34px] rounded border border-slate-300 bg-white text-slate-700 font-semibold cursor-pointer">{{ __('shms.details') }}</button>
                </div>
            </div>
        @empty
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-xs text-slate-400">{{ __('shms.req_empty') }}</div>
        @endforelse
    </div>
</div>

{{-- Per-row drawers --}}
@foreach($requisitions as $req)
    @php
        $disb = $req->disbursement;
        $ret = $disb?->retirement;
        $steps = [
            ['submitted', __('shms.req_step_submitted'), in_array($req->status, ['submitted', 'endorsed_centre', 'disbursed', 'retired_pending_verify', 'closed'], true)],
            ['endorsed_centre', __('shms.req_step_endorsed'), in_array($req->status, ['endorsed_centre', 'disbursed', 'retired_pending_verify', 'closed'], true)],
            ['approved', __('shms.req_step_approved'), in_array($req->status, ['disbursed', 'retired_pending_verify', 'closed'], true)],
            ['disbursed', __('shms.req_step_disbursed'), in_array($req->status, ['disbursed', 'retired_pending_verify', 'closed'], true)],
            ['retired', __('shms.req_step_retired'), in_array($req->status, ['retired_pending_verify', 'closed'], true)],
        ];
    @endphp

    {{-- View details --}}
    <div id="viewReqDrawer-{{ $req->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="viewReqDrawer-{{ $req->id }}-title">
        <div onclick="closeShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                <h2 id="viewReqDrawer-{{ $req->id }}-title" class="text-sm font-bold text-slate-900 truncate">{{ $req->req_no }} — {{ $req->title }}</h2>
                <button type="button" onclick="closeShmsDrawer('viewReqDrawer-{{ $req->id }}')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 shrink-0 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                {{-- Workflow stepper --}}
                <ol class="grid grid-cols-5 gap-1" aria-label="{{ __('shms.req_workflow') }}">
                    @foreach($steps as $i => [$key, $label, $done])
                        <li class="flex flex-col items-center text-center gap-1">
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold {{ $done ? 'bg-[#0D9488] text-white' : 'bg-slate-100 text-slate-400 border border-slate-200' }}" aria-hidden="true">{{ $done ? '✓' : $i + 1 }}</span>
                            <span class="text-[9px] leading-tight {{ $done ? 'font-bold text-[#0F766E]' : 'text-slate-400' }}">{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>

                <div class="space-y-1">
                    <div class="font-semibold text-slate-500 uppercase text-[10px]">{{ __('shms.req_justification') }}</div>
                    <div class="text-slate-800">{{ $req->justification }}</div>
                    <div class="text-slate-500">{{ $req->centre?->name }} &bull; {{ $req->requester?->name }} &bull; {{ $req->created_at?->format('d M Y') }}</div>
                </div>

                @if($req->quote_photo_path ?? false)
                    <div>
                        <div class="font-semibold text-slate-500 uppercase text-[10px] mb-1">{{ __('shms.req_proforma_photo') }}</div>
                        <a href="{{ route('files.requisition.quote', $req) }}" target="_blank" rel="noopener" class="block rounded-lg border border-slate-200 overflow-hidden">
                            <img src="{{ route('files.requisition.quote', $req) }}" alt="{{ __('shms.req_proforma_photo') }}" class="max-h-48 w-full object-contain bg-slate-50" loading="lazy">
                        </a>
                    </div>
                @endif

                @if($req->items->isNotEmpty())
                    <div class="space-y-1.5">
                        <div class="font-semibold text-slate-500 uppercase text-[10px]">{{ __('shms.req_line_items') }}</div>
                        @foreach($req->items as $it)
                            <div class="flex justify-between p-2 rounded bg-slate-50 border border-slate-200 font-mono">
                                <span>{{ $it->item_name }} (x{{ $it->quantity }})</span>
                                <strong>{{ number_format((float) $it->quantity * (float) $it->unit_price) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($ret)
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 space-y-1.5">
                        <div class="font-bold text-emerald-900">{{ __('shms.req_retirement') }}: TZS {{ number_format((float) $ret->actual_spent) }}</div>
                        @if($ret->change_returned > 0)<div>{{ __('shms.req_change_returned') }}: TZS {{ number_format((float) $ret->change_returned) }}</div>@endif
                        @if($ret->notes)<div class="text-emerald-800">{{ $ret->notes }}</div>@endif
                        @php
                            $receipts = collect((array) $ret->receipt_photo_paths);
                            $photos = $receipts->filter(fn ($p) => \Illuminate\Support\Str::endsWith(strtolower((string) $p), ['.jpg', '.jpeg', '.png']));
                        @endphp
                        @if($photos->isNotEmpty())
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach($photos as $rpIdx => $rp)
                                    <a href="{{ route('files.retirement.receipt', [$ret, $rpIdx]) }}" target="_blank" rel="noopener" class="block w-20 h-20 rounded-lg border border-emerald-200 overflow-hidden bg-white">
                                        <img src="{{ route('files.retirement.receipt', [$ret, $rpIdx]) }}" alt="{{ __('shms.req_receipt_photo') }}" class="w-full h-full object-cover" loading="lazy">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-2 pt-1">
                            @foreach($receipts as $rpIdx => $rp)
                                <a href="{{ route('files.retirement.receipt', [$ret, $rpIdx]) }}" target="_blank" rel="noopener" class="underline font-semibold text-slate-900">{{ __('shms.req_receipt') }}</a>
                            @endforeach
                            @if($ret->after_work_photo_path)
                                <a href="{{ route('files.retirement.after', $ret) }}" target="_blank" rel="noopener" class="underline font-semibold text-emerald-700">{{ __('shms.req_after_photo') }}</a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
            <div class="sticky bottom-0 bg-white border-t border-slate-200 px-5 py-3 flex justify-end gap-2 shrink-0">
                @if($req->status === 'disbursed' && $disb)
                    <button type="button" onclick="closeShmsDrawer('viewReqDrawer-{{ $req->id }}');openShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="px-3.5 py-2 min-h-[40px] rounded-lg bg-amber-500 text-white font-semibold cursor-pointer">{{ __('shms.req_retire') }}</button>
                @endif
                <button type="button" onclick="closeShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
            </div>
        </div>
    </div>

    {{-- Approve / reject drawer --}}
    @if(in_array($req->status, ['submitted', 'endorsed_centre'], true) && auth()->user()->hasPermission('finance.requisitions.approve'))
        <div id="decideReqDrawer-{{ $req->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="decideReqDrawer-{{ $req->id }}-title">
            <div onclick="closeShmsDrawer('decideReqDrawer-{{ $req->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                    <h2 id="decideReqDrawer-{{ $req->id }}-title" class="text-sm font-bold text-slate-900">{{ __('shms.req_approve_pay') }} ({{ $req->req_no }})</h2>
                    <button type="button" onclick="closeShmsDrawer('decideReqDrawer-{{ $req->id }}')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('requisitions.decide', $req) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label for="approvedTotal-{{ $req->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_approved_amount') }} *</label>
                        <input id="approvedTotal-{{ $req->id }}" type="number" name="approved_total" value="{{ (int) $req->estimated_total }}" min="100" step="500" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                    </div>
                    <div>
                        <label for="channel-{{ $req->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_channel') }} *</label>
                        <select id="channel-{{ $req->id }}" name="channel" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                            <option value="mpesa">{{ __('shms.pay_mpesa') }}</option>
                            <option value="cash">{{ __('shms.req_petty_cash') }}</option>
                            <option value="bank">{{ __('shms.pay_bank') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="txref-{{ $req->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_txn_ref') }}</label>
                        <input id="txref-{{ $req->id }}" type="text" name="transaction_ref" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                    </div>
                    <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('decideReqDrawer-{{ $req->id }}')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                        <button type="submit" name="decision" value="reject" data-confirm-title="{{ __('shms.req_reject') }}" data-confirm="{{ __('shms.req_reject_confirm', ['no' => $req->req_no]) }}" data-confirm-label="{{ __('shms.req_reject') }}" data-confirm-variant="danger" class="px-4 py-2 min-h-[40px] rounded-lg bg-rose-600 text-white font-semibold cursor-pointer">{{ __('shms.req_reject') }}</button>
                        <button type="submit" name="decision" value="approve_disburse" data-confirm-title="{{ __('shms.req_approve_pay') }}" data-confirm="{{ __('shms.req_approve_confirm', ['no' => $req->req_no]) }}" data-confirm-label="{{ __('shms.req_approve_pay') }}" data-confirm-variant="primary" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.req_approve_pay') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Retire drawer --}}
    @if($req->status === 'disbursed' && $disb)
        <div id="retireReqDrawer-{{ $req->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="retireReqDrawer-{{ $req->id }}-title">
            <div onclick="closeShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between shrink-0">
                    <h2 id="retireReqDrawer-{{ $req->id }}-title" class="text-sm font-bold text-slate-900">{{ __('shms.req_retire') }} ({{ $req->req_no }})</h2>
                    <button type="button" onclick="closeShmsDrawer('retireReqDrawer-{{ $req->id }}')" aria-label="{{ __('shms.close') }}" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
                </div>
                <form method="POST" action="{{ route('requisitions.retire', $req) }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 flex justify-between font-mono text-amber-900">
                        <span>{{ __('shms.req_disbursed') }}: <strong>{{ number_format((float) $disb->disbursed_amount) }}</strong></span>
                        <span>{{ __('shms.req_due') }}: {{ $disb->retirement_due_at->format('d M Y') }}</span>
                    </div>
                    <div>
                        <label for="actualSpent-{{ $req->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_actual_spent') }} *</label>
                        <input id="actualSpent-{{ $req->id }}" type="number" name="actual_spent" value="{{ (int) $disb->disbursed_amount }}" min="0" required
                               oninput="updateChenji(this, {{ (float) $disb->disbursed_amount }}, 'chenji-{{ $req->id }}')"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] font-mono">
                    </div>
                    <div id="chenji-{{ $req->id }}" class="text-[11px] font-mono font-bold text-[#0F766E]" aria-live="polite">{{ __('shms.req_change_return') }} 0 TZS</div>
                    <div>
                        <label for="receiptPhoto-{{ $req->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_receipt_photo') }}</label>
                        <input id="receiptPhoto-{{ $req->id }}" type="file" name="receipt_photo" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-slate-600 text-xs">
                    </div>
                    <div>
                        <label for="afterPhoto-{{ $req->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_after_photo_optional') }}</label>
                        <input id="afterPhoto-{{ $req->id }}" type="file" name="after_work_photo" accept=".jpg,.jpeg,.png" class="w-full text-slate-600 text-xs">
                    </div>
                    <div>
                        <label for="retireNotes-{{ $req->id }}" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_spend_notes') }}</label>
                        <input id="retireNotes-{{ $req->id }}" type="text" name="notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
                    </div>
                    <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                        <button type="submit" data-confirm-title="{{ __('shms.req_retire') }}" data-confirm="{{ __('shms.req_retire_confirm', ['no' => $req->req_no]) }}" data-confirm-label="{{ __('shms.req_retire') }}" data-confirm-variant="warning" class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">{{ __('shms.req_retire') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Receive into Store Drawer (1-click conversion from delivered requisition to Store stock) --}}
    @if(in_array($req->status, ['disbursed', 'retired_pending_verify', 'verified_closed'], true) && !$req->received_into_stock_at && $req->category !== 'utilities' && $req->items->isNotEmpty() && auth()->user()->hasPermission('inventory.manage'))
        <div id="receiveStockDrawer-{{ $req->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="receiveStockDrawer-{{ $req->id }}-title">
            <div onclick="closeShmsDrawer('receiveStockDrawer-{{ $req->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between shrink-0">
                    <div>
                        <h2 id="receiveStockDrawer-{{ $req->id }}-title" class="text-sm font-extrabold">
                            {{ app()->getLocale() === 'sw' ? 'Ingiza Bidhaa Kwenye Stoo' : 'Receive into Store' }} ({{ $req->req_no }})
                        </h2>
                        <p class="text-[11px] text-slate-300 mt-0.5">{{ $req->title }}</p>
                    </div>
                    <button type="button" onclick="closeShmsDrawer('receiveStockDrawer-{{ $req->id }}')" aria-label="{{ __('shms.close') }}" class="text-slate-300 hover:text-white cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('requisitions.receive-stock', $req) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    <p class="text-slate-600">
                        {{ app()->getLocale() === 'sw' ? 'Thibitisha kiasi halisi kilichofika ili kiingizwe moja kwa moja kwenye Stoo (purchase_in).' : 'Confirm actual quantities delivered to convert these items directly into Store stock.' }}
                    </p>
                    <div class="space-y-2">
                        @foreach($req->items as $li)
                            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-bold text-[#0F172A] truncate">{{ $li->item_name }}</div>
                                    <div class="text-[10.5px] text-slate-500 font-mono">
                                        Requested: {{ number_format((float) $li->quantity, 1) }}
                                        @if($li->inventoryItem)
                                            &middot; Linked: {{ $li->inventoryItem->sku }}
                                        @endif
                                    </div>
                                </div>
                                <div class="shrink-0">
                                    <label class="sr-only" for="recQty-{{ $li->id }}">Delivered Qty</label>
                                    <input id="recQty-{{ $li->id }}" type="number" name="received_qtys[{{ $li->id }}]" value="{{ (float) $li->quantity }}" min="0" step="0.5" required
                                           class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-right font-bold">
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('receiveStockDrawer-{{ $req->id }}')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                            {{ app()->getLocale() === 'sw' ? 'Thibitisha & Ingiza Stoo ✓' : 'Confirm & Add to Store ✓' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

{{-- New requisition pop-up modal (centered for clean list building) --}}
<div id="newRequisitionDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="newRequisitionDrawer-title">
    <div onclick="closeShmsDrawer('newRequisitionDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
    <div class="relative w-full max-w-xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between shrink-0">
            <div>
                <h2 id="newRequisitionDrawer-title" class="text-sm font-extrabold">{{ !empty($isPureCook) ? (app()->getLocale() === 'sw' ? 'Andaa Orodha ya Mahitaji ya Jiko' : 'New Kitchen Supply Request') : __('shms.req_new') }}</h2>
                @if(!empty($isPureCook))
                    <p class="text-[11px] text-slate-300 mt-0.5">{{ app()->getLocale() === 'sw' ? 'Likishathibitishwa, bidhaa zote zitaingia moja kwa moja kwenye Stoo ya Jiko.' : 'Once confirmed by Management, all items automatically enter Kitchen Store.' }}</p>
                @endif
            </div>
            <button type="button" onclick="closeShmsDrawer('newRequisitionDrawer')" aria-label="{{ __('shms.close') }}" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('requisitions.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="reqCentre" class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select id="reqCentre" name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}" @selected((string)($prefill['centre_id'] ?? '') === (string)$c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="reqCategory" class="block font-semibold text-slate-700 mb-1">{{ __('shms.tar_category') }} *</label>
                    <select id="reqCategory" name="category" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                        @php
                            $pfCat = old('category', $prefill['category'] ?? (!empty($isPureCook) ? 'kitchen_food' : 'maintenance'));
                            $reqCats = !empty($isPureCook) ? ['kitchen_food'] : ['maintenance', 'kitchen_food', 'medical_pharmacy', 'utilities', 'operations'];
                        @endphp
                        @foreach($reqCats as $cat)
                            <option value="{{ $cat }}" @selected($pfCat === $cat)>{{ __('shms.req_cat_' . $cat) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if(!empty($canAccessMaintenance) && empty($isPureCook))
            <div>
                <label for="reqTicket" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_linked_ticket') }}</label>
                <select id="reqTicket" name="maintenance_ticket_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px] bg-white">
                    <option value="">-- {{ __('shms.optional') }} --</option>
                    @foreach($openTickets as $ot)
                        <option value="{{ $ot->id }}" @selected((string)($prefill['maintenance_ticket_id'] ?? '') === (string)$ot->id)>{{ $ot->ticket_no }} — {{ Str::limit($ot->title, 28) }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div>
                <label for="reqTitle" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_title') }} *</label>
                <input id="reqTitle" type="text" name="title" required value="{{ old('title', $prefill['title'] ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[40px]">
            </div>
            <div>
                <label for="reqJustification" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_justification') }} *</label>
                <textarea id="reqJustification" name="justification" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('justification') }}</textarea>
            </div>
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase text-slate-600">{{ __('shms.req_line_items') }}</span>
                    <button type="button" onclick="addReqItemRow()" class="px-2 py-1 min-h-[30px] rounded bg-[#0F172A] text-white text-[10px] font-bold cursor-pointer">+ {{ __('shms.req_add_line') }}</button>
                </div>
                <div id="reqItemsContainer" class="space-y-2">
                    <div class="space-y-1.5 border-b border-slate-200 pb-2">
                        @if(isset($kitchenStoreItems) && $kitchenStoreItems->isNotEmpty())
                            <select name="items[0][inventory_item_id]" onchange="syncStoreItemToReqRow(this, 0)" class="w-full rounded-lg border border-teal-200 bg-teal-50/40 px-2.5 py-1.5 text-xs text-slate-700">
                                <option value="">-- {{ app()->getLocale() === 'sw' ? 'Chagua kutoka Stoo ya Jiko (au andika mpya chini)' : 'Pick from Kitchen Store (or type new below)' }} --</option>
                                @foreach($kitchenStoreItems as $ksi)
                                    <option value="{{ $ksi->id }}" data-name="{{ $ksi->item_name }}" data-cost="{{ (int) $ksi->unit_avg_cost }}">
                                        {{ $ksi->item_name }} ({{ number_format((float) $ksi->current_stock, 1) }} {{ $ksi->unit }} left)
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        <input id="reqItemName-0" type="text" name="items[0][item_name]" required value="{{ old('item_name', $prefill['item_name'] ?? '') }}" placeholder="{{ __('shms.req_item_placeholder') }}" aria-label="{{ __('shms.req_item_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[38px] bg-white">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="items[0][quantity]" value="1" min="0.5" step="0.5" required placeholder="{{ __('shms.col_qty') }}" aria-label="{{ __('shms.col_qty') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[38px] font-mono bg-white">
                            <input id="reqItemPrice-0" type="number" name="items[0][unit_price]" min="500" step="500" required placeholder="{{ __('shms.req_unit_price') }}" aria-label="{{ __('shms.req_unit_price') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[38px] font-mono bg-white">
                        </div>
                    </div>
                </div>
            </div>
            <div>
                <label for="reqQuotePhoto" class="block font-semibold text-slate-700 mb-1">{{ __('shms.req_proforma_photo_optional') }}</label>
                <input id="reqQuotePhoto" type="file" name="quote_photo" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-slate-600 text-xs">
            </div>
            <div class="sticky bottom-0 bg-white pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newRequisitionDrawer')" class="px-4 py-2 min-h-[40px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                <button type="submit" @disabled($userHasOverdueLock) class="px-4 py-2 min-h-[40px] rounded-lg bg-[#0D9488] disabled:bg-slate-300 text-white font-bold cursor-pointer">{{ __('shms.req_submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@php
    $reqKitchenItemsJs = isset($kitchenStoreItems)
        ? $kitchenStoreItems->map(fn ($ksi) => [
            'id' => $ksi->id,
            'name' => $ksi->item_name,
            'unit' => $ksi->unit,
            'stock' => (float) $ksi->current_stock,
            'cost' => (int) $ksi->unit_avg_cost,
        ])->values()->all()
        : [];
@endphp
<script>
const SHMS_REQ_KITCHEN_ITEMS = @json($reqKitchenItemsJs);
let reqItemRowIdx = 1;

function syncStoreItemToReqRow(sel, idx) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const nameEl = document.getElementById('reqItemName-' + idx);
    const priceEl = document.getElementById('reqItemPrice-' + idx);
    if (nameEl && opt.dataset.name) nameEl.value = opt.dataset.name;
    if (priceEl && opt.dataset.cost && Number(opt.dataset.cost) > 0) priceEl.value = opt.dataset.cost;
}

function addReqItemRow() {
    const c = document.getElementById('reqItemsContainer');
    if (!c) return;
    const idx = reqItemRowIdx++;
    const div = document.createElement('div');
    div.className = 'space-y-1.5 border-b border-slate-200 pb-2';

    if (SHMS_REQ_KITCHEN_ITEMS.length > 0) {
        const sel = document.createElement('select');
        sel.name = 'items[' + idx + '][inventory_item_id]';
        sel.className = 'w-full rounded-lg border border-teal-200 bg-teal-50/40 px-2.5 py-1.5 text-xs text-slate-700';
        const o0 = document.createElement('option');
        o0.value = '';
        o0.textContent = '-- Pick from Kitchen Store (optional) --';
        sel.appendChild(o0);
        SHMS_REQ_KITCHEN_ITEMS.forEach(it => {
            const o = document.createElement('option');
            o.value = String(it.id);
            o.dataset.name = it.name;
            o.dataset.cost = String(it.cost);
            o.textContent = it.name + ' (' + it.stock.toFixed(1) + ' ' + it.unit + ' left)';
            sel.appendChild(o);
        });
        sel.onchange = function () { syncStoreItemToReqRow(sel, idx); };
        div.appendChild(sel);
    }

    const inner = document.createElement('div');
    inner.className = 'space-y-1.5';
    inner.innerHTML = `
        <input id="reqItemName-${idx}" type="text" name="items[${idx}][item_name]" required placeholder="@js(__('shms.req_item_placeholder'))" aria-label="@js(__('shms.req_item_placeholder'))" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs min-h-[38px] bg-white">
        <div class="grid grid-cols-2 gap-2">
            <input type="number" name="items[${idx}][quantity]" value="1" min="0.5" step="0.5" required placeholder="@js(__('shms.col_qty'))" aria-label="@js(__('shms.col_qty'))" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs min-h-[38px] font-mono bg-white">
            <input id="reqItemPrice-${idx}" type="number" name="items[${idx}][unit_price]" min="500" step="500" required placeholder="@js(__('shms.req_unit_price'))" aria-label="@js(__('shms.req_unit_price'))" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs min-h-[38px] font-mono bg-white">
        </div>
    `;
    div.appendChild(inner);
    c.appendChild(div);
}

function updateChenji(input, disbursed, targetId) {
    const spent = parseFloat(input.value || '0');
    const el = document.getElementById(targetId);
    if (!el) return;
    const diff = disbursed - spent;
    if (diff >= 0) {
        el.textContent = @js(__('shms.req_change_return')) + ' ' + Math.round(diff).toLocaleString() + ' TZS';
        el.className = 'text-[11px] font-mono font-bold text-[#0F766E]';
    } else {
        el.textContent = @js(__('shms.req_excess_spent')) + ' ' + Math.round(Math.abs(diff)).toLocaleString() + ' TZS';
        el.className = 'text-[11px] font-mono font-bold text-amber-800';
    }
}

function filterReqStatus(bucket, btn) {
    document.querySelectorAll('.req-filter-btn').forEach(b => {
        b.setAttribute('aria-selected', 'false');
        b.className = 'req-filter-btn px-3 py-1.5 min-h-[34px] rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer';
    });
    btn.setAttribute('aria-selected', 'true');
    btn.className = 'req-filter-btn px-3 py-1.5 min-h-[34px] rounded-lg font-semibold bg-[#0F172A] text-white cursor-pointer';
    document.querySelectorAll('.req-row').forEach(row => {
        row.classList.toggle('hidden', bucket !== 'all' && row.dataset.bucket !== bucket);
    });
}
</script>
@endpush
