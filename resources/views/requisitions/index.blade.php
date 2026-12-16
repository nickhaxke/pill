@extends('layouts.app')

@section('title', __('shms.nav_requisitions') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $role = auth()->user()->roleEnum();
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_requisitions') }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs font-bold">
                {{ $requisitions->count() }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" onclick="openShmsDrawer('newRequisitionDrawer')" @disabled($userHasOverdueLock)
                    class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] disabled:bg-slate-300 text-white font-semibold cursor-pointer">
                + {{ $sw ? 'Ombi Jipya la Fedha' : 'New Requisition' }}
            </button>
            <a href="{{ route('maintenance.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-semibold">
                {{ __('shms.nav_maintenance') }}
            </a>
        </div>
    </div>

    {{-- Overdue Notice (Concise) --}}
    @if($userHasOverdueLock)
        <div class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs font-semibold flex items-center justify-between gap-2">
            <span>
                &#128274; {{ $sw ? 'Una marejesho yaliyochelewa (>72h). Kamilisha marejesho ili kuomba fedha nyingine.' : 'Overdue cash advance (>72h). Submit retirement receipts below before creating a new request.' }}
            </span>
        </div>
    @elseif($overdueAdvances->count() > 0)
        <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center gap-2">
            <span class="font-bold">&#9888; {{ $overdueAdvances->count() }} {{ $sw ? 'Marejesho (>72h):' : 'Overdue Retirements (>72h):' }}</span>
            @foreach($overdueAdvances as $oa)
                <span class="font-mono px-2 py-0.5 rounded bg-white border border-amber-200">
                    {{ $oa->requisition?->req_no }} ({{ $oa->custodian?->name }})
                </span>
            @endforeach
        </div>
    @endif

    {{-- Status Filter Tabs --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2 flex flex-wrap items-center gap-1 text-xs">
        <button type="button" onclick="filterReqStatus('all', this)" class="req-filter-btn px-3 py-1.5 rounded-lg font-semibold bg-[#0F172A] text-white cursor-pointer">
            {{ $sw ? 'Yote' : 'All' }}
        </button>
        <button type="button" onclick="filterReqStatus('pending', this)" class="req-filter-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">
            {{ $sw ? 'Yanayosubiri Idhini' : 'Pending Approval' }}
        </button>
        <button type="button" onclick="filterReqStatus('disbursed', this)" class="req-filter-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">
            {{ $sw ? 'Yaliyotolewa (Marejesho)' : 'Disbursed (To Retire)' }}
        </button>
        <button type="button" onclick="filterReqStatus('retired', this)" class="req-filter-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">
            {{ $sw ? 'Yaliyokamilika' : 'Retired / Closed' }}
        </button>
    </div>

    {{-- Requisitions Pipeline Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] text-xs text-left table-fixed">
                <colgroup>
                    <col class="w-[19%]">
                    <col class="w-[27%]">
                    <col class="w-[9%]">
                    <col class="w-[11%]">
                    <col class="w-[10%]">
                    <col class="w-[24%]">
                </colgroup>
                <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">{{ $sw ? 'Namba & Kituo' : 'Req # & Centre' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Maelezo & Muombaji' : 'Purpose & Requester' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Makadirio' : 'Estimated' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Idhinishwa / Matumizi' : 'Approved / Retired' }}</th>
                        <th class="py-2.5 px-3">{{ $sw ? 'Hali' : 'Status' }}</th>
                        <th class="py-2.5 px-3 text-right">{{ $sw ? 'Hatua' : 'Actions' }}</th>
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
                        @endphp
                        <tr data-bucket="{{ $bucket }}" class="req-row hover:bg-slate-50/70 {{ $isOverdue ? 'bg-rose-50/30' : '' }}">
                            <td class="py-2.5 px-3 align-top">
                                <div class="font-mono font-bold text-slate-900 truncate">{{ $req->req_no }}</div>
                                <div class="text-[11px] text-slate-500 truncate" title="{{ $req->centre?->name }} &bull; {{ str_replace('_', ' ', $req->category) }}">{{ $req->centre?->name }} &bull; {{ str_replace('_', ' ', $req->category) }}</div>
                            </td>
                            <td class="py-2.5 px-3 align-top">
                                <div class="font-semibold text-slate-900 truncate" title="{{ $req->title }}">{{ $req->title }}</div>
                                @php
                                    $reqSub = trim(($req->requester?->name ?? '').($req->items->isNotEmpty() ? ' • '.$req->items->pluck('item_name')->implode(', ') : ''));
                                @endphp
                                <div class="text-[11px] text-slate-500 truncate" title="{{ $reqSub }}">{{ $reqSub }}</div>
                            </td>
                            <td class="py-2.5 px-3 align-top text-right font-mono font-semibold text-slate-700 whitespace-nowrap">
                                {{ number_format($req->estimated_total) }}
                            </td>
                            <td class="py-2.5 px-3 align-top text-right font-mono whitespace-nowrap">
                                @if($req->approved_total)
                                    <div class="font-bold text-[#0F766E]">{{ number_format($req->approved_total) }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                                @if($ret)
                                    <div class="text-[10px] text-slate-500">
                                        {{ $sw ? 'Matumizi' : 'Spent' }}: {{ number_format($ret->actual_spent) }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 align-top">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase leading-tight {{ match($req->status) {
                                    'closed' => 'bg-emerald-100 text-emerald-800',
                                    'retired_pending_verify' => 'bg-teal-100 text-[#0F766E]',
                                    'disbursed' => $isOverdue ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-800',
                                    'rejected' => 'bg-rose-100 text-rose-700',
                                    default => 'bg-sky-100 text-sky-800',
                                } }}">
                                    {{ $isOverdue ? ($sw ? 'IMECHELEWA >72H' : 'OVERDUE >72H') : strtoupper(str_replace('_', ' ', $req->status)) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 align-top text-right">
                                <div class="flex flex-wrap items-center justify-end gap-1">
                                @if($req->status === 'submitted' && $role->canEndorseRequisition())
                                    <form method="POST" action="{{ route('requisitions.endorse', $req) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-[#0F172A] text-white font-semibold cursor-pointer">
                                            {{ $sw ? 'Pitisha' : 'Endorse' }}
                                        </button>
                                    </form>
                                @endif

                                @if(in_array($req->status, ['submitted', 'endorsed_centre'], true) && $role->canApproveRequisition())
                                    @php $needsDirector = (float)$req->estimated_total > $managerLimit && !$role->canEditStaffAndRoles(); @endphp
                                    @if($needsDirector)
                                        <span class="text-[11px] font-semibold text-amber-700">{{ $sw ? 'Inahitaji Mkurugenzi' : 'Director Only' }}</span>
                                    @else
                                        <button type="button" onclick="openShmsDrawer('decideReqDrawer-{{ $req->id }}')" class="px-2.5 py-1 rounded bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                                            {{ $sw ? 'Idhinisha / Lipa' : 'Approve & Pay' }}
                                        </button>
                                    @endif
                                @endif

                                @if($req->status === 'disbursed' && $disb)
                                    <button type="button" onclick="openShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="px-2.5 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white font-semibold cursor-pointer">
                                        {{ $sw ? 'Weka Marejesho' : 'Retire' }}
                                    </button>
                                @endif

                                @if($req->status === 'retired_pending_verify' && $role->canApproveRequisition())
                                    <form method="POST" action="{{ route('requisitions.verify', $req) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">
                                            {{ $sw ? 'Thibitisha & Funga' : 'Verify & Close' }}
                                        </button>
                                    </form>
                                @endif

                                <button type="button" onclick="openShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer">
                                    {{ $sw ? 'Tazama' : 'Details' }}
                                </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna maombi ya fedha bado.' : 'No expense requisitions submitted yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Per-Row Drawers (Approve/Disburse, Retire, View Details) --}}
@foreach($requisitions as $req)
    @php
        $disb = $req->disbursement;
        $ret = $disb?->retirement;
    @endphp

    {{-- Details Drawer --}}
    <div id="viewReqDrawer-{{ $req->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900 truncate">{{ $req->req_no }} &mdash; {{ $req->title }}</h2>
                <button type="button" onclick="closeShmsDrawer('viewReqDrawer-{{ $req->id }}')" class="w-7 h-7 shrink-0 rounded-lg text-slate-500 hover:bg-slate-100 text-sm font-semibold cursor-pointer" aria-label="Close">&#10005;</button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                <div class="space-y-1">
                    <div class="font-semibold text-slate-500 uppercase text-[10px]">{{ $sw ? 'Sababu' : 'Justification' }}</div>
                    <div class="text-slate-800">{{ $req->justification }}</div>
                    <div class="text-slate-500">{{ $req->centre?->name }} &bull; {{ $req->requester?->name }}</div>
                </div>
                @if($req->items->isNotEmpty())
                    <div class="space-y-1.5">
                        <div class="font-semibold text-slate-500 uppercase text-[10px]">{{ $sw ? 'Mchanganuo' : 'Line Items' }}</div>
                        @foreach($req->items as $it)
                            <div class="flex justify-between p-2 rounded bg-slate-50 border border-slate-200 font-mono">
                                <span>{{ $it->item_name }} (x{{ $it->quantity }})</span>
                                <strong>{{ number_format($it->quantity * $it->unit_price) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if($ret)
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 space-y-1">
                        <div class="font-bold text-emerald-900">{{ $sw ? 'Marejesho' : 'Retirement' }}: TZS {{ number_format($ret->actual_spent) }}</div>
                        @if($ret->change_returned > 0)<div>{{ $sw ? 'Chenji iliyorejeshwa' : 'Change Returned' }}: TZS {{ number_format($ret->change_returned) }}</div>@endif
                        @if($ret->notes)<div class="text-emerald-800">{{ $ret->notes }}</div>@endif
                        <div class="flex flex-wrap gap-2 pt-1">
                            @foreach((array) $ret->receipt_photo_paths as $rp)
                                <a href="{{ asset('storage/' . $rp) }}" target="_blank" class="underline font-semibold text-slate-900">{{ $sw ? 'Risiti' : 'Receipt' }}</a>
                            @endforeach
                            @if($ret->after_work_photo_path)
                                <a href="{{ asset('storage/' . $ret->after_work_photo_path) }}" target="_blank" class="underline font-semibold text-emerald-700">{{ $sw ? 'Picha Baada ya Kazi' : 'After-Work Photo' }}</a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Approve & Disburse Drawer --}}
    @if(in_array($req->status, ['submitted', 'endorsed_centre'], true) && $role->canApproveRequisition())
        <div id="decideReqDrawer-{{ $req->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('decideReqDrawer-{{ $req->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Idhinisha & Toa Fedha' : 'Approve & Disburse' }} ({{ $req->req_no }})</h2>
                    <button type="button" onclick="closeShmsDrawer('decideReqDrawer-{{ $req->id }}')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('requisitions.decide', $req) }}" class="p-5 space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kiasi Kilichoidhinishwa (TZS) *' : 'Approved Amount (TZS) *' }}</label>
                        <input type="number" name="approved_total" value="{{ (int) $req->estimated_total }}" min="100" step="500" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Njia ya Malipo *' : 'Disbursement Channel *' }}</label>
                        <select name="channel" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                            <option value="mpesa">M-Pesa</option>
                            <option value="cash">Petty Cash</option>
                            <option value="bank">Bank</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Namba ya Muamala / Sababu' : 'Transaction Ref / Reason' }}</label>
                        <input type="text" name="transaction_ref" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="submit" name="decision" value="reject" class="px-4 py-2 rounded-lg bg-rose-600 text-white font-semibold cursor-pointer">{{ $sw ? 'Kataa' : 'Reject' }}</button>
                        <button type="submit" name="decision" value="approve_disburse" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ $sw ? 'Idhinisha & Toa Fedha' : 'Approve & Disburse' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Retire (Marejesho) Drawer --}}
    @if($req->status === 'disbursed' && $disb)
        <div id="retireReqDrawer-{{ $req->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Wasilisha Marejesho' : 'Submit Retirement' }} ({{ $req->req_no }})</h2>
                    <button type="button" onclick="closeShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('requisitions.retire', $req) }}" enctype="multipart/form-data" class="p-5 space-y-3.5 text-xs">
                    @csrf
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 flex justify-between font-mono text-amber-900">
                        <span>{{ $sw ? 'Iliyotolewa' : 'Disbursed' }}: <strong>{{ number_format($disb->disbursed_amount) }}</strong></span>
                        <span>{{ $sw ? 'Mwisho' : 'Due' }}: {{ $disb->retirement_due_at->format('Y-m-d') }}</span>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Matumizi Halisi (TZS) *' : 'Actual Spent (TZS) *' }}</label>
                        <input type="number" name="actual_spent" value="{{ (int) $disb->disbursed_amount }}" min="0" required
                               oninput="updateChenji(this, {{ (float) $disb->disbursed_amount }}, 'chenji-{{ $req->id }}')"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div id="chenji-{{ $req->id }}" class="text-[11px] font-mono font-bold text-[#0F766E]">
                        {{ $sw ? 'Chenji ya Kurudisha:' : 'Change to Return:' }} 0 TZS
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Picha ya Risiti' : 'Receipt Photo' }}</label>
                        <input type="file" name="receipt_photo" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-slate-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Picha Baada ya Kazi (Hiari)' : 'After-Work Photo (Optional)' }}</label>
                        <input type="file" name="after_work_photo" accept=".jpg,.jpeg,.png" class="w-full text-slate-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelezo ya Matumizi / Chenji' : 'Notes on Spend / Change Returned' }}</label>
                        <input type="text" name="notes" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('retireReqDrawer-{{ $req->id }}')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">{{ $sw ? 'Wasilisha Marejesho' : 'Submit Retirement' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

{{-- Slide-Over Drawer: New Requisition --}}
<div id="newRequisitionDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('newRequisitionDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Ombi Jipya la Fedha' : 'New Expense Requisition' }}</h2>
            <button type="button" onclick="closeShmsDrawer('newRequisitionDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('requisitions.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                    <select name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($accessibleCentres as $c)
                            <option value="{{ $c->id }}" @selected((string)($prefill['centre_id'] ?? '') === (string)$c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kategoria *' : 'Category *' }}</label>
                    <select name="category" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @php $pfCat = old('category', $prefill['category'] ?? 'maintenance'); @endphp
                        <option value="maintenance" @selected($pfCat === 'maintenance')>{{ $sw ? 'Matengenezo' : 'Maintenance' }}</option>
                        <option value="kitchen_food" @selected($pfCat === 'kitchen_food')>{{ $sw ? 'Jiko & Chakula' : 'Kitchen & Food' }}</option>
                        <option value="medical_pharmacy" @selected($pfCat === 'medical_pharmacy')>{{ $sw ? 'Dawa & Kliniki' : 'Medical / Pharmacy' }}</option>
                        <option value="utilities" @selected($pfCat === 'utilities')>{{ $sw ? 'Maji & Umeme' : 'Utilities' }}</option>
                        <option value="operations" @selected($pfCat === 'operations')>{{ $sw ? 'Uendeshaji' : 'Operations' }}</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Tiketi ya Matengenezo' : 'Linked Maintenance Ticket' }}</label>
                <select name="maintenance_ticket_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="">-- {{ $sw ? 'Si lazima' : 'Optional' }} --</option>
                    @foreach($openTickets as $ot)
                        <option value="{{ $ot->id }}" @selected((string)($prefill['maintenance_ticket_id'] ?? '') === (string)$ot->id)>{{ $ot->ticket_no }} — {{ Str::limit($ot->title, 28) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Kichwa cha Ombi *' : 'Requisition Title *' }}</label>
                <input type="text" name="title" required value="{{ old('title', $prefill['title'] ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Sababu / Uthibitisho *' : 'Justification *' }}</label>
                <textarea name="justification" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ old('justification') }}</textarea>
            </div>

            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase text-slate-600">{{ $sw ? 'Mchanganuo wa Vitu' : 'Line Items' }}</span>
                    <button type="button" onclick="addReqItemRow()" class="px-2 py-0.5 rounded bg-[#0F172A] text-white text-[10px] font-bold cursor-pointer">+ {{ $sw ? 'Ongeza' : 'Add Line' }}</button>
                </div>
                <div id="reqItemsContainer" class="space-y-2">
                    <div class="space-y-1.5 border-b border-slate-200 pb-2">
                        <input type="text" name="items[0][item_name]" required value="{{ old('item_name', $prefill['item_name'] ?? '') }}" placeholder="{{ $sw ? 'Kitu / Kazi *' : 'Item / Labor *' }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="items[0][quantity]" value="1" min="0.5" step="0.5" required placeholder="Qty *" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono bg-white">
                            <input type="number" name="items[0][unit_price]" min="500" step="500" required placeholder="{{ $sw ? 'Bei (TZS) *' : 'Unit Price *' }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono bg-white">
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Picha ya Proforma (Hiari)' : 'Proforma Quote (Optional)' }}</label>
                <input type="file" name="quote_photo" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-slate-600">
            </div>

            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newRequisitionDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" @disabled($userHasOverdueLock) class="px-4 py-2 rounded-lg bg-[#0D9488] disabled:bg-slate-300 text-white font-bold cursor-pointer">
                    {{ $sw ? 'Tuma Ombi' : 'Submit Requisition' }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let reqItemRowIdx = 1;
function addReqItemRow() {
    const c = document.getElementById('reqItemsContainer');
    if (!c) return;
    const div = document.createElement('div');
    div.className = 'space-y-1.5 border-b border-slate-200 pb-2';
    div.innerHTML = `
        <input type="text" name="items[${reqItemRowIdx}][item_name]" required placeholder="{{ $sw ? 'Kitu / Kazi *' : 'Item / Labor *' }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
        <div class="grid grid-cols-2 gap-2">
            <input type="number" name="items[${reqItemRowIdx}][quantity]" value="1" min="0.5" step="0.5" required class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono bg-white">
            <input type="number" name="items[${reqItemRowIdx}][unit_price]" min="500" step="500" required placeholder="Unit Price *" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono bg-white">
        </div>
    `;
    c.appendChild(div);
    reqItemRowIdx++;
}

function updateChenji(input, disbursed, targetId) {
    const spent = parseFloat(input.value || '0');
    const el = document.getElementById(targetId);
    if (!el) return;
    const diff = disbursed - spent;
    if (diff >= 0) {
        el.textContent = `{{ $sw ? 'Chenji ya Kurudisha:' : 'Change to Return:' }} ${Math.round(diff).toLocaleString()} TZS`;
        el.className = 'text-[11px] font-mono font-bold text-[#0F766E]';
    } else {
        el.textContent = `{{ $sw ? 'Ziada Iliyotumika:' : 'Excess Spent:' }} ${Math.round(Math.abs(diff)).toLocaleString()} TZS`;
        el.className = 'text-[11px] font-mono font-bold text-amber-800';
    }
}

function filterReqStatus(bucket, btn) {
    document.querySelectorAll('.req-filter-btn').forEach(b => {
        b.className = 'req-filter-btn px-3 py-1.5 rounded-lg font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer';
    });
    btn.className = 'req-filter-btn px-3 py-1.5 rounded-lg font-semibold bg-[#0F172A] text-white cursor-pointer';
    document.querySelectorAll('.req-row').forEach(row => {
        row.classList.toggle('hidden', bucket !== 'all' && row.dataset.bucket !== bucket);
    });
}
</script>
@endsection
