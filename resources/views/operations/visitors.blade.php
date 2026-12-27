@extends('layouts.app')

@section('title', __('shms.nav_visitors') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $role = auth()->user()->roleEnum();
    $canOverrideProbation = auth()->user()->hasPermission('operations.override');
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $filterType = $filterType ?? 'all';
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <div>
                <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_visitors') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.visitors_subtitle') }}</p>
            </div>
            <div class="inline-flex rounded-lg bg-white border border-slate-200 p-0.5 text-xs font-semibold">
                @foreach([
                    'all' => __('shms.filter_all'),
                    'visitor' => __('shms.filter_visitors'),
                    'home_pass' => __('shms.filter_home_passes'),
                    'overdue' => 'Overdue' . (($overdueCount ?? 0) > 0 ? ' (' . $overdueCount . ')' : ''),
                ] as $tKey => $tLbl)
                    <a href="{{ route('operations.visitors', array_filter(['type' => $tKey, 'centre_id' => $centreId, 'q' => $search ?? null])) }}" aria-current="{{ $filterType === $tKey ? 'page' : 'false' }}"
                       class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-md transition {{ $filterType === $tKey ? ($tKey === 'overdue' ? 'bg-[#DC2626] text-white' : 'bg-[#0F172A] text-white') : ($tKey === 'overdue' && ($overdueCount ?? 0) > 0 ? 'text-[#DC2626] hover:bg-red-50' : 'text-slate-600 hover:text-slate-900') }}">
                        {{ $tLbl }}
                    </a>
                @endforeach
            </div>
        </div>

        <button type="button" onclick="openShmsDrawer('logVisitorPassDrawer')"
                class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
            + {{ __('shms.log_visitor_pass') }}
        </button>
    </div>

    {{-- Search --}}
    <form method="GET" action="{{ route('operations.visitors') }}" class="bg-white border border-slate-200 rounded-xl p-2.5 flex flex-wrap items-center gap-2 text-xs">
        <input type="hidden" name="type" value="{{ $filterType }}">
        <input type="hidden" name="centre_id" value="{{ $centreId }}">
        <label for="visitorSearch" class="sr-only">{{ __('shms.search_visitors') }}</label>
        <input id="visitorSearch" type="search" name="q" value="{{ $search ?? '' }}" placeholder="{{ __('shms.search_visitors') }}"
               class="flex-1 min-w-[220px] max-w-md rounded-lg border border-slate-300 bg-slate-50 focus:bg-white px-3 py-1.5 min-h-[36px] text-xs focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
        <button type="submit" class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">Search</button>
        @if(($search ?? '') !== '' || $filterType !== 'all')
            <a href="{{ route('operations.visitors', ['centre_id' => $centreId]) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50">Reset</a>
        @endif
    </form>

    {{-- Dense Visitors & Home Passes Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.nav_visitors') }}</caption>
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold sticky top-0 z-10">
                    <tr>
                        <th scope="col" class="px-4 py-2.5">{{ __('shms.resident') }}</th>
                        <th scope="col" class="px-3 py-2.5">{{ __('shms.type') }}</th>
                        <th scope="col" class="px-3 py-2.5">{{ __('shms.visitor_escort') }}</th>
                        <th scope="col" class="px-3 py-2.5">{{ __('shms.items_contraband') }}</th>
                        <th scope="col" class="px-3 py-2.5">{{ __('shms.time') }}</th>
                        <th scope="col" class="px-4 py-2.5 text-right">{{ __('shms.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="visitorTableBody">
                    @forelse($visits as $vp)
                        @php
                            $isOverdue = $vp->status === 'active' && $vp->entry_type === 'home_pass' && $vp->expected_return_at && $vp->expected_return_at->isPast();
                        @endphp
                        <tr class="hover:bg-slate-50/70 {{ $isOverdue ? 'bg-red-50/40' : '' }}"
                            data-visitor-search="{{ strtolower(($vp->client->displayName() ?? '') . ' ' . ($vp->visitor_or_escort_name ?? '') . ' ' . ($vp->phone ?? '') . ' ' . $vp->entry_type) }}">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('clients.show', $vp->client_id) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">
                                    {{ $vp->client->displayName() }}
                                </a>
                                <div class="font-mono text-[11px] text-slate-500">
                                    {{ $vp->centre?->code }}
                                    @if($vp->admission?->isInProbation())
                                        &bull; <span class="text-amber-700 font-semibold">{{ __('shms.probation') }} {{ $vp->admission->stayDayCount() }}/90d</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold uppercase {{ $vp->entry_type === 'home_pass' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $vp->entry_type === 'home_pass' ? __('shms.home_pass') : __('shms.visitor_type') }}
                                </span>
                                @if($vp->is_overnight)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">{{ __('shms.overnight') }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $vp->visitor_or_escort_name }} <span class="text-slate-500 font-normal">({{ $vp->relationship }})</span></div>
                                @if($vp->phone)<div class="font-mono text-[11px] text-slate-500">{{ $vp->phone }}</div>@endif
                            </td>
                            <td class="px-3 py-2.5">
                                <div>{{ $vp->items_brought ?: __('shms.none') }}</div>
                                @if($vp->contraband_cleared)
                                    <span class="inline-flex items-center gap-1 text-[10.5px] text-emerald-700 font-semibold">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        {{ __('shms.contraband_cleared') }}
                                    </span>
                                @endif
                                @if($vp->override_reason)
                                    <div class="text-[10.5px] text-amber-700 truncate max-w-[180px]">{{ __('shms.approval') }}: {{ $vp->override_reason }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 font-mono text-[11px] text-slate-500">
                                <div>{{ __('shms.in_time') }}: {{ $vp->started_at?->format('d M Y H:i') }}</div>
                                @if($vp->ended_at)
                                    <div class="text-emerald-700">{{ __('shms.out_time') }}: {{ $vp->ended_at->format('d M Y H:i') }}</div>
                                @elseif($vp->expected_return_at)
                                    <div class="{{ $isOverdue ? 'text-red-700 font-semibold' : 'text-amber-700' }}">{{ __('shms.due_time') }}: {{ $vp->expected_return_at->format('d M Y H:i') }}</div>
                                @endif
                                @if($isOverdue)
                                    <div class="text-red-700 font-bold text-[10.5px]">{{ __('shms.overdue') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                @if($vp->status === 'active')
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                        @if($isOverdue)
                                            <form method="POST" action="{{ route('operations.visitors.escalate', $vp) }}">
                                                @csrf
                                                <button type="submit" class="px-2 py-1.5 min-h-[32px] rounded-md bg-[#DC2626] hover:bg-red-700 text-white text-[11px] font-bold cursor-pointer">
                                                    Alert HQ
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button" onclick="shmsDirectPrintGatePass('{{ route('operations.visitors.print', $vp) }}', this)"
                                                class="px-2 py-1.5 min-h-[32px] rounded-md border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            {{ __('shms.print_pass') }}
                                        </button>
                                        <form method="POST" action="{{ route('operations.visitors.complete', $vp) }}"
                                              data-confirm="{{ __('shms.confirm_visitor_complete_message') }}"
                                              data-confirm-title="{{ $vp->entry_type === 'home_pass' ? __('shms.confirm_return_title') : __('shms.confirm_checkout_title') }}"
                                              data-confirm-label="{{ $vp->entry_type === 'home_pass' ? __('shms.mark_returned') : __('shms.check_out') }}"
                                              data-confirm-variant="primary">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 min-h-[32px] rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer">
                                                {{ $vp->entry_type === 'home_pass' ? __('shms.mark_returned') : __('shms.check_out') }}
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10.5px] font-semibold">{{ __('shms.closed') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                <p class="text-xs font-medium">{{ __('shms.no_visitors_yet') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($visits->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $visits->links() }}</div>
        @endif
        <p id="visitorSearchEmpty" class="hidden px-4 py-6 text-center text-xs text-slate-500">{{ __('shms.no_visitors_match') }}</p>
    </div>
</div>

{{-- Slide-Over Drawer: Log Visitor or Home Pass --}}
<div id="logVisitorPassDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="logVisitorPassDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('logVisitorPassDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="logVisitorPassDrawer-title" class="text-sm font-bold text-slate-900">+ {{ __('shms.log_visitor_pass') }}</h2>
            <button type="button" onclick="closeShmsDrawer('logVisitorPassDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.visitors.store') }}" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                @include('clients.partials.form-errors')
                <div>
                    <label for="visitorAdmFilter" class="block font-semibold text-slate-700 mb-1">{{ __('shms.resident') }} *</label>
                    <input id="visitorAdmFilter" type="search" placeholder="Type resident name or SH code..."
                           oninput="filterVisitorResidentSelect(this.value)"
                           class="w-full mb-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs focus:bg-white focus:border-[#0D9488] outline-none">
                    <select name="admission_id" id="visitorAdmSelect" onchange="checkProbationResident(this)" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] bg-white">
                        @foreach($admissions as $adm)
                            <option value="{{ $adm->id }}" data-probation="{{ $adm->isInProbation() ? '1' : '0' }}" data-day="{{ $adm->stayDayCount() }}">
                                {{ $adm->client->client_code }} — {{ $adm->client->displayName() }} ({{ $adm->isInProbation() ? __('shms.probation') . ' ' . $adm->stayDayCount() . '/90d' : __('shms.stay_day') . ' ' . $adm->stayDayCount() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="probationRuleNotice" class="hidden p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 space-y-1">
                    <div class="font-bold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        {{ __('shms.probation_rule_title') }}
                    </div>
                    <div class="text-[11px]">{{ __('shms.probation_rule_hint') }}</div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="visitorEntryType" class="block font-semibold text-slate-700 mb-1">{{ __('shms.entry_type') }} *</label>
                        <select id="visitorEntryType" name="entry_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white font-semibold">
                            <option value="visitor">{{ __('shms.visitor_onpremise') }}</option>
                            <option value="home_pass">{{ __('shms.offpremise_pass') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="visitorRelation" class="block font-semibold text-slate-700 mb-1">{{ __('shms.relationship') }} *</label>
                        <input id="visitorRelation" type="text" name="relationship" required placeholder="{{ __('shms.relationship_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="visitorName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.visitor_escort_name') }} *</label>
                        <input id="visitorName" type="text" name="visitor_or_escort_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                    </div>
                    <div>
                        <label for="visitorPhone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.mobile') }}</label>
                        <input id="visitorPhone" type="text" name="phone" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] font-mono">
                    </div>
                </div>

                <div>
                    <label for="visitorItems" class="block font-semibold text-slate-700 mb-1">{{ __('shms.items_brought_destination') }}</label>
                    <input id="visitorItems" type="text" name="items_brought" placeholder="{{ __('shms.items_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                </div>

                <div>
                    <label for="visitorExpected" class="block font-semibold text-slate-700 mb-1">{{ __('shms.expected_return') }}</label>
                    <input id="visitorExpected" type="datetime-local" name="expected_return_at" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] font-mono">
                </div>

                <div class="space-y-2 pt-1">
                    <label class="flex items-center gap-2 font-semibold text-emerald-800 cursor-pointer">
                        <input type="checkbox" name="contraband_cleared" value="1" checked class="rounded accent-emerald-600">
                        <span>{{ __('shms.contraband_cleared') }}</span>
                    </label>

                    <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_overnight" value="1" class="rounded accent-amber-600">
                        <span>{{ __('shms.overnight_pass') }}</span>
                    </label>

                    @if($canOverrideProbation)
                        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
                            <label class="flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                                <input type="checkbox" name="probation_override_approved" value="1" class="rounded accent-[#0D9488]">
                                <span>{{ __('shms.probation_approval') }}</span>
                            </label>
                            <label for="visitorOverrideReason" class="sr-only">{{ __('shms.override_reason') }}</label>
                            <input id="visitorOverrideReason" type="text" name="override_reason" placeholder="{{ __('shms.override_reason_placeholder') }}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                        </div>
                    @endif
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logVisitorPassDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save_entry') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Printable Visitor Pass Modal --}}
<div id="visitorPassPrintModal" data-shms-drawer class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="visitorPassModal-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('visitorPassPrintModal')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                <h2 id="visitorPassModal-title" class="text-sm font-bold text-slate-900">{{ __('shms.visitor_pass') }}</h2>
                <button type="button" onclick="closeShmsDrawer('visitorPassPrintModal')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <div id="visitorPassPrintBody" class="p-5 text-xs space-y-2">
                <div class="text-center border-b border-dashed border-slate-300 pb-2">
                    <div class="font-extrabold text-sm text-[#0B1F3A]">SHMS — {{ __('shms.visitor_pass') }}</div>
                    <div class="text-[10px] uppercase tracking-wide text-slate-500" id="vpCentre"></div>
                </div>
                <dl class="space-y-1.5">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('shms.resident') }}</dt><dd id="vpClient" class="font-bold text-right"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('shms.client_code') }}</dt><dd id="vpCode" class="font-mono text-right"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('shms.type') }}</dt><dd id="vpType" class="font-semibold text-right"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('shms.visitor_escort') }}</dt><dd id="vpVisitor" class="font-semibold text-right"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('shms.mobile') }}</dt><dd id="vpPhone" class="font-mono text-right"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('shms.in_time') }}</dt><dd id="vpStarted" class="font-mono text-right"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('shms.expected_return') }}</dt><dd id="vpExpected" class="font-mono text-right"></dd></div>
                </dl>
                <div class="pt-3 border-t border-dashed border-slate-300 grid grid-cols-2 gap-4 text-[10px] text-slate-500">
                    <div class="pt-6 border-t border-slate-300">{{ __('shms.guardian_signature') }}</div>
                    <div class="pt-6 border-t border-slate-300">{{ __('shms.reception_signature') }}</div>
                </div>
            </div>
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('visitorPassPrintModal')" class="px-3 py-2 min-h-[38px] rounded-lg border border-slate-300 text-xs font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="button" onclick="window.print()" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">{{ __('shms.print_pass') }}</button>
            </div>
        </div>
    </div>
</div>

@if($errors->any())
    <script>document.addEventListener('DOMContentLoaded', () => { if (typeof openShmsDrawer === 'function') openShmsDrawer('logVisitorPassDrawer'); });</script>
@endif
@endsection

@push('scripts')
<script>
function checkProbationResident(select) {
    const opt = select?.options[select.selectedIndex];
    const notice = document.getElementById('probationRuleNotice');
    if (notice && opt) {
        notice.classList.toggle('hidden', opt.dataset.probation !== '1');
    }
}

function filterVisitorResidentSelect(q) {
    const query = (q || '').trim().toLowerCase();
    const sel = document.getElementById('visitorAdmSelect');
    if (!sel) return;
    let firstVis = null;
    Array.from(sel.options).forEach(opt => {
        const ok = !query || opt.text.toLowerCase().includes(query);
        opt.hidden = !ok;
        if (ok && !firstVis) firstVis = opt;
    });
    if (firstVis && sel.selectedOptions[0]?.hidden) {
        sel.value = firstVis.value;
        checkProbationResident(sel);
    }
}

function shmsDirectPrintGatePass(url, btn) {
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Printing...';
    let frame = document.getElementById('shmsGatePassPrintFrame');
    if (frame) frame.remove();
    frame = document.createElement('iframe');
    frame.id = 'shmsGatePassPrintFrame';
    frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
    frame.onload = function () {
        setTimeout(() => {
            try { frame.contentWindow.focus(); frame.contentWindow.print(); }
            catch (e) { window.open(url, '_blank'); }
            finally { btn.disabled = false; btn.textContent = orig; }
        }, 250);
    };
    frame.src = url;
    document.body.appendChild(frame);
}

function printVisitorPass(btn) {
    let d = {};
    try { d = JSON.parse(btn.dataset.pass || '{}'); } catch (e) { d = {}; }
    document.getElementById('vpCentre').textContent = d.centre || '';
    document.getElementById('vpClient').textContent = d.client || '';
    document.getElementById('vpCode').textContent = d.code || '';
    document.getElementById('vpType').textContent = (d.type === 'home_pass' ? @json(__('shms.home_pass')) : @json(__('shms.visitor_type'))) + (d.overnight ? ' • ' + @json(__('shms.overnight')) : '');
    document.getElementById('vpVisitor').textContent = (d.visitor || '') + (d.relation ? ' (' + d.relation + ')' : '');
    document.getElementById('vpPhone').textContent = d.phone || '—';
    document.getElementById('vpStarted').textContent = d.started || '—';
    document.getElementById('vpExpected').textContent = d.expected || '—';
    openShmsDrawer('visitorPassPrintModal');
}

document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('visitorAdmSelect');
    if (sel) checkProbationResident(sel);

    const search = document.getElementById('visitorSearch');
    const tbody = document.getElementById('visitorTableBody');
    const empty = document.getElementById('visitorSearchEmpty');
    if (search && tbody) {
        search.addEventListener('input', () => {
            const q = search.value.trim().toLowerCase();
            let visible = 0;
            tbody.querySelectorAll('[data-visitor-search]').forEach(row => {
                const match = !q || (row.dataset.visitorSearch || '').includes(q);
                row.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            if (empty) empty.classList.toggle('hidden', visible > 0);
        });
    }
});
</script>
@endpush
