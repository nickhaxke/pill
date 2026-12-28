@extends('layouts.app')

@section('title', __('shms.nav_audit') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $hasFilters = !empty($q) || !empty($actionFilter) || !empty($centreFilter) || !empty($dateFrom) || !empty($dateTo);
@endphp
<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#0F172A]">{{ __('shms.nav_audit') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.audit_subtitle') }}</p>
        </div>
        <a href="{{ route('admin.audit.export', request()->only(['q', 'action', 'centre_id', 'date_from', 'date_to'])) }}"
           class="px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            {{ __('shms.export_csv') }}
        </a>
    </div>

    <form method="GET" action="{{ route('admin.audit') }}" class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-end gap-2 text-xs">
        <div class="flex-1 min-w-[180px]">
            <label for="auditQ" class="block font-semibold text-slate-500 mb-1">{{ app()->getLocale() === 'sw' ? 'Tafuta' : 'Search' }}</label>
            <input id="auditQ" type="search" name="q" value="{{ $q ?? '' }}" placeholder="{{ __('shms.search_audit_placeholder') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-1.5 min-h-[36px] bg-white">
        </div>
        <div>
            <label for="auditAction" class="block font-semibold text-slate-500 mb-1">{{ __('shms.stage') }}</label>
            <select id="auditAction" name="action" class="rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                <option value="">{{ __('shms.all_modules') }}</option>
                @foreach(($actionPrefixes ?? []) as $pref)
                    <option value="{{ $pref }}" @selected(($actionFilter ?? '') === $pref)>{{ strtoupper($pref) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="auditCentre" class="block font-semibold text-slate-500 mb-1">{{ __('shms.centre') }}</label>
            <select id="auditCentre" name="centre_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                <option value="">{{ __('shms.all_centres') }}</option>
                <option value="global" @selected(($centreFilter ?? '') === 'global')>{{ __('shms.audit_global_hq') }}</option>
                @foreach(($centres ?? []) as $c)
                    <option value="{{ $c->id }}" @selected((string) ($centreFilter ?? '') === (string) $c->id)>{{ $c->code }} — {{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="auditFrom" class="block font-semibold text-slate-500 mb-1">{{ __('shms.date_from') }}</label>
            <input id="auditFrom" type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white font-mono">
        </div>
        <div>
            <label for="auditTo" class="block font-semibold text-slate-500 mb-1">{{ __('shms.date_to') }}</label>
            <input id="auditTo" type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white font-mono">
        </div>
        <div>
            <label for="auditPerPage" class="block font-semibold text-slate-500 mb-1">{{ __('shms.page_size') }}</label>
            <select id="auditPerPage" name="per_page" class="rounded-lg border border-slate-300 px-2.5 py-1.5 min-h-[36px] bg-white">
                @foreach([30, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) ($perPage ?? 30) === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
        @if($hasFilters)
            <a href="{{ route('admin.audit') }}" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 text-slate-600 font-semibold hover:bg-slate-50">{{ __('shms.reset') }}</a>
        @endif
    </form>

    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.nav_audit') }}</caption>
                <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200 sticky top-0 z-10">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ __('shms.timestamp') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('shms.user_role') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('shms.centre') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('shms.actions') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('shms.reason_details') }}</th>
                        <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">{{ __('shms.view_changes') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $entry = [
                                'action' => $log->action,
                                'reason' => $log->reason,
                                'ip' => $log->ip_address,
                                'timestamp' => $log->created_at?->format('d M Y H:i:s'),
                                'user' => $log->user?->name ?? (__('shms.audit_system')),
                                'centre' => $log->centre?->code ?? 'GLOBAL',
                                'old' => $log->old_values ?: (object) [],
                                'new' => $log->new_values ?: (object) [],
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-3 font-mono text-slate-600 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#0F172A]">{{ $log->user?->name ?? (__('shms.audit_system_2')) }}</div>
                                <div class="font-mono text-[10px] text-slate-500">{{ $log->role_key }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono">{{ $log->centre?->code ?? 'GLOBAL' }}</td>
                            <td class="px-4 py-3 font-mono font-semibold text-[#0F766E]">{{ $log->action }}</td>
                            <td class="px-4 py-3 text-slate-600 max-w-md">
                                @if($log->reason)
                                    <div class="font-semibold text-amber-800">{{ __('shms.reason_details') }}: {{ $log->reason }}</div>
                                @endif
                                @if($log->new_values)
                                    <div class="font-mono text-[10.5px] text-slate-500 truncate max-w-[320px]">{{ json_encode($log->new_values) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($log->old_values || $log->new_values)
                                    <button type="button" data-audit-entry="{{ json_encode($entry) }}" onclick="openAuditDiff(this)"
                                            class="px-2.5 py-1 min-h-[32px] rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                        {{ __('shms.view_changes') }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-slate-500">
                                <p class="text-xs font-medium">{{ __('shms.no_audit_logs') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] text-slate-500">
                {{ __('shms.showing_range', ['from' => $logs->firstItem() ?? 0, 'to' => $logs->lastItem() ?? 0, 'total' => $logs->total()]) }}
            </span>
            {{ $logs->links() }}
        </div>
    </div>
</div>

{{-- Audit diff drawer --}}
<div id="auditDiffDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="auditDiffDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('auditDiffDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="auditDiffDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.audit_diff_title') }}</h2>
            <button type="button" onclick="closeShmsDrawer('auditDiffDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-2">
                <div><dt class="text-slate-500 font-semibold">{{ __('shms.timestamp') }}</dt><dd id="auditDiffTimestamp" class="font-mono text-slate-900"></dd></div>
                <div><dt class="text-slate-500 font-semibold">{{ __('shms.user_role') }}</dt><dd id="auditDiffUser" class="font-semibold text-slate-900"></dd></div>
                <div><dt class="text-slate-500 font-semibold">{{ __('shms.centre') }}</dt><dd id="auditDiffCentre" class="font-mono text-slate-900"></dd></div>
                <div><dt class="text-slate-500 font-semibold">{{ __('shms.actions') }}</dt><dd id="auditDiffAction" class="font-mono font-semibold text-[#0F766E]"></dd></div>
                <div class="col-span-2" id="auditDiffReasonWrap"><dt class="text-slate-500 font-semibold">{{ __('shms.reason_details') }}</dt><dd id="auditDiffReason" class="text-amber-800 font-semibold"></dd></div>
            </dl>
            <div id="auditDiffEmpty" class="hidden p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-600">{{ __('shms.no_changes_recorded') }}</div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <h3 class="font-bold text-slate-700 mb-1.5">{{ __('shms.old_values') }}</h3>
                    <div id="auditDiffOld" class="rounded-lg border border-slate-200 bg-slate-50 p-3 font-mono text-[11px] space-y-1"></div>
                </div>
                <div>
                    <h3 class="font-bold text-slate-700 mb-1.5">{{ __('shms.new_values') }}</h3>
                    <div id="auditDiffNew" class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-3 font-mono text-[11px] space-y-1"></div>
                </div>
            </div>
        </div>
        <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-white flex justify-end">
            <button type="button" onclick="closeShmsDrawer('auditDiffDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
        </div>
    </div>
</div>

<script>
function renderAuditValues(target, obj) {
    target.innerHTML = '';
    const entries = Object.entries(obj || {});
    if (!entries.length) {
        const span = document.createElement('span');
        span.className = 'text-slate-400';
        span.textContent = '—';
        target.appendChild(span);
        return;
    }
    entries.forEach(([key, value]) => {
        const row = document.createElement('div');
        row.className = 'break-words';
        const k = document.createElement('span');
        k.className = 'text-slate-500';
        k.textContent = key + ': ';
        const v = document.createElement('span');
        v.className = 'text-slate-900';
        v.textContent = (value === null || value === undefined) ? '—' : (typeof value === 'object' ? JSON.stringify(value) : String(value));
        row.appendChild(k);
        row.appendChild(v);
        target.appendChild(row);
    });
}

function openAuditDiff(btn) {
    let entry = {};
    try { entry = JSON.parse(btn.dataset.auditEntry || '{}'); } catch (e) { entry = {}; }
    document.getElementById('auditDiffTimestamp').textContent = entry.timestamp || '—';
    document.getElementById('auditDiffUser').textContent = entry.user || '—';
    document.getElementById('auditDiffCentre').textContent = entry.centre || '—';
    document.getElementById('auditDiffAction').textContent = entry.action || '—';
    const reason = document.getElementById('auditDiffReason');
    const reasonWrap = document.getElementById('auditDiffReasonWrap');
    if (entry.reason) {
        reason.textContent = entry.reason;
        reasonWrap.classList.remove('hidden');
    } else {
        reasonWrap.classList.add('hidden');
    }
    const oldEntries = Object.keys(entry.old || {});
    const newEntries = Object.keys(entry.new || {});
    document.getElementById('auditDiffEmpty').classList.toggle('hidden', oldEntries.length > 0 || newEntries.length > 0);
    renderAuditValues(document.getElementById('auditDiffOld'), entry.old);
    renderAuditValues(document.getElementById('auditDiffNew'), entry.new);
    openShmsDrawer('auditDiffDrawer');
}
</script>
@endsection
