@extends('layouts.app')

@section('title', __('shms.nav_reception') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $locale = app()->getLocale();
    $canWaive = auth()->user()->roleEnum()->canManageGovernance();
    $oldSubstances = old('substances_used', []);
    if (!is_array($oldSubstances)) {
        $oldSubstances = [];
    }
    $prefillCentreId = old('centre_id', $selectedInquiry?->centre_id ?? $accessibleCentres->first()?->id);
    $prefillCallerName = old('caller_name', $selectedInquiry?->caller_name ?? '');
    $prefillCallerPhone = old('caller_phone', $selectedInquiry?->caller_phone ?? '');
    $prefillRelation = old('relationship', $selectedInquiry?->relationship ?? '');
    $prefillAlias = old('alias_name', $selectedInquiry?->client_alias ?? '');
    $prefillNotes = old('notes', $selectedInquiry?->notes ?? '');
    $inquiryStatusLabels = [
        'new' => __('shms.inq_status_new'),
        'consulted' => __('shms.inq_status_consulted'),
        'admitted' => __('shms.status_admitted'),
        'closed' => __('shms.closed'),
    ];
    $billingClearLabels = [
        'unpaid' => __('shms.consult_fee_unpaid'),
        'paid' => __('shms.consult_fee_paid'),
        'waived' => __('shms.status_waived'),
    ];
    $consultStatusLabels = [
        'waiting_payment' => __('shms.waiting_payment_label'),
        'triage_ready' => __('shms.triage'),
        'in_consultation' => __('shms.status_in_consultation'),
        'completed' => __('shms.cleared'),
        'converted_to_admission' => __('shms.status_admitted'),
    ];
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar + View Switcher --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg bg-white border border-slate-200 p-0.5 text-xs font-semibold">
                <a href="{{ route('reception.index', ['tab' => 'queue']) }}" aria-current="{{ $tab === 'queue' ? 'page' : 'false' }}"
                   class="px-3 py-1.5 rounded-md transition {{ $tab === 'queue' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ __('shms.queue') }}
                    <span class="ml-1 font-mono text-[11px] opacity-75">{{ $consultations->total() }}</span>
                </a>
                <a href="{{ route('reception.index', ['tab' => 'inquiries']) }}" aria-current="{{ $tab === 'inquiries' ? 'page' : 'false' }}"
                   class="px-3 py-1.5 rounded-md transition {{ $tab === 'inquiries' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ __('shms.inquiries') }}
                    <span class="ml-1 font-mono text-[11px] opacity-75">{{ $stats['new_inquiries'] }}</span>
                </a>
                <a href="{{ route('reception.index', ['tab' => 'intake']) }}" aria-current="{{ $tab === 'intake' ? 'page' : 'false' }}"
                   class="px-3 py-1.5 rounded-md transition {{ $tab === 'intake' ? 'bg-[#0D9488] text-white' : 'text-[#0F766E] hover:bg-teal-50' }}">
                    + {{ __('shms.new_intake') }}
                </a>
            </div>

            <div class="hidden sm:flex items-center gap-1.5 text-[11px] font-mono">
                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800">{{ __('shms.rec_unpaid') }}: {{ $stats['waiting_payment'] }}</span>
                <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-800">{{ __('shms.triage') }}: {{ $stats['triage_ready'] }}</span>
                <span class="px-2 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-800">{{ __('shms.nav_doctor') }}: {{ $stats['in_consultation'] }}</span>
                <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800">{{ __('shms.rec_cleared') }}: {{ $stats['ready_to_admit'] }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if(session('receipt_payment_id'))
                <a href="{{ route('billing.receipt', session('receipt_payment_id')) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    {{ __('shms.receipt') }}
                </a>
            @endif
            @if($tab === 'inquiries')
                <button type="button" onclick="openShmsDrawer('newInquiryDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                    {{ __('shms.new_inquiry') }}
                </button>
            @endif
            <a href="{{ route('admissions.create') }}" class="px-3 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold">
                {{ __('shms.direct_admission') }}
            </a>
        </div>
    </div>

    @if($tab === 'queue')
        {{-- QUEUE-FIRST VIEW: Clean Filter Bar + Dense Intake Table --}}
        <form method="GET" action="{{ route('reception.index') }}" class="bg-white border border-slate-200 rounded-xl p-2.5 flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="queue">
            <label for="receptionQueueSearch" class="sr-only">{{ __('shms.search_clients') }}</label>
            <input id="receptionQueueSearch" type="search" name="q" value="{{ $queueSearch }}" placeholder="{{ __('shms.search_clients') }}"
                   class="flex-1 min-w-[200px] rounded-lg border border-slate-200 bg-slate-50 focus:bg-white px-3 py-1.5 min-h-[36px] text-xs focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            <label for="receptionStage" class="sr-only">{{ __('shms.stage') }}</label>
            <select id="receptionStage" name="stage" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 min-h-[36px] text-xs bg-white font-semibold text-slate-700">
                <option value="all" @selected($queueStage === 'all')>{{ __('shms.all_stages') }}</option>
                <option value="waiting_payment" @selected($queueStage === 'waiting_payment')>{{ __('shms.waiting_payment_label') }}</option>
                <option value="triage_ready" @selected($queueStage === 'triage_ready')>{{ __('shms.triage') }}</option>
                <option value="in_consultation" @selected($queueStage === 'in_consultation')>{{ __('shms.nav_doctor') }}</option>
                <option value="completed" @selected($queueStage === 'completed')>{{ __('shms.cleared') }}</option>
            </select>
            <label for="receptionDateFrom" class="sr-only">{{ __('shms.date_from') }}</label>
            <input id="receptionDateFrom" type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border border-slate-200 px-2 py-1.5 min-h-[36px] text-xs bg-white font-mono">
            <label for="receptionDateTo" class="sr-only">{{ __('shms.date_to') }}</label>
            <input id="receptionDateTo" type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border border-slate-200 px-2 py-1.5 min-h-[36px] text-xs bg-white font-mono">
            <button type="submit" class="px-3 py-1.5 min-h-[36px] rounded-lg bg-[#0F172A] text-white text-xs font-semibold cursor-pointer">{{ __('shms.filter') }}</button>
            @if($queueSearch !== '' || $queueStage !== 'all' || request('date_from') || request('date_to'))
                <a href="{{ route('reception.index', ['tab' => 'queue']) }}" class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 text-slate-600 text-xs font-semibold hover:bg-slate-50">{{ __('shms.reset') }}</a>
            @endif
        </form>

        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.queue') }}</caption>
                    <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ __('shms.visit') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.client_substance') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.triage') }} / {{ __('shms.vitals') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.fee') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.stage') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('shms.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($consultations as $visit)
                            @php
                                $latestVital = $visit->nursingVitals->first();
                                $assess = $visit->client?->latestAssessment;
                                $highSuicide = $assess && $assess->isHighSuicideRisk();
                                $highWithdrawal = $assess && $assess->isHighWithdrawalRisk();
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-mono whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ $visit->visit_no }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $visit->centre?->code }} &bull; {{ $visit->visit_date?->format('d M Y') }}</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('clients.show', $visit->client_id) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">
                                            {{ $visit->client->displayName() }}
                                        </a>
                                        @if($highSuicide)
                                            <span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[10px] font-bold inline-flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                                {{ __('shms.suicide_risk_high') }}
                                            </span>
                                        @endif
                                        @if($highWithdrawal)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[10px] font-bold inline-flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                                {{ __('shms.withdrawal_risk_label') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-teal-700 font-medium">{{ $visit->client->substancesSummary() }}</div>
                                    @if($visit->client->primaryGuardian)
                                        <div class="text-[11px] text-slate-500">{{ $visit->client->primaryGuardian->full_name }} ({{ $visit->client->primaryGuardian->phone }})</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-mono font-semibold text-slate-700">{{ $visit->recommended_program_months ?? $defaultMonths }}m</div>
                                    @if($latestVital)
                                        <div class="text-[10.5px] font-mono text-emerald-700">BP {{ $latestVital->bp_systolic }}/{{ $latestVital->bp_diastolic }} &bull; {{ $latestVital->temp_c }}°C</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-mono font-bold text-slate-800">TZS {{ number_format((float) $visit->consultation_fee_amount) }}</div>
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-bold uppercase whitespace-nowrap {{ in_array($visit->billing_clearance_status, ['paid', 'waived'], true) ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                        {{ $billingClearLabels[$visit->billing_clearance_status] ?? ucfirst(str_replace('_', ' ', $visit->billing_clearance_status)) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10.5px] font-semibold uppercase whitespace-nowrap {{ $visit->doctor_reviewed_at ? 'bg-emerald-50 text-emerald-700' : ($visit->consultation_status === 'in_consultation' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700') }}">
                                        {{ $visit->doctor_reviewed_at ? __('shms.cleared') : ($consultStatusLabels[$visit->consultation_status] ?? ucfirst(str_replace('_', ' ', $visit->consultation_status))) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                        @if($visit->billing_clearance_status === 'unpaid')
                                            <form method="POST" action="{{ route('reception.consultation.status', $visit) }}" class="inline-flex items-center gap-1">
                                                @csrf
                                                <input type="hidden" name="action" value="mark_paid">
                                                <label class="sr-only" for="payMethod-{{ $visit->id }}">{{ __('shms.payment_method') }}</label>
                                                <select id="payMethod-{{ $visit->id }}" name="payment_method" class="rounded border border-slate-200 px-1.5 py-1 text-[11px] bg-white">
                                                    <option value="cash">{{ __('shms.pay_cash') }}</option>
                                                    <option value="mpesa">{{ __('shms.pay_mpesa') }}</option>
                                                    <option value="mixx">{{ __('shms.pay_mixx') }}</option>
                                                    <option value="airtel">{{ __('shms.pay_airtel') }}</option>
                                                    <option value="bank">{{ __('shms.pay_bank') }}</option>
                                                </select>
                                                <button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white text-[11px] font-semibold hover:bg-emerald-700 cursor-pointer">{{ __('shms.mark_paid') }}</button>
                                            </form>
                                            @if($canWaive)
                                                <form method="POST" action="{{ route('reception.consultation.status', $visit) }}" class="inline"
                                                      data-confirm="{{ __('shms.confirm_waive_fee_message') }}"
                                                      data-confirm-title="{{ __('shms.confirm_waive_fee_title') }}"
                                                      data-confirm-label="{{ __('shms.waive_fee') }}"
                                                      data-confirm-variant="danger">
                                                    @csrf
                                                    <input type="hidden" name="action" value="waive_fee">
                                                    <input type="hidden" name="reason" value="HQ Intake Waiver">
                                                    <button type="submit" class="px-2 py-1 rounded border border-amber-300 text-amber-800 text-[11px] font-semibold hover:bg-amber-50 cursor-pointer">{{ __('shms.waive_fee') }}</button>
                                                </form>
                                            @endif
                                        @endif

                                        @if(($visit->billing_clearance_status !== 'unpaid' || !$enforcePaymentGate) && !$visit->requires_doctor_review && $visit->consultation_status !== 'converted_to_admission')
                                            <form method="POST" action="{{ route('reception.consultation.status', $visit) }}" class="inline"
                                                  data-confirm="{{ __('shms.confirm_push_doctor_message') }}"
                                                  data-confirm-title="{{ __('shms.confirm_push_doctor_title') }}"
                                                  data-confirm-label="{{ __('shms.nav_doctor') }}"
                                                  data-confirm-variant="primary">
                                                @csrf
                                                <input type="hidden" name="action" value="push_to_doctor">
                                                <button type="submit" class="px-2 py-1 rounded bg-slate-900 text-white text-[11px] font-semibold hover:bg-slate-800 cursor-pointer">
                                                    &rarr; {{ __('shms.nav_doctor') }}
                                                </button>
                                            </form>
                                        @endif

                                        @if($visit->consultation_status !== 'converted_to_admission')
                                            <a href="{{ route('admissions.create', ['opd_id' => $visit->id]) }}" class="px-2.5 py-1 rounded bg-[#0D9488] text-white text-[11px] font-semibold hover:bg-[#0F766E]">
                                                {{ __('shms.admit_to_bed') }}
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                    <p class="text-xs font-medium">{{ __('shms.no_data') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] text-slate-500">
                    {{ __('shms.showing_range', ['from' => $consultations->firstItem() ?? 0, 'to' => $consultations->lastItem() ?? 0, 'total' => $consultations->total()]) }}
                </span>
                {{ $consultations->links() }}
            </div>
        </div>

    @elseif($tab === 'inquiries')
        {{-- INQUIRIES TABLE + SLIDE-OVER DRAWER --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">{{ __('shms.inquiries') }}</caption>
                    <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">{{ __('shms.ref_short') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.rec_caller') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.rec_client_concern') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.centre') }}</th>
                            <th scope="col" class="px-3 py-2.5">{{ __('shms.status') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right"><span class="sr-only">{{ __('shms.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($inquiries as $inq)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-mono font-bold text-slate-900">{{ $inq->ref_code }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="font-semibold text-slate-900">{{ $inq->caller_name }} <span class="text-slate-400 font-normal">({{ $inq->relationship }})</span></div>
                                    <div class="font-mono text-[11px] text-teal-700">{{ $inq->caller_phone }}</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="font-medium text-slate-800">{{ $inq->substance_concern }}</div>
                                    @if($inq->client_alias)<div class="text-[11px] text-slate-500">{{ $inq->client_alias }}</div>@endif
                                </td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $inq->centre?->code }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-semibold uppercase {{ $inq->status === 'new' ? 'bg-amber-50 text-amber-800' : ($inq->status === 'admitted' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ $inquiryStatusLabels[$inq->status] ?? ucfirst(str_replace('_', ' ', $inq->status)) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if(in_array($inq->status, ['new', 'consulted'], true))
                                            <a href="{{ route('reception.index', ['tab' => 'intake', 'inquiry_id' => $inq->id]) }}" class="px-2.5 py-1 rounded bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold">
                                                {{ __('shms.rec_convert') }} &rarr;
                                            </a>
                                        @endif
                                        @if($inq->status === 'new')
                                            <form method="POST" action="{{ route('reception.inquiries.close', $inq) }}">
                                                @csrf
                                                <button type="submit" class="px-2 py-1 rounded border border-slate-200 text-slate-500 hover:text-slate-800 font-semibold cursor-pointer">
                                                    {{ __('shms.close') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Slide-Over Drawer: New Inquiry --}}
        <div id="newInquiryDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="newInquiryDrawer-title">
            <div onclick="closeShmsDrawer('newInquiryDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 id="newInquiryDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.new_inquiry') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('newInquiryDrawer')" aria-label="{{ __('shms.close') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer"><span aria-hidden="true">&#10005;</span></button>
                </div>
                <form method="POST" action="{{ route('reception.inquiries.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                        <select name="centre_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach($accessibleCentres as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_caller_name') }}</label>
                        <input type="text" name="caller_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_phone') }}</label>
                            <input type="text" name="caller_phone" required placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_relation') }}</label>
                            <select name="relationship" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white">
                                @foreach($lookups['relationships'] as $gr)
                                    <option value="{{ $gr->label_en }}">{{ $gr->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_client_name_alias') }}</label>
                            <input type="text" name="client_alias" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.substance') }} *</label>
                            <input type="text" name="substance_concern" required placeholder="{{ __('shms.ph_substance_example') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.notes') }}</label>
                        <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('newInquiryDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.rec_save_inquiry') }}</button>
                    </div>
                </form>
            </div>
        </div>

    @else
        {{-- 5-STEP GUIDED INTAKE WIZARD (fomu ya client.pdf) --}}
        <div class="max-w-4xl mx-auto">
            @if($selectedInquiry)
                <div class="mb-3 bg-teal-50 border border-teal-200 rounded-xl px-4 py-2.5 flex items-center justify-between text-xs text-teal-900">
                    <span><strong class="font-mono">{{ $selectedInquiry->ref_code }}</strong> &bull; {{ $selectedInquiry->caller_name }} ({{ $selectedInquiry->substance_concern }})</span>
                    <a href="{{ route('reception.index', ['tab' => 'intake']) }}" class="font-bold underline">{{ __('shms.rec_clear') }}</a>
                </div>
            @endif

            {{-- Stepper Bar --}}
            <div class="bg-white border border-slate-200 rounded-xl p-2 mb-4 grid grid-cols-5 gap-1 text-xs font-semibold">
                @foreach([
                    1 => __('shms.rec_1_identity'),
                    2 => __('shms.rec_2_kin_sponsor'),
                    3 => __('shms.rec_3_substances'),
                    4 => __('shms.rec_4_medical_legal'),
                    5 => __('shms.rec_5_triage_fee'),
                ] as $sNum => $sLabel)
                    <button type="button" onclick="goToIntakeStep({{ $sNum }})" id="intake-step-btn-{{ $sNum }}"
                            class="py-2 px-2 rounded-lg text-center truncate transition cursor-pointer {{ $sNum === 1 ? 'bg-[#0F172A] text-white' : 'text-slate-500 hover:bg-slate-100' }}">
                        {{ $sLabel }}
                    </button>
                @endforeach
            </div>

            <form id="intake-form" method="POST" action="{{ route('reception.walk-in') }}" enctype="multipart/form-data" class="bg-white border border-slate-200 rounded-xl shadow-2xs p-5 text-xs">
                @csrf
                @if($selectedInquiry)
                    <input type="hidden" name="inquiry_id" value="{{ $selectedInquiry->id }}">
                @endif

                {{-- STEP 1: PERSONAL IDENTITY --}}
                <div data-intake-step="1" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('shms.rec_personal_information') }}</h2>
                        @if($returningClients->isNotEmpty())
                            <select id="returningClientSelect" name="existing_client_id" onchange="handleReturningClient(this)"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs bg-slate-50 font-medium">
                                <option value="">{{ __('shms.new_client') }}</option>
                                @foreach($returningClients as $rc)
                                    <option value="{{ $rc->id }}"
                                            data-name="{{ $rc->full_name }}"
                                            data-first="{{ $rc->first_name }}"
                                            data-middle="{{ $rc->middle_name }}"
                                            data-last="{{ $rc->last_name }}"
                                            data-alias="{{ $rc->alias_name }}"
                                            data-gender="{{ $rc->gender }}"
                                            data-dob="{{ $rc->dob?->format('Y-m-d') }}"
                                            data-phone="{{ $rc->phone }}"
                                            data-nida="{{ $rc->national_id }}"
                                            data-guardian="{{ $rc->primaryGuardian?->full_name }}"
                                            data-gphone="{{ $rc->primaryGuardian?->phone }}"
                                            @selected((string) old('existing_client_id') === (string) $rc->id)>
                                        {{ __('shms.rec_returning') }} {{ $rc->client_code }} — {{ $rc->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.centre') }} *</label>
                            <select name="centre_id" id="intakeCentreSelect" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                @foreach($accessibleCentres as $c)
                                    <option value="{{ $c->id }}" @selected((int) $prefillCentreId === (int) $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_first_name') }}</label>
                            <input type="text" id="intakeFirstName" name="first_name" value="{{ old('first_name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.middle_name') }}</label>
                            <input type="text" id="intakeMiddleName" name="middle_name" value="{{ old('middle_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_last_name') }}</label>
                            <input type="text" id="intakeLastName" name="last_name" value="{{ old('last_name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.alias_name') }}</label>
                            <input type="text" id="intakeAliasName" name="alias_name" value="{{ $prefillAlias }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_sex') }}</label>
                            <select id="intakeGender" name="gender" onchange="toggleGenderTests(this.value)" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="Male" @selected(old('gender') === 'Male')>{{ __('shms.male') }}</option>
                                <option value="Female" @selected(old('gender') === 'Female')>{{ __('shms.female') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">
                                {{ __('shms.dob') }} <span id="intakeAgeBadge" class="text-teal-700 font-mono"></span>
                            </label>
                            <input type="date" name="dob" value="{{ old('dob') }}" onchange="calcIntakeAge(this.value)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.nida_id') }}</label>
                            <input type="text" id="intakeNida" name="national_id" value="{{ old('national_id') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_mobile_1') }}</label>
                            <input type="text" id="intakeClientPhone" name="phone" value="{{ old('phone') }}" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_mobile_2') }}</label>
                            <input type="text" name="secondary_phone" value="{{ old('secondary_phone') }}" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.email') }}</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_religion') }}</label>
                            <select name="religion" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['religions'] as $rel)
                                    <option value="{{ $rel->label_en }}" @selected(old('religion') === $rel->label_en)>{{ $rel->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.marital_status') }}</label>
                            <select name="marital_status" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['marital_statuses'] as $ms)
                                    <option value="{{ $ms->label_en }}" @selected(old('marital_status') === $ms->label_en)>{{ $ms->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_children') }}</label>
                            <input type="number" name="children_count" min="0" max="30" value="{{ old('children_count') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_education') }}</label>
                            <select name="education_level" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['education_levels'] as $ed)
                                    <option value="{{ $ed->label_en }}" @selected(old('education_level') === $ed->label_en)>{{ $ed->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.profession') }}</label>
                            <input type="text" name="profession" value="{{ old('profession') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.occupation') }}</label>
                            <input type="text" name="occupation" value="{{ old('occupation') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.region') }}</label>
                            <select name="region" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['regions'] as $r)
                                    <option value="{{ $r->label_en }}" @selected(old('region') === $r->label_en)>{{ $r->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.district') }}</label>
                            <input type="text" name="district_ward" value="{{ old('district_ward') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_street_address') }}</label>
                            <input type="text" name="home_address" value="{{ old('home_address') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_physical_fitness_disability') }}</label>
                            <input type="text" name="physical_disability" value="{{ old('physical_disability') }}" placeholder="{{ __('shms.rec_physically_well_or_specify_disabilit') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_client_photo') }}</label>
                            <input type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 bg-slate-50">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end">
                        <button type="button" onclick="goToIntakeStep(2)" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">
                            {{ __('shms.rec_next_kin_sponsor') }} &rarr;
                        </button>
                    </div>
                </div>

                {{-- STEP 2: NEXT OF KIN & SPONSOR (Sections 6 & 7 of fomu ya client.pdf) --}}
                <div data-intake-step="2" class="hidden space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('shms.rec_next_of_kin') }}</h2>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_full_name') }}</label>
                            <input type="text" id="intakeCallerName" name="caller_name" value="{{ $prefillCallerName }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_relationship') }}</label>
                            <select name="relationship" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                @foreach($lookups['relationships'] as $gr)
                                    <option value="{{ $gr->label_en }}" @selected($prefillRelation === $gr->label_en)>{{ $gr->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_mobile') }}</label>
                            <input type="text" id="intakeCallerPhone" name="caller_phone" value="{{ $prefillCallerPhone }}" required placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_home_alt_tel') }}</label>
                            <input type="text" name="kin_alt_phone" value="{{ old('kin_alt_phone') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.email') }}</label>
                            <input type="email" name="guardian_email" value="{{ old('guardian_email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_street_ward') }}</label>
                            <input type="text" name="kin_street" value="{{ old('kin_street') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_district_region') }}</label>
                            <input type="text" name="kin_district" value="{{ old('kin_district') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    {{-- Separate Sponsor Toggle (Section 7) --}}
                    <div class="pt-2 border-t border-slate-100">
                        <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="has_separate_sponsor" value="1" id="separateSponsorToggle"
                                   onchange="document.getElementById('separateSponsorBox').classList.toggle('hidden', !this.checked)"
                                   @checked(old('has_separate_sponsor')) class="rounded border-slate-300 text-[#0D9488]">
                            <span>{{ __('shms.rec_sponsor_is_different_from_next_of_ki') }}</span>
                        </label>

                        <div id="separateSponsorBox" class="{{ old('has_separate_sponsor') ? '' : 'hidden' }} mt-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div class="grid sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_sponsor_full_name') }}</label>
                                    <input type="text" name="sponsor_full_name" value="{{ old('sponsor_full_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.relationship') }}</label>
                                    <input type="text" name="sponsor_relationship" value="{{ old('sponsor_relationship') }}" placeholder="{{ __('shms.ph_relationship_sponsor') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.sponsor_mobile') }}</label>
                                    <input type="text" name="sponsor_phone" value="{{ old('sponsor_phone') }}" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white font-mono">
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.email') }}</label>
                                    <input type="email" name="sponsor_email" value="{{ old('sponsor_email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_ward_district') }}</label>
                                    <input type="text" name="sponsor_district" value="{{ old('sponsor_district') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.region') }}</label>
                                    <input type="text" name="sponsor_region" value="{{ old('sponsor_region') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-between">
                        <button type="button" onclick="goToIntakeStep(1)" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ __('shms.back') }}</button>
                        <button type="button" onclick="goToIntakeStep(3)" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.rec_next_substances') }} &rarr;</button>
                    </div>
                </div>

                {{-- STEP 3: SUBSTANCE USE & TREATMENT HISTORY (Sections 2 & 3) --}}
                <div data-intake-step="3" class="hidden space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('shms.rec_substance_use_prior_treatment') }}</h2>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($lookups['substances'] as $sub)
                            <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 hover:border-[#0D9488] cursor-pointer bg-slate-50/70">
                                <input type="checkbox"
                                       class="substance-checkbox rounded border-slate-300 text-[#0D9488]"
                                       name="substances_used[]"
                                       value="{{ $sub->label_en }}"
                                       data-label="{{ $sub->label($locale) }}"
                                       onchange="syncSubstanceMatrix()"
                                       @checked(in_array($sub->label_en, $oldSubstances, true) || ($selectedInquiry && str_contains(strtolower($selectedInquiry->substance_concern), strtolower($sub->label_en))))>
                                <span class="font-medium text-slate-800 truncate">{{ $sub->label($locale) }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div id="substance-matrix" class="space-y-2"></div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_frequency') }}</label>
                            <input type="text" name="substance_frequency" value="{{ old('substance_frequency') }}" placeholder="{{ __('shms.ph_substance_frequency') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_dosage_amount') }}</label>
                            <input type="text" name="substance_dosage" value="{{ old('substance_dosage') }}" placeholder="{{ __('shms.ph_substance_dosage') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_last_use_date') }}</label>
                            <input type="date" name="last_use_date" value="{{ old('last_use_date') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        </div>
                    </div>

                    {{-- Prior Rehab Treatment Table (Section 3b) --}}
                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-700">{{ __('shms.rec_prior_rehab_treatment_history') }}</span>
                            <button type="button" onclick="addPriorTreatmentRow()" class="text-xs font-bold text-[#0D9488] hover:underline cursor-pointer">+ {{ __('shms.rec_add_row') }}</button>
                        </div>
                        <div id="priorTreatmentsContainer" class="space-y-2">
                            <div class="grid grid-cols-12 gap-2">
                                <input type="text" name="prior_treatments[0][year]" placeholder="{{ __('shms.rec_year') }}" class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
                                <input type="text" name="prior_treatments[0][place]" placeholder="{{ __('shms.rec_facility_place') }}" class="col-span-4 rounded-lg border border-slate-300 px-2.5 py-1.5">
                                <input type="text" name="prior_treatments[0][treatment]" placeholder="{{ __('shms.rec_treatment') }}" class="col-span-3 rounded-lg border border-slate-300 px-2.5 py-1.5">
                                <input type="text" name="prior_treatments[0][clean_time]" placeholder="{{ __('shms.clean_time') }}" class="col-span-3 rounded-lg border border-slate-300 px-2.5 py-1.5">
                            </div>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_reason_for_relapse') }}</label>
                            <input type="text" name="relapse_reason" value="{{ old('relapse_reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_motivation_for_seeking_treatment') }}</label>
                            <input type="text" name="motivation_notes" value="{{ old('motivation_notes') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-between">
                        <button type="button" onclick="goToIntakeStep(2)" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ __('shms.back') }}</button>
                        <button type="button" onclick="goToIntakeStep(4)" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.rec_next_medical_legal') }} &rarr;</button>
                    </div>
                </div>

                {{-- STEP 4: MEDICAL & CRIMINAL HISTORY (Sections 4 & 5) --}}
                <div data-intake-step="4" class="hidden space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('shms.rec_medical_legal_disclosure') }}</h2>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-2.5">
                        @foreach([
                            'hiv_aids' => __('shms.mc_hiv_aids'),
                            'hepatitis_bc' => __('shms.mc_hepatitis_bc'),
                            'diabetes' => __('shms.mc_diabetes'),
                            'hypertension' => __('shms.mc_hypertension'),
                            'tb' => __('shms.mc_tb'),
                            'mental_illness' => __('shms.mc_mental_illness'),
                        ] as $mKey => $mLabel)
                            <div class="p-2.5 rounded-lg border border-slate-200 bg-slate-50/70">
                                <label class="block font-semibold text-slate-700 mb-1">{{ $mLabel }}</label>
                                <input type="text" name="medical_conditions_profile[{{ $mKey }}]" value="{{ old("medical_conditions_profile.{$mKey}") }}"
                                       placeholder="{{ __('shms.rec_no_details') }}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                            </div>
                        @endforeach
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.allergies') }}</label>
                            <input type="text" name="allergies" value="{{ old('allergies') }}" placeholder="{{ __('shms.ph_allergy') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_other_chronic_conditions') }}</label>
                            <input type="text" name="chronic_conditions" value="{{ old('chronic_conditions') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_referral_source') }}</label>
                            <select name="referral_source" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['referral_sources'] as $rs)
                                    <option value="{{ $rs->label_en }}" @selected(old('referral_source') === $rs->label_en)>{{ $rs->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_legal_status') }}</label>
                            <select name="legal_status" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                                <option value="">—</option>
                                @foreach($lookups['legal_statuses'] as $ls)
                                    <option value="{{ $ls->label_en }}" @selected(old('legal_status') === $ls->label_en)>{{ $ls->label($locale) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_prior_conviction_detention') }}</label>
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="criminal_record_flag" value="1" @checked(old('criminal_record_flag')) class="rounded border-slate-300 text-[#0D9488]">
                                <input type="text" name="criminal_record_notes" value="{{ old('criminal_record_notes') }}" placeholder="{{ __('shms.rec_specify_if_yes') }}" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-2">
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-between">
                        <button type="button" onclick="goToIntakeStep(3)" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ __('shms.back') }}</button>
                        <button type="button" onclick="goToIntakeStep(5)" class="px-4 py-2 rounded-lg bg-[#0F172A] text-white font-semibold cursor-pointer">{{ __('shms.rec_next_triage_fee') }} &rarr;</button>
                    </div>
                </div>

                {{-- STEP 5: TRIAGE, SCREENING & FEE --}}
                <div data-intake-step="5" class="hidden space-y-4">
                    <div class="border-b border-slate-100 pb-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('shms.rec_triage_fee_consent') }}</h2>
                    </div>

                    @if($sameDayTests->isNotEmpty())
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5">{{ __('shms.rec_rapid_screening_today') }}</label>
                            <div class="grid sm:grid-cols-3 gap-2">
                                @foreach($sameDayTests as $test)
                                    <div data-gender-scope="{{ $test->meta['gender'] ?? 'all' }}" class="p-2 rounded-lg border border-slate-200 bg-slate-50 flex items-center justify-between gap-2">
                                        <span class="font-medium text-slate-700 truncate">{{ $test->label($locale) }}</span>
                                        <select name="same_day_tests[{{ $test->code }}]" class="rounded border border-slate-300 px-1.5 py-1 bg-white text-[11px]">
                                            <option value="pending">{{ __('shms.status_pending') }}</option>
                                            <option value="negative">{{ __('shms.status_negative') }}</option>
                                            <option value="positive">{{ __('shms.status_positive') }}</option>
                                            <option value="declined">{{ __('shms.screening_declined') }}</option>
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_recommended_months') }}</label>
                            <input type="number" name="recommended_program_months" min="1" max="24" value="{{ old('recommended_program_months', $defaultMonths) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_intake_consult_fee_tzs') }}</label>
                            <input type="number" name="consultation_fee_amount" min="0" step="1000" value="{{ old('consultation_fee_amount', $defaultConsultFee) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.rec_payment_method') }}</label>
                            <div class="flex items-center gap-2">
                                <label class="inline-flex items-center gap-1.5 font-semibold text-emerald-800 shrink-0 cursor-pointer">
                                    <input type="checkbox" name="collect_fee_now" value="1" @checked(old('collect_fee_now')) class="rounded border-slate-300 text-emerald-600">
                                    <span>{{ __('shms.rec_paid_now') }}</span>
                                </label>
                                <select name="payment_method" class="flex-1 rounded-lg border border-slate-300 px-2 py-2 bg-white">
                                    <option value="cash">{{ __('shms.pay_cash') }}</option>
                                    <option value="mpesa">{{ __('shms.pay_mpesa') }}</option>
                                    <option value="mixx">{{ __('shms.pay_mixx') }}</option>
                                    <option value="airtel">{{ __('shms.pay_airtel') }}</option>
                                    <option value="bank">{{ __('shms.pay_bank') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                            <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                                <input type="checkbox" name="push_to_doctor" value="1" @checked(old('push_to_doctor', true)) class="rounded border-slate-300 text-[#0D9488]">
                                <span>{{ __('shms.rec_queue_for_doctor_medical_clearance') }}</span>
                            </label>
                            <input type="text" name="doctor_push_reason" value="{{ old('doctor_push_reason') }}" placeholder="{{ __('shms.rec_clinical_note_for_doctor_optional') }}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                        </div>

                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                            <label class="inline-flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                                <input type="checkbox" name="consent_signed" value="1" @checked(old('consent_signed', true)) class="rounded border-slate-300 text-[#0D9488]">
                                <span>{{ __('shms.rec_intake_consent_signed') }}</span>
                            </label>
                            <input type="text" name="notes" value="{{ $prefillNotes }}" placeholder="{{ __('shms.rec_triage_notes_optional') }}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <button type="button" onclick="goToIntakeStep(4)" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">&larr; {{ __('shms.back') }}</button>
                        <div class="flex items-center gap-2">
                            <button type="submit" name="submit_action" value="queue" class="px-4 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-semibold cursor-pointer">
                                {{ __('shms.rec_save_to_queue') }}
                            </button>
                            <button type="submit" name="submit_action" value="admit_now" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">
                                {{ __('shms.rec_save_assign_bed') }} &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>

@if($tab === 'intake')
<script>
const substanceRouteOptions = @json($lookups['substance_routes']->map(fn ($r) => ['val' => $r->label_en, 'label' => $r->label($locale)])->values());
const oldSubstanceDetails = @json(old('substance_details', []));
const oldPrimaryChoice = @json(old('primary_substance_choice'));
const labelPrimary = @json(__('shms.rec_primary'));
const labelOnset = @json(__('shms.rec_onset_age'));
const labelDuration = @json(__('shms.rec_duration'));
const phPriorYear = @json(__('shms.rec_year'));
const phPriorPlace = @json(__('shms.rec_facility_place'));
const phPriorTreatment = @json(__('shms.rec_treatment'));
const phCleanTime = @json(__('shms.clean_time'));
let priorRowIdx = 1;

function goToIntakeStep(step) {
    document.querySelectorAll('[data-intake-step]').forEach(el => {
        el.classList.toggle('hidden', Number(el.dataset.intakeStep) !== step);
    });
    for (let i = 1; i <= 5; i++) {
        const btn = document.getElementById('intake-step-btn-' + i);
        if (btn) {
            btn.className = i === step
                ? 'py-2 px-2 rounded-lg text-center truncate transition cursor-pointer bg-[#0F172A] text-white'
                : 'py-2 px-2 rounded-lg text-center truncate transition cursor-pointer text-slate-500 hover:bg-slate-100';
        }
    }
}

function addPriorTreatmentRow() {
    const c = document.getElementById('priorTreatmentsContainer');
    if (!c) return;
    const row = document.createElement('div');
    row.className = 'grid grid-cols-12 gap-2';
    row.innerHTML = `
        <input type="text" name="prior_treatments[${priorRowIdx}][year]" placeholder="${phPriorYear}" class="col-span-2 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono">
        <input type="text" name="prior_treatments[${priorRowIdx}][place]" placeholder="${phPriorPlace}" class="col-span-4 rounded-lg border border-slate-300 px-2.5 py-1.5">
        <input type="text" name="prior_treatments[${priorRowIdx}][treatment]" placeholder="${phPriorTreatment}" class="col-span-3 rounded-lg border border-slate-300 px-2.5 py-1.5">
        <input type="text" name="prior_treatments[${priorRowIdx}][clean_time]" placeholder="${phCleanTime}" class="col-span-3 rounded-lg border border-slate-300 px-2.5 py-1.5">
    `;
    c.appendChild(row);
    priorRowIdx++;
}

function syncSubstanceMatrix() {
    const container = document.getElementById('substance-matrix');
    if (!container) return;

    const existingValues = {};
    container.querySelectorAll('[data-sub-row]').forEach(row => {
        const key = row.getAttribute('data-sub-row');
        existingValues[key] = {
            route: row.querySelector('select')?.value || '',
            onset_age: row.querySelector('[data-onset]')?.value || '',
            duration: row.querySelector('[data-duration]')?.value || '',
            checkedPrimary: row.querySelector('input[type="radio"]')?.checked || false,
        };
    });

    const checked = Array.from(document.querySelectorAll('.substance-checkbox:checked'));
    container.innerHTML = '';

    if (checked.length === 0) {
        container.innerHTML = `<div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">{{ __('shms.rec_select_at_least_one_substance_above') }}</div>`;
        return;
    }

    let hasPrimary = checked.some(cb => existingValues[cb.value]?.checkedPrimary || oldPrimaryChoice === cb.value);

    checked.forEach((cb, idx) => {
        const subKey = cb.value;
        const subLabel = cb.dataset.label || subKey;
        const prev = existingValues[subKey] || oldSubstanceDetails[subKey] || {};
        const isPrim = existingValues[subKey]?.checkedPrimary ?? (oldPrimaryChoice ? oldPrimaryChoice === subKey : (!hasPrimary && idx === 0));

        const row = document.createElement('div');
        row.setAttribute('data-sub-row', subKey);
        row.className = 'grid sm:grid-cols-12 gap-2 items-center p-2 rounded-lg bg-slate-50 border border-slate-200 text-xs';

        const routeOpts = substanceRouteOptions.map(o =>
            `<option value="${o.val}" ${prev.route === o.val ? 'selected' : ''}>${o.label}</option>`
        ).join('');

        row.innerHTML = `
            <div class="sm:col-span-3 font-bold text-slate-900 truncate">${subLabel}</div>
            <label class="sm:col-span-2 inline-flex items-center gap-1.5 cursor-pointer text-slate-700 font-semibold">
                <input type="radio" name="primary_substance_choice" value="${subKey}" ${isPrim ? 'checked' : ''} class="text-[#0D9488]">
                <span>${labelPrimary}</span>
            </label>
            <div class="sm:col-span-3">
                <select name="substance_details[${subKey}][route]" class="w-full rounded border border-slate-300 px-2 py-1.5 bg-white text-xs">
                    ${routeOpts}
                </select>
            </div>
            <div class="sm:col-span-2">
                <input type="text" data-onset name="substance_details[${subKey}][onset_age]" value="${prev.onset_age || ''}" placeholder="${labelOnset}" class="w-full rounded border border-slate-300 px-2 py-1.5 bg-white text-xs">
            </div>
            <div class="sm:col-span-2">
                <input type="text" data-duration name="substance_details[${subKey}][duration]" value="${prev.duration || ''}" placeholder="${labelDuration}" class="w-full rounded border border-slate-300 px-2 py-1.5 bg-white text-xs">
            </div>
        `;
        container.appendChild(row);
    });
}

function toggleGenderTests(gender) {
    document.querySelectorAll('[data-gender-scope]').forEach(el => {
        const scope = el.getAttribute('data-gender-scope');
        const hide = scope === 'female' && gender !== 'Female';
        el.classList.toggle('hidden', hide);
        el.querySelectorAll('select, input').forEach(inp => inp.disabled = hide);
    });
}

function calcIntakeAge(dobVal) {
    const badge = document.getElementById('intakeAgeBadge');
    if (!badge) return;
    if (!dobVal) { badge.textContent = ''; return; }
    const dob = new Date(dobVal);
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const m = today.getMonth() - dob.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) age--;
    badge.textContent = age >= 0 ? `(${age}y)` : '';
}

function handleReturningClient(select) {
    const opt = select.options[select.selectedIndex];
    const firstInp = document.getElementById('intakeFirstName');
    const midInp = document.getElementById('intakeMiddleName');
    const lastInp = document.getElementById('intakeLastName');
    const callerName = document.getElementById('intakeCallerName');
    const callerPhone = document.getElementById('intakeCallerPhone');

    if (!opt || !opt.value) {
        if (firstInp) firstInp.required = true;
        if (lastInp) lastInp.required = true;
        if (callerName) callerName.required = true;
        if (callerPhone) callerPhone.required = true;
        return;
    }

    const parts = (opt.dataset.name || '').split(/\s+/);
    if (firstInp) { firstInp.value = opt.dataset.first || parts[0] || ''; firstInp.required = false; }
    if (midInp) { midInp.value = opt.dataset.middle || ''; }
    if (lastInp) { lastInp.value = opt.dataset.last || parts.slice(1).join(' ') || ''; lastInp.required = false; }

    const aliasInput = document.getElementById('intakeAliasName');
    if (aliasInput && opt.dataset.alias) aliasInput.value = opt.dataset.alias;
    const gSel = document.getElementById('intakeGender');
    if (gSel && opt.dataset.gender) { gSel.value = opt.dataset.gender; toggleGenderTests(opt.dataset.gender); }
    const dobInp = document.querySelector('input[name="dob"]');
    if (dobInp && opt.dataset.dob) { dobInp.value = opt.dataset.dob; calcIntakeAge(opt.dataset.dob); }
    const pInp = document.getElementById('intakeClientPhone');
    if (pInp && opt.dataset.phone) pInp.value = opt.dataset.phone;
    const nInp = document.getElementById('intakeNida');
    if (nInp && opt.dataset.nida) nInp.value = opt.dataset.nida;
    if (callerName) { if (opt.dataset.guardian) callerName.value = opt.dataset.guardian; callerName.required = false; }
    if (callerPhone) { if (opt.dataset.gphone) callerPhone.value = opt.dataset.gphone; callerPhone.required = false; }
}

document.addEventListener('DOMContentLoaded', () => {
    syncSubstanceMatrix();
    const g = document.getElementById('intakeGender');
    if (g) toggleGenderTests(g.value);
    const dob = document.querySelector('input[name="dob"]');
    if (dob && dob.value) calcIntakeAge(dob.value);
    const retSel = document.getElementById('returningClientSelect');
    if (retSel && retSel.value) handleReturningClient(retSel);
});
</script>
@endif
@endsection
