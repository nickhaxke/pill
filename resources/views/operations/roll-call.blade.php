@extends('layouts.app')

@section('title', __('shms.nav_roll_call') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $userRole = auth()->user()->roleEnum();
    $canOverride = $userRole->canOverrideDailyLock();
    $isLocked = (bool) $isTimeLocked;
    $statuses = [
        'present' => ['label' => __('shms.present'), 'icon' => '&#10003;', 'tone' => 'emerald'],
        'sick' => ['label' => __('shms.sick'), 'icon' => '&#128308;', 'tone' => 'amber'],
        'hospital' => ['label' => __('shms.hospital'), 'icon' => 'H', 'tone' => 'red'],
        'authorized_leave' => ['label' => __('shms.authorized_leave'), 'icon' => '&#128722;', 'tone' => 'slate'],
        'absent_missing' => ['label' => __('shms.absent_missing'), 'icon' => '&#9888;', 'tone' => 'rose'],
    ];
    $presentCount = $existingLogs->filter(fn ($l) => $l->status === 'present')->count();
    $totalCount = $admissions->count();
    $dateDisplay = \Carbon\Carbon::parse($rollDate)->format('d M Y');
    $centreName = $accessibleCentres->where('id', $centreId)->first()->name ?? (string) $centreId;
@endphp

<x-page-header
    title="{{ __('shms.nav_roll_call') }}"
    subtitle="{{ $dateDisplay }} &bull; {{ ucfirst($shift) }} &bull; {{ $centreName }}"
/>

<!-- Primary actions bar -->
<div class="flex items-center gap-2 mb-2 shrink-0">
    @if($isLocked && !$canOverride)
        <span class="px-2.5 py-1.5 rounded-md bg-slate-100 text-slate-400 text-[11px] font-semibold cursor-not-allowed" title="{{ __('shms.roll_call_locked') }}">
            &#10003; {{ __('shms.mark_all_present') }}
        </span>
    @else
        <button type="button" class="px-3 py-1.5 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 cursor-pointer" id="markAllPresentBtn" onclick="openMarkAllPresentConfirm()">
            &#10003; {{ __('shms.mark_all_present') }}
        </button>
        <button type="submit" form="rollCallForm" class="px-3 py-1.5 rounded-md bg-[#0D9488] text-white text-xs font-semibold hover:bg-[#0F766E] shadow-sm">
            {{ __('shms.save_roll_call') }}
        </button>
    @endif>
</div>

@if($isLocked && $canOverride)
    <x-confirm-dialog id="rollCallLockDialog"
                     open="true"
                     title="{{ __('shms.roll_call_locked') }}"
                     message="{{ __('shms.roll_call_override_required') }}"
                     confirmLabel="{{ __('shms.confirm') }}"
                     cancelLabel="{{ __('shms.cancel') }}">
        <div class="mb-2">
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">{{ __('shms.override_reason') }}</label>
            <input type="text" id="lockOverrideReason" name="override_reason"
                   placeholder="{{ __('shms.override_reason') }}..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:ring-2 focus:ring-[#0D9488] outline-none">
        </div>
        <p class="text-[11px] text-slate-500">{{ __('shms.roll_call_locked') }} — {{ __('shms.override_reason') }}.</p>
    </x-confirm-dialog>
@endif

<!-- Toolbar: search + status filter -->
<div class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs mb-2">
    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
        <div class="sm:col-span-5 relative">
            <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-3.5 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-4a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="search" id="rcSearch" name="q" placeholder="{{ __('shms.search') }}"
                   class="w-full pl-9 pr-4 py-2 rounded-lg border border-slate-200 bg-slate-50 text-[12px] focus:ring-2 focus:ring-[#0D9488] outline-none">
        </div>
        <div class="sm:col-span-5">
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('shms.filter_status') }}</label>
            <div class="flex gap-1 overflow-x-auto pb-1">
                <button type="button" class="rc-filter-chip active whitespace-nowrap px-2.5 py-1 rounded-md bg-[#0D9488] text-white text-[11px] font-semibold" data-filter="all">{{ __('shms.filter_all') }}</button>
                @foreach($statuses as $val => $info)
                    <button type="button" class="rc-filter-chip whitespace-nowrap px-2.5 py-1 rounded-md border border-slate-200 bg-white text-slate-600 text-[11px] font-semibold hover:bg-slate-50" data-filter="{{ $val }}">
                        {{ $info['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
        <div class="sm:col-span-2 self-end sm:text-right">
            <span class="text-[11px] font-semibold text-slate-500">{{ ucfirst($shift) }}</span>
        </div>
    </div>
</div>

@if($isLocked)
    <div class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold mb-2 flex items-center gap-2">
        &#128274; {{ __('shms.roll_call_locked') }}
        @if($canOverride)
            <span class="ml-auto text-[11px] text-amber-600 font-medium">{{ __('shms.roll_call_override_required') }}</span>
        @endif>
    </div>
@endif

<form id="rollCallForm" method="POST" action="{{ route('operations.roll-call.store') }}" class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
    @csrf
    <input type="hidden" name="centre_id" value="{{ $centreId }}">
    <input type="hidden" name="roll_date" value="{{ $rollDate }}">
    <input type="hidden" name="shift" value="{{ $shift }}">

    <div class="overflow-x-auto relative">
        <table class="w-full text-[11px] text-left">
            <thead class="sticky top-0 z-20 bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ $sw ? 'Mteja' : 'Resident' }}</th>
                    <th class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider text-center">{{ $sw ? 'Kitanda' : 'Bed' }}</th>
                    <th class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ $sw ? 'Hali' : 'Status' }}</th>
                    <th class="py-3 px-3 font-semibold text-slate-500 uppercase tracking-wider">{{ $sw ? 'Maelezo' : 'Note' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50/50">
                @forelse($admissions as $adm)
                    @php
                        $existingLog = $existingLogs->get($adm->id);
                        $current = $existingLog?->status ?? 'present';
                        $existingNote = $existingLog?->note ?? '';
                    @endphp
                    <tr class="rc-row group hover:bg-slate-50/50 border-b border-slate-50/50 transition-colors" data-id="{{ $adm->id }}" data-name="{{ strtolower($adm->client->displayName().' '.$adm->client->client_code) }}">
                        <td class="py-3 px-3 whitespace-nowrap">
                            <div class="font-bold text-slate-900">{{ $adm->client->displayName() }}</div>
                            <div class="font-mono text-[10px] text-slate-400">{{ $adm->client->client_code }}</div>
                        </td>
                        <td class="py-3 px-3 font-mono text-[10px] text-slate-600 text-center whitespace-nowrap">
                            {{ $adm->bed?->displayLabel() ?? '—' }}
                        </td>
                        <td class="py-3 px-3">
                            <div class="rc-segmented inline-grid grid-cols-5 gap-0.5 w-full"
                                 @if($isLocked && !$canOverride) data-disabled="true" title="{{ __('shms.roll_call_locked') }}" @endif>
                                @foreach($statuses as $val => $info)
                                    <button type="button"
                                            class="rc-status-btn px-2 py-1.5 rounded-md text-[10px] font-bold border transition {{ $val === $current ? 'bg-[#0F172A] text-white border-[#0F172A]' : (match($info['tone']) {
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
                                        <span class="block text-[10px]">{{ $info['icon'] }}</span>
                                        <span class="block text-[9px] leading-tight">{{ $info['label'] }}</span>
                                    </button>
                                    <input type="hidden" name="statuses[{{ $adm->id }}]" value="{{ $current }}" class="rc-status-input">
                                @endforeach
                            </div>
                            <p class="mt-1 text-[10px] text-slate-400 font-mono">{{ ucfirst($statuses[$current]['label'] ?? 'Present') }}</p>
                        </td>
                        <td class="py-3 px-3">
                            <button type="button" class="rc-note-toggle inline-flex items-center justify-center w-6 h-6 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition shrink-0" aria-label="Note" onclick="rcToggleNote('{{ $adm->id }}')">
                                <svg class="w-3 h-3 text-current" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg>
                            </button>
                            <div id="rc-note-{{ $adm->id }}" class="rc-note-field hidden mt-1.5">
                                <input type="text" name="notes[{{ $adm->id }}]" value="{{ $existingNote }}"
                                       placeholder="{{ $sw ? 'Maelezo...' : 'Note...' }}"
                                       class="w-full rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] focus:ring-2 focus:ring-[#0D9488] outline-none">
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-12 px-3 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Sticky save bar -->
    <div id="rcSaveBar" class="rc-save-bar sticky bottom-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 p-3 sm:p-4 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="font-bold text-slate-900 text-sm">{{ __('shms.present_count') }}: </span>
            <span id="rcPresentCount" class="font-mono font-bold text-emerald-700 text-sm">{{ $presentCount }}</span>
            <span class="text-xs text-slate-500">/ {{ $totalCount }}</span>
            <span id="rcUnsaved" class="hidden px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold border border-amber-200">{{ __('shms.roll_call_undo') }}</span>
        </div>

        <div class="flex items-center gap-2">
            @if($isLocked && $canOverride)
                <div class="relative min-w-[200px]">
                    <input type="text" id="saveOverrideReason" name="override_reason"
                           placeholder="{{ __('shms.override_reason') }}..."
                           class="rounded-lg border border-slate-300 px-3 py-2 text-[12px] focus:ring-2 focus:ring-[#0D9488] outline-none">
                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-400">&#128273;</span>
                </div>
            @endif
            <x-button :disabled="$isLocked && !$canOverride" variant="primary" size="sm" form="rollCallForm">
                {{ __('shms.save_roll_call') }}
            </x-button>
        </div>
    </div>
</form>

<x-toast id="rcToast" tone="success" title="{{ __('shms.roll_call_saved') }}" description="" duration="4000" />
<x-toast id="rcUndoToast" tone="warning" title="{{ __('shms.roll_call_undo') }}" description="" duration="5000" />

<x-confirm-dialog id="rcMarkAllConfirm"
                  title="{{ __('shms.mark_all_present') }}"
                  message="{{ __('shms.mark_all_present_confirm') }}"
                  confirmLabel="{{ __('shms.mark_all_present') }}"
                  cancelLabel="{{ __('shms.cancel') }}">
</x-confirm-dialog>

<script>
    function rcSelectStatus(btn, admissionId, status) {
        if (btn.closest('[data-disabled]')) return;
        const group = btn.closest('.rc-segmented');
        group.querySelectorAll('.rc-status-btn').forEach(b => {
            b.setAttribute('aria-pressed', 'false');
            b.classList.remove('bg-[#0F172A]', 'text-white', 'border-[#0F172A]');
            b.classList.add('text-slate-600', 'border-slate-200', 'hover:bg-slate-50');
        });
        btn.setAttribute('aria-pressed', 'true');
        btn.classList.remove('text-slate-600', 'border-slate-200', 'hover:bg-slate-50');
        btn.classList.add('bg-[#0F172A]', 'text-white', 'border-[#0F172A]');
        group.querySelector('input.rc-status-input[name="statuses[' + admissionId + ']"]').value = status;
        markUnsaved();
        updatePresentCount();
    }

    function rcToggleNote(admissionId) {
        const field = document.getElementById('rc-note-' + admissionId);
        if (!field) return;
        const isHidden = field.classList.contains('hidden');
        document.querySelectorAll('.rc-note-field').forEach(f => f.classList.add('hidden'));
        if (isHidden) field.classList.remove('hidden');
        markUnsaved();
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

    // Search filter
    document.getElementById('rcSearch')?.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.rc-row').forEach(row => {
            row.classList.toggle('hidden', !!(q && !(row.dataset.name || '').includes(q)));
        });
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
                row.classList.toggle('hidden', f !== 'all' && inp.value !== f);
            });
        });
    });

    // Mark all present confirm
    function openMarkAllPresentConfirm() {
        document.getElementById('rcMarkAllConfirm')?.classList.remove('hidden');
    }
    document.getElementById('rcMarkAllConfirm')?.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-shms-action]');
        if (!btn) return;
        if (btn.dataset.shmsAction === 'confirm') {
            e.preventDefault();
            document.querySelectorAll('.rc-status-btn').forEach(b => {
                if (b.closest('[data-disabled]')) return;
                const row = b.closest('.rc-row');
                rcSelectStatus(b, row.dataset.id, 'present');
            });
            markUnsaved();
        }
        closeShmsConfirm('rcMarkAllConfirm');
    });

    // Save: success toast
    document.getElementById('rollCallForm')?.addEventListener('submit', function () {
        const toast = document.getElementById('rcToast');
        if (toast) toast.classList.remove('hidden');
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
        document.getElementById('rollCallForm').submit();
    });
    @endif
</script>
@endsection
