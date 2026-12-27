@extends('layouts.app')

@section('title', __('shms.nav_roll_call') . ' — SHMS')

@section('content')
@php
    $userRole = auth()->user()->roleEnum();
    $canOverride = auth()->user()->hasPermission('operations.override');
    $isLocked = (bool) $isTimeLocked;
    $ic = fn (string $path, string $extra = '') => '<svg class="w-3.5 h-3.5 mx-auto ' . $extra . '" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . $path . '"/></svg>';
    $statuses = [
        'present' => ['label' => __('shms.present'), 'icon' => $ic('M5 13l4 4L19 7', 'stroke-[2.4]'), 'tone' => 'emerald'],
        'sick' => ['label' => __('shms.sick'), 'icon' => $ic('M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'), 'tone' => 'amber'],
        'hospital' => ['label' => __('shms.hospital'), 'icon' => $ic('M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'), 'tone' => 'red'],
        'authorized_leave' => ['label' => __('shms.authorized_leave'), 'icon' => $ic('M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'), 'tone' => 'slate'],
        'absent_missing' => ['label' => __('shms.absent_missing'), 'icon' => $ic('M12 9v2m0 4h.01M5.071 18h13.858a2 2 0 001.732-3L13.732 4a2 2 0 00-3.464 0L3.34 15a2 2 0 001.732 3z'), 'tone' => 'rose'],
    ];
    $presentCount = $existingLogs->filter(fn ($l) => $l->status === 'present')->count();
    $totalCount = $admissions->count();
    $dateDisplay = \Carbon\Carbon::parse($rollDate)->format('d M Y');
    $centreName = $accessibleCentres->where('id', $centreId)->first()->name ?? (string) $centreId;
    $shiftLabel = __('shms.shift_' . $shift);
@endphp

<x-page-header
    title="{{ __('shms.nav_roll_call') }}"
    subtitle="{{ $dateDisplay }} &bull; {{ $shiftLabel }} &bull; {{ $centreName }}"
/>

<!-- Navigation: centre, date, shift -->
<form method="GET" action="{{ route('operations.roll-call') }}" class="bg-white border border-slate-200 rounded-xl p-2.5 shadow-xs mb-2 flex flex-wrap items-end gap-2 text-xs">
    <div>
        <label for="rcCentreFilter" class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.roll_call_centre') }}</label>
        <select id="rcCentreFilter" name="centre_id" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-semibold text-slate-700">
            @foreach($accessibleCentres as $c)
                <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="rcDateFilter" class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.roll_call_date') }}</label>
        <input id="rcDateFilter" type="date" name="roll_date" value="{{ $rollDate }}" lang="{{ app()->getLocale() }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-mono">
    </div>
    <div>
        <label for="rcShiftFilter" class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.roll_call_shift') }}</label>
        <select id="rcShiftFilter" name="shift" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] bg-white font-semibold text-slate-700">
            <option value="morning" @selected($shift === 'morning')>{{ __('shms.shift_morning') }}</option>
            <option value="evening" @selected($shift === 'evening')>{{ __('shms.shift_evening') }}</option>
        </select>
    </div>
    <button type="submit" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">{{ __('shms.roll_view') }}</button>
    <span id="rcOfflineBadge" class="hidden ml-auto px-2 py-1 rounded-lg bg-amber-100 border border-amber-200 text-amber-900 text-[11px] font-bold">{{ __('shms.roll_offline') }} &bull; {{ __('shms.roll_offline_draft_saved') }}</span>
</form>

<!-- Primary actions bar -->
<div class="flex flex-wrap items-center gap-2 mb-2 shrink-0">
    @if($isLocked && !$canOverride)
        <span class="px-2.5 py-1.5 rounded-md bg-slate-100 text-slate-400 text-[11px] font-semibold cursor-not-allowed inline-flex items-center gap-1.5" title="{{ __('shms.roll_call_locked') }}" aria-disabled="true">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> {{ __('shms.mark_all_present') }}
        </span>
    @else
        <button type="button" class="px-3 py-1.5 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 cursor-pointer inline-flex items-center gap-1.5 min-h-[36px]" id="markAllPresentBtn" onclick="openMarkAllPresentConfirm()">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg> {{ __('shms.mark_all_present') }}
        </button>
        <button type="submit" form="rollCallForm" class="px-3 py-1.5 min-h-[36px] rounded-md bg-[#0D9488] text-white text-xs font-semibold hover:bg-[#0F766E] shadow-sm cursor-pointer">
            {{ __('shms.save_roll_call') }}
        </button>
    @endif
</div>

@if($isLocked && $canOverride)
    <x-confirm-dialog id="rollCallLockDialog"
                     open="true"
                     title="{{ __('shms.roll_call_locked') }}"
                     message="{{ __('shms.roll_call_override_required') }}"
                     confirmLabel="{{ __('shms.confirm') }}"
                     cancelLabel="{{ __('shms.cancel') }}">
        <div class="mb-2">
            <label for="lockOverrideReason" class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('shms.override_reason') }}</label>
            <input type="text" id="lockOverrideReason" name="override_reason"
                   placeholder="{{ __('shms.override_reason') }}..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#0D9488] outline-none">
        </div>
        <p class="text-[11px] text-slate-500">{{ __('shms.roll_call_locked') }} — {{ __('shms.roll_call_override_required') }}</p>
    </x-confirm-dialog>
@endif

<!-- Draft restore banner -->
<div id="rcDraftBanner" class="hidden px-3 py-2 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs font-semibold mb-2 flex flex-wrap items-center justify-between gap-2" role="status">
    <span>{{ __('shms.roll_draft_restored') }}</span>
    <div class="flex items-center gap-2">
        <button type="button" onclick="rcRestoreDraft()" class="px-2.5 py-1 min-h-[30px] rounded-lg bg-amber-600 text-white font-bold cursor-pointer">{{ __('shms.roll_restore') }}</button>
        <button type="button" onclick="rcDiscardDraft()" class="px-2.5 py-1 min-h-[30px] rounded-lg border border-amber-300 bg-white font-bold cursor-pointer">{{ __('shms.roll_discard') }}</button>
    </div>
</div>

<!-- Toolbar: search + status filter -->
<div class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs mb-2">
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
        <div class="sm:col-span-5 relative">
            <label for="rcSearch" class="sr-only">{{ __('shms.search') }}</label>
            <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="search" id="rcSearch" name="q" placeholder="{{ __('shms.search') }}"
                   class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-200 bg-slate-50 text-[12px] focus:ring-2 focus:ring-[#0D9488] outline-none">
        </div>
        <div class="sm:col-span-5">
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.filter_status') }}</label>
            <div class="flex gap-1 overflow-x-auto pb-1">
                <button type="button" class="rc-filter-chip active whitespace-nowrap px-2.5 py-1 min-h-[32px] rounded-md bg-[#0D9488] text-white text-[11px] font-semibold cursor-pointer" data-filter="all">{{ __('shms.filter_all') }}</button>
                <button type="button" class="rc-filter-chip whitespace-nowrap px-2.5 py-1 min-h-[32px] rounded-md border border-amber-200 bg-amber-50 text-amber-900 text-[11px] font-semibold hover:bg-amber-100 cursor-pointer" data-filter="exceptions">Exceptions Only</button>
                @foreach($statuses as $val => $info)
                    <button type="button" class="rc-filter-chip whitespace-nowrap px-2.5 py-1 min-h-[32px] rounded-md border border-slate-200 bg-white text-slate-600 text-[11px] font-semibold hover:bg-slate-50 cursor-pointer" data-filter="{{ $val }}">
                        {{ $info['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
        <div class="sm:col-span-2 self-end sm:text-right">
            <span class="text-[11px] font-semibold text-slate-500">{{ $dateDisplay }}</span>
            <span class="block text-[11px] text-slate-400">{{ $shiftLabel }}</span>
        </div>
    </div>
</div>

@if($isLocked)
    <div class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold mb-2 flex items-center gap-2" role="status">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg> {{ __('shms.roll_call_locked') }}
        @if($canOverride)
            <span class="ml-auto text-[11px] text-amber-600 font-medium">{{ __('shms.roll_call_override_required') }}</span>
        @endif
    </div>
@endif

<form id="rollCallForm" method="POST" action="{{ route('operations.roll-call.store') }}" class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
    @csrf
    <input type="hidden" name="centre_id" value="{{ $centreId }}">
    <input type="hidden" name="roll_date" value="{{ $rollDate }}">
    <input type="hidden" name="shift" value="{{ $shift }}">

    <div class="overflow-x-auto relative">
        <table class="w-full min-w-[760px] text-[11px] text-left">
            <caption class="sr-only">{{ __('shms.nav_roll_call') }} — {{ $dateDisplay }}</caption>
            <thead class="sticky top-0 z-20 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th scope="col" class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.roll_resident') }}</th>
                    <th scope="col" class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider text-center">{{ __('shms.bed') }}</th>
                    <th scope="col" class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.status') }}</th>
                    <th scope="col" class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ __('shms.roll_note') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50/50">
                @forelse(($admissionsByRoom ?? collect(['All Residents' => $admissions])) as $roomGroupName => $roomAdmissions)
                    @php $roomKey = 'rm-' . md5((string) $roomGroupName); @endphp
                    <tr class="rc-room-header bg-slate-100/90 border-y border-slate-200" data-room-group="{{ $roomKey }}">
                        <td colspan="4" class="py-2 px-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0F172A] text-[11.5px] uppercase tracking-wide">
                                    {{ $roomGroupName }} <span class="font-mono text-[10.5px] text-slate-500 font-normal">({{ $roomAdmissions->count() }} residents)</span>
                                </span>
                                @if(!$isLocked || $canOverride)
                                    <button type="button" onclick="rcMarkRoomPresent('{{ $roomKey }}')" class="px-2.5 py-1 rounded-md border border-emerald-300 bg-white hover:bg-emerald-50 text-emerald-700 text-[10.5px] font-bold cursor-pointer">
                                        Room Present &#10003;
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @foreach($roomAdmissions as $adm)
                        @php
                            $existingLog = $existingLogs->get($adm->id);
                            $activePass = isset($activeHomePasses) ? $activeHomePasses->get($adm->id) : null;
                            $current = $existingLog?->status ?? ($activePass ? 'authorized_leave' : 'present');
                            $existingNote = $existingLog?->note ?? ($activePass ? ('On Home Pass — Due ' . ($activePass->expected_return_at?->format('d M H:i') ?? 'TBD')) : '');
                            $bedLabel = $adm->bed?->displayLabel() ?? '—';
                        @endphp
                        <tr class="rc-row group hover:bg-slate-50/50 border-b border-slate-50/50 transition-colors" data-room="{{ $roomKey }}" data-id="{{ $adm->id }}" data-name="{{ strtolower($adm->client->displayName().' '.$adm->client->client_code.' '.$bedLabel) }}">
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="font-bold text-slate-900">
                                    {{ $adm->client->displayName() }}
                                    @if($activePass)
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-700 text-[9.5px] font-bold">ON HOME PASS</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[10px] text-slate-400">{{ $adm->client->client_code }}</div>
                            </td>
                            <td class="py-3 px-3 font-mono text-[10px] text-slate-600 text-center whitespace-nowrap">
                                {{ $bedLabel }}
                            </td>
                            <td class="py-3 px-3">
                                <div class="rc-segmented inline-grid grid-cols-5 gap-0.5 w-full"
                                     @if($isLocked && !$canOverride) data-disabled="true" title="{{ __('shms.roll_call_locked') }}" @endif>
                                    @foreach($statuses as $val => $info)
                                        <button type="button"
                                                class="rc-status-btn px-2 py-1.5 min-h-[38px] rounded-md text-[10px] font-bold border transition disabled:opacity-50 disabled:cursor-not-allowed {{ $val === $current ? 'bg-[#0F172A] text-white border-[#0F172A]' : (match($info['tone']) {
                                                    'emerald' => 'text-emerald-700 border-emerald-200 hover:bg-emerald-50',
                                                    'amber' => 'text-amber-700 border-amber-200 hover:bg-amber-50',
                                                    'red' => 'text-rose-700 border-rose-200 hover:bg-rose-50',
                                                    'rose' => 'text-red-700 border-red-200 hover:bg-red-50',
                                                    default => 'text-slate-600 border-slate-200 hover:bg-slate-50',
                                                }) }} {{ ($val === 'absent_missing' && $current === 'absent_missing') ? 'bg-red-50 text-red-800 border-red-300' : '' }}"
                                                @if($isLocked && !$canOverride) disabled title="{{ __('shms.roll_call_locked') }}" @endif
                                                onclick="rcSelectStatus(this, '{{ $adm->id }}', '{{ $val }}')"
                                                aria-pressed="{{ $val === $current ? 'true' : 'false' }}"
                                                data-status="{{ $val }}">
                                            <span class="block">{!! $info['icon'] !!}</span>
                                            <span class="block text-[9px] leading-tight">{{ $info['label'] }}</span>
                                        </button>
                                    @endforeach
                                    <input type="hidden" name="statuses[{{ $adm->id }}]" value="{{ $current }}" class="rc-status-input">
                                </div>
                                <p class="mt-1 text-[10px] text-slate-400 font-mono rc-status-caption">{{ $statuses[$current]['label'] ?? __('shms.present') }}</p>
                            </td>
                            <td class="py-3 px-3">
                                <button type="button" class="rc-note-toggle inline-flex items-center justify-center w-8 h-8 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition shrink-0 cursor-pointer" aria-label="{{ __('shms.roll_note_add') }}" aria-expanded="false" onclick="rcToggleNote('{{ $adm->id }}')">
                                    <svg class="w-3.5 h-3.5 text-current" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg>
                                </button>
                                <div id="rc-note-{{ $adm->id }}" class="rc-note-field {{ $existingNote !== '' ? '' : 'hidden' }} mt-1.5">
                                    <label class="sr-only" for="rc-note-input-{{ $adm->id }}">{{ __('shms.roll_note') }} {{ $adm->client->displayName() }}</label>
                                    <input id="rc-note-input-{{ $adm->id }}" type="text" name="notes[{{ $adm->id }}]" value="{{ $existingNote }}"
                                           placeholder="{{ __('shms.roll_note_2') }}"
                                           class="w-full rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] focus:ring-2 focus:ring-[#0D9488] outline-none">
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="4" class="py-12 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Sticky save bar -->
    <div id="rcSaveBar" class="rc-save-bar sticky bottom-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 p-3 sm:p-4 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <span class="font-bold text-slate-900 text-sm">{{ __('shms.present_count') }}: </span>
            <span id="rcPresentCount" class="font-mono font-bold text-emerald-700 text-sm">{{ $presentCount }}</span>
            <span class="text-xs text-slate-500">/ {{ $totalCount }}</span>
            <span id="rcUnsaved" class="hidden px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold border border-amber-200">{{ __('shms.roll_unsaved_changes') }}</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($isLocked && $canOverride)
                <div class="relative min-w-[200px]">
                    <label for="saveOverrideReason" class="sr-only">{{ __('shms.override_reason') }}</label>
                    <input type="text" id="saveOverrideReason" name="override_reason"
                           placeholder="{{ __('shms.override_reason') }}..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[38px] text-[12px] focus:ring-2 focus:ring-[#0D9488] outline-none">
                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg></span>
                </div>
            @endif
            <button type="submit" form="rollCallForm" @disabled($isLocked && !$canOverride) class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] disabled:opacity-50 text-white text-xs font-bold cursor-pointer">
                {{ __('shms.save_roll_call') }}
            </button>
        </div>
    </div>
</form>

<x-toast id="rcToast" tone="success" title="{{ __('shms.roll_call_saved') }}" description="" duration="4000" />

<div id="rcUndoToast" class="fixed bottom-5 right-5 z-50 hidden bg-slate-900 text-white rounded-xl shadow-2xl px-4 py-3 text-xs flex items-center gap-3 no-print" role="status" aria-live="polite">
    <span id="rcUndoToastText">{{ __('shms.roll_mark_all_done') }}</span>
    <button type="button" onclick="rcUndoMarkAll()" class="px-2.5 py-1 min-h-[30px] rounded-lg bg-white text-slate-900 font-bold cursor-pointer">{{ __('shms.roll_undo_mark_all') }}</button>
    <button type="button" onclick="rcHideUndoToast()" class="w-7 h-7 rounded-md hover:bg-white/10 flex items-center justify-center cursor-pointer" aria-label="{{ __('shms.close') }}">&times;</button>
</div>

<x-confirm-dialog id="rcMarkAllConfirm"
                  title="{{ __('shms.mark_all_present') }}"
                  message="{{ __('shms.mark_all_present_confirm') }}"
                  confirmLabel="{{ __('shms.mark_all_present') }}"
                  cancelLabel="{{ __('shms.cancel') }}">
</x-confirm-dialog>

<script>
    const rcDraftKey = 'roll-call-draft-' + @json((string) $centreId) + '-' + @json($rollDate) + '-' + @json($shift);
    const rcDisabled = @json($isLocked && !$canOverride);
    let rcDraftPayload = null;
    let rcUndoSnapshot = null;

    function rcSetRowStatus(row, status) {
        if (!row) return;
        const group = row.querySelector('.rc-segmented');
        const input = row.querySelector('input.rc-status-input');
        if (!group || !input) return;
        input.value = status;
        group.querySelectorAll('.rc-status-btn').forEach(b => {
            const isActive = b.dataset.status === status;
            b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            if (isActive) {
                b.classList.remove(
                    'text-slate-600', 'border-slate-200', 'hover:bg-slate-50',
                    'text-emerald-700', 'border-emerald-200', 'hover:bg-emerald-50',
                    'text-amber-700', 'border-amber-200', 'hover:bg-amber-50',
                    'text-rose-700', 'border-rose-200', 'hover:bg-rose-50',
                    'text-red-700', 'border-red-200', 'hover:bg-red-50'
                );
                b.classList.add('bg-[#0F172A]', 'text-white', 'border-[#0F172A]');
            } else {
                b.classList.remove('bg-[#0F172A]', 'text-white', 'border-[#0F172A]');
                const tone = b.dataset.status;
                const toneClasses = {
                    present: ['text-emerald-700', 'border-emerald-200', 'hover:bg-emerald-50'],
                    sick: ['text-amber-700', 'border-amber-200', 'hover:bg-amber-50'],
                    hospital: ['text-rose-700', 'border-rose-200', 'hover:bg-rose-50'],
                    authorized_leave: ['text-slate-600', 'border-slate-200', 'hover:bg-slate-50'],
                    absent_missing: ['text-red-700', 'border-red-200', 'hover:bg-red-50']
                };
                (toneClasses[tone] || toneClasses.authorized_leave).forEach(c => b.classList.add(c));
            }
        });
        const caption = row.querySelector('.rc-status-caption');
        const activeBtn = group.querySelector('.rc-status-btn[data-status="' + status + '"]');
        if (caption && activeBtn) {
            caption.textContent = activeBtn.querySelector('span:last-child')?.textContent || '';
        }
    }

    function rcCollectDraft() {
        const statuses = {};
        const notes = {};
        document.querySelectorAll('.rc-row').forEach(row => {
            const id = row.dataset.id;
            const inp = row.querySelector('input.rc-status-input');
            const note = row.querySelector('input[name="notes[' + id + ']"]');
            if (id && inp) statuses[id] = inp.value;
            if (id && note && note.value.trim() !== '') notes[id] = note.value;
        });
        return { statuses: statuses, notes: notes, savedAt: Date.now() };
    }

    function rcPersistDraft() {
        if (rcDisabled) return;
        try {
            localStorage.setItem(rcDraftKey, JSON.stringify(rcCollectDraft()));
        } catch (err) { /* storage unavailable */ }
    }

    function rcLoadDraftOnBoot() {
        try {
            const raw = localStorage.getItem(rcDraftKey);
            if (!raw) return;
            const draft = JSON.parse(raw);
            if (!draft || !draft.statuses) return;
            let differs = false;
            Object.keys(draft.statuses).forEach(id => {
                const inp = document.querySelector('.rc-row[data-id="' + id + '"] input.rc-status-input');
                if (inp && inp.value !== draft.statuses[id]) differs = true;
                const row = document.querySelector('.rc-row[data-id="' + id + '"]');
                const note = row?.querySelector('input[name="notes[' + id + ']"]');
                if (note && (draft.notes?.[id] || '') !== note.value) differs = true;
            });
            if (differs) {
                rcDraftPayload = draft;
                document.getElementById('rcDraftBanner')?.classList.remove('hidden');
            } else {
                localStorage.removeItem(rcDraftKey);
            }
        } catch (err) { /* ignore malformed draft */ }
    }

    function rcRestoreDraft() {
        if (!rcDraftPayload) return;
        Object.keys(rcDraftPayload.statuses || {}).forEach(id => {
            const row = document.querySelector('.rc-row[data-id="' + id + '"]');
            if (row) rcSetRowStatus(row, rcDraftPayload.statuses[id]);
        });
        Object.keys(rcDraftPayload.notes || {}).forEach(id => {
            const row = document.querySelector('.rc-row[data-id="' + id + '"]');
            const note = row?.querySelector('input[name="notes[' + id + ']"]');
            if (note) {
                note.value = rcDraftPayload.notes[id];
                if (note.value.trim() !== '') {
                    row.querySelector('.rc-note-field')?.classList.remove('hidden');
                    row.querySelector('.rc-note-toggle')?.setAttribute('aria-expanded', 'true');
                }
            }
        });
        document.getElementById('rcDraftBanner')?.classList.add('hidden');
        markUnsaved();
        updatePresentCount();
    }

    function rcDiscardDraft() {
        rcDraftPayload = null;
        try { localStorage.removeItem(rcDraftKey); } catch (err) { /* ignore */ }
        document.getElementById('rcDraftBanner')?.classList.add('hidden');
    }

    function rcSelectStatus(btn, admissionId, status) {
        if (btn.closest('[data-disabled]')) return;
        const row = btn.closest('.rc-row');
        rcSetRowStatus(row, status);
        markUnsaved();
        updatePresentCount();
        rcPersistDraft();
    }

    function rcToggleNote(admissionId) {
        const field = document.getElementById('rc-note-' + admissionId);
        if (!field) return;
        const isHidden = field.classList.contains('hidden');
        document.querySelectorAll('.rc-note-field').forEach(f => f.classList.add('hidden'));
        if (isHidden) {
            field.classList.remove('hidden');
            field.querySelector('input')?.focus();
        }
        const row = field.closest('.rc-row');
        row?.querySelector('.rc-note-toggle')?.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        markUnsaved();
        rcPersistDraft();
    }

    function markUnsaved() {
        const el = document.getElementById('rcUnsaved');
        if (el) el.classList.remove('hidden');
    }

    function updatePresentCount() {
        let present = 0;
        document.querySelectorAll('.rc-status-input').forEach(inp => {
            if (inp.value === 'present') present++;
        });
        const el = document.getElementById('rcPresentCount');
        if (el) el.textContent = present;
    }

    function rcSyncRoomHeaders() {
        document.querySelectorAll('.rc-room-header').forEach(hdr => {
            const rk = hdr.dataset.roomGroup;
            const anyVisible = Array.from(document.querySelectorAll('.rc-row[data-room="' + rk + '"]')).some(r => !r.classList.contains('hidden'));
            hdr.classList.toggle('hidden', !anyVisible);
        });
    }

    function rcMarkRoomPresent(roomKey) {
        if (rcDisabled) return;
        document.querySelectorAll('.rc-row[data-room="' + roomKey + '"]').forEach(row => {
            rcSetRowStatus(row, 'present');
        });
        updatePresentCount();
        markUnsaved();
        rcPersistDraft();
    }

    // Search filter
    document.getElementById('rcSearch')?.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.rc-row').forEach(row => {
            row.classList.toggle('hidden', !!(q && !(row.dataset.name || '').includes(q)));
        });
        rcSyncRoomHeaders();
    });

    // Status filter chips
    document.querySelectorAll('.rc-filter-chip').forEach(chip => {
        chip.addEventListener('click', function () {
            document.querySelectorAll('.rc-filter-chip').forEach(c => {
                c.classList.remove('bg-[#0D9488]', 'text-white');
                c.classList.add('border-slate-200', 'bg-white', 'text-slate-600');
            });
            this.classList.remove('border-slate-200', 'bg-white', 'text-slate-600');
            this.classList.add('bg-[#0D9488]', 'text-white');
            const f = this.dataset.filter;
            document.querySelectorAll('.rc-row').forEach(row => {
                const inp = row.querySelector('input.rc-status-input');
                const hide = f === 'exceptions'
                    ? inp.value === 'present'
                    : (f !== 'all' && inp.value !== f);
                row.classList.toggle('hidden', hide);
            });
            rcSyncRoomHeaders();
        });
    });

    // Notes inputs persist to draft
    document.querySelectorAll('.rc-note-field input').forEach(inp => {
        inp.addEventListener('input', function () {
            markUnsaved();
            rcPersistDraft();
        });
    });

    function openMarkAllPresentConfirm() {
        openShmsConfirm('rcMarkAllConfirm');
    }

    function rcHideUndoToast() {
        document.getElementById('rcUndoToast')?.classList.add('hidden');
    }

    function rcUndoMarkAll() {
        if (rcUndoSnapshot) {
            Object.keys(rcUndoSnapshot).forEach(id => {
                const row = document.querySelector('.rc-row[data-id="' + id + '"]');
                if (row) rcSetRowStatus(row, rcUndoSnapshot[id]);
            });
        }
        rcUndoSnapshot = null;
        rcHideUndoToast();
        updatePresentCount();
        markUnsaved();
        rcPersistDraft();
    }

    document.getElementById('rcMarkAllConfirm')?.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-shms-action]');
        if (!btn) return;
        if (btn.dataset.shmsAction === 'confirm') {
            e.preventDefault();
            if (!rcDisabled) {
                rcUndoSnapshot = {};
                document.querySelectorAll('.rc-status-input').forEach(inp => {
                    const row = inp.closest('.rc-row');
                    rcUndoSnapshot[row.dataset.id] = inp.value;
                });
                document.querySelectorAll('.rc-row').forEach(row => rcSetRowStatus(row, 'present'));
                updatePresentCount();
                markUnsaved();
                rcPersistDraft();
                const toast = document.getElementById('rcUndoToast');
                if (toast) {
                    toast.classList.remove('hidden');
                    clearTimeout(window.rcUndoTimer);
                    window.rcUndoTimer = setTimeout(rcHideUndoToast, 6000);
                }
            }
        }
        closeShmsConfirm('rcMarkAllConfirm');
    });

    // Save: clear draft, show toast, hide unsaved badge
    document.getElementById('rollCallForm')?.addEventListener('submit', function () {
        try { localStorage.removeItem(rcDraftKey); } catch (err) { /* ignore */ }
        const toast = document.getElementById('rcToast');
        if (toast) {
            toast.classList.remove('hidden', 'opacity-0');
            setTimeout(() => toast.classList.add('hidden', 'opacity-0'), 4000);
        }
        const unsaved = document.getElementById('rcUnsaved');
        if (unsaved) unsaved.classList.add('hidden');
    });

    // Locked override: open dialog on submit if reason missing; confirm submits with reason
    @if($isLocked && $canOverride)
    document.getElementById('rollCallForm')?.addEventListener('submit', function (e) {
        const reason = document.getElementById('saveOverrideReason');
        if (reason && reason.value.trim() === '') {
            e.preventDefault();
            document.getElementById('rollCallLockDialog')?.classList.remove('hidden');
        }
    });
    document.getElementById('rollCallLockDialog')?.querySelector('[data-shms-action="confirm"]')?.addEventListener('click', function () {
        const reason = document.getElementById('lockOverrideReason');
        if (!reason || reason.value.trim() === '') { reason?.focus(); return; }
        document.getElementById('saveOverrideReason').value = reason.value.trim();
        closeShmsConfirm('rollCallLockDialog');
        document.getElementById('rollCallForm').submit();
    });
    @endif

    // Online/offline indicator
    const rcOfflineBadge = document.getElementById('rcOfflineBadge');
    function rcSyncOnline() {
        if (!rcOfflineBadge) return;
        rcOfflineBadge.classList.toggle('hidden', navigator.onLine);
    }
    window.addEventListener('online', rcSyncOnline);
    window.addEventListener('offline', rcSyncOnline);
    rcSyncOnline();

    rcLoadDraftOnBoot();
</script>
@endsection
