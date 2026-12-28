@extends('layouts.app')

@section('title', __('shms.approvals_inbox_title') . ' — SHMS')

@section('content')
@php $userId = (int) auth()->id(); @endphp

<div class="max-w-6xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-extrabold text-[#0F172A]">{{ __('shms.approvals_inbox_title') }}</h1>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-600">SoD</span>
        </div>
    </div>

    {{-- 1A. Controlled Emergency Bypass Authorizations (Doctor Confirmed + admissions.approve) --}}
    @if($canApproveAdmissions && isset($pendingEmergencyBypasses) && $pendingEmergencyBypasses->isNotEmpty())
        <section class="bg-red-50/70 border border-red-300 rounded-2xl p-5 space-y-3 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-extrabold text-[#DC2626]">Controlled Emergency Bypass Authorizations ({{ $pendingEmergencyBypasses->count() }})</h2>
                <span class="text-[11px] font-semibold text-red-800">Doctor confirmed clinical urgency &middot; Cashier financial settlement remains required post-stabilization</span>
            </div>
            @foreach($pendingEmergencyBypasses as $emg)
                <div class="p-3.5 rounded-xl bg-white border border-red-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold">EMERGENCY</span>
                        <a href="{{ route('clients.show', $emg->client_id) }}" class="ml-1 font-mono font-bold text-[#0F172A] hover:text-[#0D9488] hover:underline">{{ $emg->intake_ref }}</a>
                        <strong class="ml-1">{{ $emg->client?->full_name }}</strong> ({{ $emg->centre?->code }})
                        <div class="text-[11px] text-slate-600 mt-0.5">
                            Doctor Confirmed: <strong>{{ $emg->emergencyDoctorConfirmer?->name ?? 'Doctor' }}</strong>
                            &middot; Cashier Status: <strong>{{ strtoupper(str_replace('_', ' ', (string) $emg->financial_clearance_status)) }}</strong>
                        </div>
                        @if($emg->emergency_notes)
                            <div class="text-[11px] text-red-700 mt-0.5">{{ $emg->emergency_notes }}</div>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('approvals.intakes.emergency-bypass', $emg) }}" class="flex flex-wrap items-center gap-1.5">
                        @csrf
                        <input type="text" name="emergency_bypass_reason" required placeholder="Mandatory bypass reason" class="rounded-lg border border-red-300 px-2.5 py-1.5 w-60">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white font-bold cursor-pointer">Authorize Emergency Bypass</button>
                    </form>
                </div>
            @endforeach
        </section>
    @endif

    {{-- 1B. Final Residential Admission Authorizations (Verified Authority Matrix: admissions.approve) --}}
    @if($canApproveAdmissions)
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 text-xs">
            <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.approvals_admissions') }} ({{ $pendingAdmissionDecisions->count() }})</h2>
            @forelse($pendingAdmissionDecisions as $ai)
                <div class="p-3.5 rounded-xl border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('clients.show', $ai->client_id) }}" class="font-mono font-bold text-[#0D9488] hover:underline">{{ $ai->intake_ref }}</a>
                        <strong class="ml-1">{{ $ai->client?->full_name }}</strong> ({{ $ai->centre?->code }})
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            Doctor Section R: <strong class="text-[#0D9488]">{{ strtoupper((string) $ai->doctor_clearance_status) }}</strong> ({{ $ai->doctorClearer?->name }})
                            &middot; Cashier: <strong class="{{ $ai->hasValidFinancialClearance() ? 'text-[#0D9488]' : 'text-[#D97706]' }}">{{ strtoupper(str_replace('_', ' ', (string) $ai->financial_clearance_status)) }}</strong>
                        </div>
                    </div>
                    @if((int) ($ai->recommended_by ?? 0) !== $userId)
                        <form method="POST" action="{{ route('reception.intakes.decision', $ai) }}" class="flex flex-wrap items-center gap-1.5">
                            @csrf
                            <select name="decision_status" class="rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                <option value="approved">{{ __('shms.rec_dec_approved') }}</option>
                                <option value="pending_assessment">{{ __('shms.rec_dec_pending_assess') }}</option>
                                <option value="pending_documentation">{{ __('shms.rec_dec_pending_docs') }}</option>
                                <option value="not_approved">{{ __('shms.rec_dec_not_approved') }}</option>
                            </select>
                            <input type="text" name="decision_reason" placeholder="Decision note / reason" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">{{ __('shms.submit') }}</button>
                        </form>
                    @else
                        <span class="text-[#D97706] font-semibold">SoD: Independent Approver Required</span>
                    @endif
                </div>
            @empty
                <p class="text-slate-400">{{ __('shms.dash_all_clear') }}</p>
            @endforelse
        </section>
    @endif

    {{-- 1C. Pending Kitchen & Expense Requisitions (finance.requisitions.approve) --}}
    @if(!empty($canApproveRequisitions))
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#0F172A]">Kitchen &amp; Expense Requisitions ({{ $pendingRequisitions->count() }})</h2>
                    <p class="text-[11px] text-slate-500">Confirming a <strong>Kitchen &amp; Food</strong> request automatically converts its items into Kitchen Store stock.</p>
                </div>
                <a href="{{ route('requisitions.index') }}" class="text-xs font-bold text-[#0D9488] hover:underline">Open Full Register &rarr;</a>
            </div>
            @forelse($pendingRequisitions as $pr)
                @php
                    $isKitchen = $pr->category === 'kitchen_food';
                    $needsDirector = (float) $pr->estimated_total > ($managerLimit ?? 300000) && !auth()->user()->hasPermission('settings.roles');
                    $isSelf = (int) $pr->requested_by === $userId && !auth()->user()->hasPermission('settings.roles');
                @endphp
                <div class="p-3.5 rounded-xl border {{ $isKitchen ? 'border-teal-200 bg-teal-50/20' : 'border-slate-200' }} flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono font-bold text-[#0F172A]">{{ $pr->req_no }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $isKitchen ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700' }}">{{ str_replace('_', ' ', $pr->category) }}</span>
                            <strong>{{ $pr->title }}</strong>
                            <span class="text-slate-500">({{ $pr->centre?->code }})</span>
                        </div>
                        <div class="text-[11px] text-slate-600">
                            Requested by <strong>{{ $pr->requester?->name }}</strong>
                            @if($pr->endorser)
                                &middot; Endorsed by <strong class="text-[#0D9488]">{{ $pr->endorser->name }}</strong>
                            @endif
                            &middot; Est: <strong class="font-mono text-[#0F172A]">{{ $currency }} {{ number_format((float) $pr->estimated_total, 0) }}</strong>
                        </div>
                        @if($pr->items->isNotEmpty())
                            <div class="flex flex-wrap gap-1 pt-0.5">
                                @foreach($pr->items as $li)
                                    <span class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-[10.5px] text-slate-700">{{ $li->item_name }} &times; {{ number_format((float) $li->quantity, 1) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="shrink-0">
                        @if($isSelf)
                            <span class="text-[#D97706] font-semibold">SoD: Independent Approver Required</span>
                        @elseif($needsDirector)
                            <span class="px-2.5 py-1 rounded bg-amber-50 border border-amber-200 text-amber-800 font-semibold">Requires Top Director (&gt; {{ number_format($managerLimit) }})</span>
                        @else
                            <form method="POST" action="{{ route('requisitions.decide', $pr) }}" class="flex flex-wrap items-center gap-1.5">
                                @csrf
                                <input type="hidden" name="approved_total" value="{{ (int) $pr->estimated_total }}">
                                <input type="hidden" name="channel" value="cash">
                                <button type="submit" name="decision" value="approve_disburse"
                                        class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                    {{ $isKitchen ? 'Confirm & Add to Store ✓' : 'Approve & Disburse' }}
                                </button>
                                <button type="submit" name="decision" value="reject"
                                        class="px-2.5 py-1.5 rounded-lg bg-[#DC2626] hover:bg-red-700 text-white font-bold cursor-pointer">
                                    Reject
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-slate-400">{{ __('shms.dash_all_clear') }}</p>
            @endforelse
        </section>
    @endif

    {{-- 2–5. Independent Financial Approvals (finance.approve + Strict Separation of Duties) --}}
    @if($canApproveFinance)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
            {{-- Financial Adjustments / Discounts / Waivers --}}
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 lg:col-span-2">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.dash_att_bill_adj') }} ({{ $pendingAdjustments->count() }})</h2>
                @forelse($pendingAdjustments as $adj)
                    <div class="p-3 rounded-xl border border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <strong class="font-mono text-[#0F172A]">{{ $adj->invoice?->invoice_no }}</strong>
                            <span class="ml-1 font-semibold">{{ $adj->client?->full_name }}</span>
                            <span class="ml-2 px-2 py-0.5 rounded bg-amber-50 text-[#D97706] font-semibold">{{ strtoupper((string) $adj->adjustment_type) }}: {{ $currency }} {{ number_format((float) $adj->amount, 2) }}</span>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $adj->reason }} &middot; Requested by: {{ $adj->requester?->name }}</div>
                        </div>
                        @if((int) $adj->requested_by !== $userId)
                            <form method="POST" action="{{ route('billing.adjustments.decide', $adj) }}" class="flex gap-1.5">
                                @csrf
                                <button type="submit" name="decision" value="approved" class="px-3 py-1 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.approve') }}</button>
                                <button type="submit" name="decision" value="rejected" class="px-3 py-1 rounded-lg bg-[#DC2626] text-white font-bold cursor-pointer">{{ __('shms.reject') }}</button>
                            </form>
                        @else
                            <span class="text-[#D97706] font-semibold">SoD: Cannot self-approve</span>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400">{{ __('shms.dash_all_clear') }}</p>
                @endforelse
            </section>

            {{-- Refunds --}}
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.cash_refunds') }} ({{ $pendingRefunds->count() }})</h2>
                @forelse($pendingRefunds as $rf)
                    <div class="p-3 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <strong>{{ $rf->refund_ref }} — {{ $rf->client?->full_name }}</strong>
                            <span class="font-mono font-bold">{{ $currency }} {{ number_format((float) $rf->amount, 2) }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500">{{ $rf->reason }} (By {{ $rf->requester?->name }})</div>
                        @if((int) $rf->requested_by !== $userId)
                            <form method="POST" action="{{ route('cashier.refunds.decide', $rf) }}" class="flex gap-1.5">
                                @csrf
                                <input type="text" name="decision_reason" required placeholder="Decision reason" class="flex-1 rounded border border-slate-300 px-2 py-1">
                                <button type="submit" name="decision" value="approve" class="px-2.5 py-1 rounded bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.approve') }}</button>
                                <button type="submit" name="decision" value="reject" class="px-2.5 py-1 rounded bg-[#DC2626] text-white font-bold cursor-pointer">{{ __('shms.reject') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400">{{ __('shms.dash_all_clear') }}</p>
                @endforelse
            </section>

            {{-- Caution Deposits --}}
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.cash_deposits') }} ({{ $pendingDeposits->count() }})</h2>
                @forelse($pendingDeposits as $dep)
                    <div class="p-3 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between">
                            <strong>{{ $dep->deposit_ref }} ({{ strtoupper(str_replace('_', ' ', $dep->status)) }})</strong>
                            <span class="font-mono font-bold">{{ $currency }} {{ number_format((float) $dep->requested_action_amount, 2) }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500">{{ $dep->action_reason }} (By {{ $dep->requester?->name }})</div>
                        @if((int) $dep->action_requested_by !== $userId)
                            <form method="POST" action="{{ route('cashier.deposits.decide', $dep) }}" class="flex gap-1.5">
                                @csrf
                                <input type="text" name="decision_reason" required placeholder="Decision reason" class="flex-1 rounded border border-slate-300 px-2 py-1">
                                <button type="submit" name="decision" value="approve" class="px-2.5 py-1 rounded bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.approve') }}</button>
                                <button type="submit" name="decision" value="reject" class="px-2.5 py-1 rounded bg-[#DC2626] text-white font-bold cursor-pointer">{{ __('shms.reject') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400">{{ __('shms.dash_all_clear') }}</p>
                @endforelse
            </section>

            {{-- Cashier Shift Verifications --}}
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 lg:col-span-2">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.approvals_shifts') }} ({{ $pendingShifts->count() }})</h2>
                @forelse($pendingShifts as $sh)
                    <div class="p-3 rounded-xl border border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('cashier.shifts.show', $sh) }}" class="font-mono font-bold text-[#0D9488] hover:underline">{{ $sh->shift_no }}</a>
                            <span class="ml-1">{{ $sh->cashier?->name }} ({{ $sh->centre?->code ?? 'ALL' }})</span>
                            <span class="ml-2 font-mono">Variance: {{ $currency }} {{ number_format((float) $sh->variance_amount, 2) }}</span>
                        </div>
                        @if((int) $sh->cashier_user_id !== $userId)
                            <form method="POST" action="{{ route('cashier.shifts.verify', $sh) }}" class="flex gap-1.5">
                                @csrf
                                <input type="text" name="reason" placeholder="Note" class="rounded border border-slate-300 px-2 py-1">
                                <button type="submit" name="decision" value="verify" class="px-2.5 py-1 rounded bg-[#0D9488] text-white font-bold cursor-pointer">{{ __('shms.cash_verify_approve') }}</button>
                                <button type="submit" name="decision" value="reject" class="px-2.5 py-1 rounded bg-[#DC2626] text-white font-bold cursor-pointer">{{ __('shms.cash_reject_return') }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400">{{ __('shms.dash_all_clear') }}</p>
                @endforelse
            </section>
        </div>
    @endif
</div>
@endsection
