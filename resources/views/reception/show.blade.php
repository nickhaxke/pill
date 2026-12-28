@extends('layouts.app')

@section('title', $intake->intake_ref . ' — ' . __('shms.rec_page_title'))

@section('content')
@php
    $user = auth()->user();
    $canUploadDoc = $intake->isEditableByReception()
        ? $user->hasAnyPermission(['reception.manage', 'admissions.manage'])
        : ($user->hasPermission('admissions.manage') && !in_array($intake->intake_stage, ['admitted', 'not_approved', 'withdrawn'], true));
    $canWithdraw = !in_array($intake->intake_stage, ['admitted', 'not_approved', 'withdrawn', 'external_medical_referral'], true)
        && ($user->hasAnyPermission(['admissions.manage', 'admissions.approve']) || ($user->hasPermission('reception.manage') && $intake->isEditableByReception()));
    $canSeeFinanceDetail = $user->hasAnyPermission(['finance.billing', 'finance.approve']);

    $auditLabels = [
        'intake.created' => __('shms.audit_intake_created'),
        'intake.draft_saved' => __('shms.audit_intake_draft_saved'),
        'intake.handed_over' => __('shms.audit_intake_handed_over'),
        'intake.emergency_alert' => __('shms.audit_intake_emergency_alert'),
        'intake.emergency_bypass_authorized' => __('shms.audit_intake_emergency_bypass'),
        'intake.clinical_assessed' => __('shms.audit_intake_clinical_assessed'),
        'intake.doctor_cleared' => __('shms.audit_intake_doctor_cleared'),
        'intake.recommended' => __('shms.audit_intake_recommended'),
        'intake.decision_recorded' => __('shms.audit_intake_decision_recorded'),
        'intake.financial_status_changed' => __('shms.audit_intake_finance_changed'),
        'intake.financial_exception_approved' => __('shms.audit_intake_finance_exception'),
        'intake.document_uploaded' => __('shms.audit_intake_doc_uploaded'),
        'intake.withdrawn' => __('shms.audit_intake_withdrawn'),
    ];
@endphp

<div class="max-w-5xl mx-auto space-y-5">
    {{-- Header --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reception.index') }}" class="text-xs font-semibold text-[#0D9488] hover:underline">&larr; {{ __('shms.rec_tab_workspace') }}</a>
                <span class="text-slate-300">/</span>
                <span class="font-mono text-sm font-extrabold text-[#0F172A]">{{ $intake->intake_ref }}</span>
                @if($intake->emergency_flag)
                    <span class="px-2 py-0.5 rounded-full bg-[#DC2626] text-white text-[10.5px] font-bold">EMERGENCY ALERT</span>
                @endif
            </div>
            <h1 class="mt-1 text-xl font-extrabold text-[#0F172A]">{{ $intake->client?->displayName() }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $intake->centre?->name }} &middot; {{ __('shms.rec_col_arrival') }}: {{ $intake->arrival_at?->format('d M Y H:i') }}
                &middot; {{ __('shms.rec_col_next_dept') }}: <strong class="text-[#0F172A]">{{ $intake->nextResponsibleDepartment() }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-[#0F172A] font-bold">{{ $intake->stageLabel() }}</span>
            @if($intake->client_id && $user->hasPermission('clients.view'))
                <a href="{{ route('clients.show', $intake->client_id) }}"
                   class="px-3.5 py-1.5 rounded-xl border border-slate-300 text-[#0F172A] hover:bg-slate-50 font-bold">
                    {{ __('shms.client_file') }} &rarr;
                </a>
            @endif
            @if($intake->isEditableByReception() && $user->hasPermission('reception.manage'))
                <a href="{{ route('reception.index', ['tab' => 'arrival', 'intake_id' => $intake->id]) }}"
                   class="px-3.5 py-1.5 rounded-xl bg-[#0D9488] text-white font-bold">
                    {{ __('shms.rec_resume_draft') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Clean 5-Stage Connected Workflow Progress (Strictly Non-Clinical, Zero Financial Figures) --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] uppercase font-semibold text-slate-400">1. {{ __('shms.rec_page_title') }}</div>
            <div class="mt-1 font-bold {{ $intake->handed_over_at ? 'text-[#0D9488]' : 'text-[#D97706]' }}">
                {{ $intake->handed_over_at ? __('shms.completed') : __('shms.intake_stage_draft') }}
            </div>
            <div class="text-[11px] text-slate-500 truncate">{{ $intake->creator?->name ?? 'Reception' }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] uppercase font-semibold text-slate-400">2. {{ __('shms.rec_stage_doctor_gate') }}</div>
            <div class="mt-1 font-bold {{ $intake->hasValidDoctorClearance() ? 'text-[#0D9488]' : 'text-[#D97706]' }}">
                {{ $intake->hasValidDoctorClearance() ? __('shms.cleared') : __('shms.pending') }}
            </div>
            <div class="text-[11px] text-slate-500 truncate">{{ $intake->hasValidDoctorClearance() ? __('shms.completed') : 'Clinical Team' }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] uppercase font-semibold text-slate-400">3. {{ __('shms.rec_stage_finance') }}</div>
            <div class="mt-1 font-bold {{ $intake->hasValidFinancialClearance() ? 'text-[#0D9488]' : ($intake->hasValidEmergencyBypass() ? 'text-[#DC2626]' : 'text-[#D97706]') }}">
                @if($canSeeFinanceDetail)
                    {{ ucfirst(str_replace('_', ' ', (string) $intake->financial_clearance_status)) }}
                @else
                    {{ $intake->hasValidFinancialClearance() ? __('shms.cleared') : ($intake->hasValidEmergencyBypass() ? 'Emergency Bypass' : __('shms.pending')) }}
                @endif
            </div>
            <div class="text-[11px] text-slate-500 truncate">Cashier</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] uppercase font-semibold text-slate-400">4. {{ __('shms.rec_stage_gm_decision') }}</div>
            <div class="mt-1 font-bold {{ $intake->hasValidAdmissionApproval() ? 'text-[#0D9488]' : 'text-[#D97706]' }}">
                {{ $intake->hasValidAdmissionApproval() ? __('shms.approved') : __('shms.pending') }}
            </div>
            <div class="text-[11px] text-slate-500 truncate">{{ $intake->decider?->name ?? 'Authorized Approver' }}</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[10.5px] uppercase font-semibold text-slate-400">5. {{ __('shms.nav_admissions') }}</div>
            <div class="mt-1 font-bold {{ $intake->admission_id ? 'text-[#0D9488]' : 'text-slate-600' }}">
                {{ $intake->admission_id ? __('shms.intake_stage_admitted') : __('shms.pending') }}
            </div>
            <div class="text-[11px] font-mono text-slate-500 truncate">{{ $intake->admission?->admission_code ?? '—' }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Left Column: Administrative Identity, Guardian, Private Documents --}}
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 text-xs">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.rec_admin_summary') }}</h2>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><span class="text-slate-500">{{ __('shms.client') }}:</span> <strong>{{ $intake->client?->full_name }}</strong> <span class="font-mono text-slate-500">({{ $intake->client?->client_code }})</span></div>
                    <div><span class="text-slate-500">{{ __('shms.rec_arrival_mode') }}:</span> <strong>{{ ucfirst(str_replace('_', ' ', (string) $intake->arrival_mode)) }}</strong></div>
                    <div><span class="text-slate-500">{{ __('shms.rec_mobile_1') }}:</span> <span class="font-mono">{{ $intake->client?->phone ?: '—' }}</span></div>
                    <div><span class="text-slate-500">{{ __('shms.rec_guardian_name') }}:</span> {{ $intake->client?->primaryGuardian?->full_name ?? __('shms.rec_no_guardian_self') }}</div>
                    <div><span class="text-slate-500">Registered By:</span> <strong>{{ $intake->creator?->name ?? '—' }}</strong></div>
                    <div><span class="text-slate-500">Handed Over:</span> <span class="font-mono">{{ $intake->handed_over_at?->format('d M Y H:i') ?? 'Draft' }}</span></div>
                    @if($intake->referring_institution)
                        <div class="sm:col-span-2"><span class="text-slate-500">{{ __('shms.rec_referring_inst') }}:</span> {{ $intake->referring_institution }}</div>
                    @endif
                    @if($intake->reason_for_rehab)
                        <div class="sm:col-span-2"><span class="text-slate-500">{{ __('shms.rec_reason_for_rehab') }}:</span> {{ $intake->reason_for_rehab }}</div>
                    @endif
                </div>
            </div>

            {{-- Supporting Documents (Private Streaming Only) --}}
            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 text-xs">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.rec_supporting_docs') }}</h2>
                @if(!empty($intake->supporting_documents))
                    <ul class="divide-y divide-slate-100">
                        @foreach($intake->supporting_documents as $idx => $doc)
                            <li class="py-2 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-slate-800">{{ $doc['label'] ?? 'Document' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $doc['original_name'] ?? '' }}</div>
                                </div>
                                <a href="{{ route('files.intake.document', ['intake' => $intake->id, 'index' => $idx]) }}" target="_blank"
                                   class="px-2.5 py-1 rounded-lg border border-slate-200 text-[#0D9488] font-semibold hover:bg-teal-50">
                                    {{ __('shms.view') }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-slate-400">{{ __('shms.no_data') }}</p>
                @endif

                @if($canUploadDoc)
                    <form method="POST" action="{{ route('reception.intakes.documents.store', $intake) }}" enctype="multipart/form-data" class="pt-3 border-t border-slate-100 flex flex-wrap gap-2">
                        @csrf
                        <input type="text" name="label" required placeholder="{{ __('shms.rec_doc_label') }}" class="flex-1 min-w-[160px] rounded-lg border border-slate-300 px-3 py-1.5">
                        <input type="file" name="document" required accept=".pdf,image/*" class="rounded-lg border border-slate-300 px-2 py-1 bg-slate-50">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.upload') }}</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Right Column: Draft Cancellation (Restricted) + Plain-Language Audit Timeline --}}
        <div class="space-y-4">
            @if($canWithdraw)
                <form method="POST" action="{{ route('reception.intakes.withdraw', $intake) }}" class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2 text-xs">
                    @csrf
                    <h3 class="font-bold text-slate-800">{{ __('shms.rec_cancel_intake') }}</h3>
                    <input type="text" name="withdrawn_reason" required placeholder="{{ __('shms.rec_cancel_reason_ph') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <button type="submit" class="w-full py-1.5 rounded-lg border border-red-300 text-[#DC2626] hover:bg-red-50 font-semibold cursor-pointer">
                        {{ __('shms.rec_cancel_btn') }}
                    </button>
                </form>
            @endif

            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 text-xs">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ __('shms.rec_audit_timeline') }}</h2>
                <div class="space-y-2.5">
                    @forelse($auditLogs as $log)
                        <div class="border-l-2 border-[#0D9488] pl-3">
                            <div class="font-semibold text-slate-800">{{ $auditLabels[$log->action] ?? ucfirst(str_replace(['intake.', '_', '.'], ['', ' ', ' '], (string) $log->action)) }}</div>
                            <div class="text-[11px] text-slate-500">{{ $log->user?->name ?? 'System' }} &middot; {{ $log->created_at?->format('d M Y H:i') }}</div>
                            @if($log->reason)<div class="text-[11px] text-slate-600 mt-0.5">{{ $log->reason }}</div>@endif
                        </div>
                    @empty
                        <p class="text-slate-400">{{ __('shms.no_data') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
