@extends('layouts.app')

@section('title', __('shms.report_code') . ' — ' . $report['client']->displayName() . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $client = $report['client'];
    $adm = $report['admission'];
    $fee = $report['fee_summary'];
    $statusLabels = [
        'active' => __('shms.status_active'),
        'admitted' => __('shms.status_admitted'),
        'prospect' => __('shms.status_prospect'),
        'opd_intake' => __('shms.status_opd_intake'),
        'aftercare' => __('shms.status_aftercare'),
        'discharged' => __('shms.status_discharged'),
    ];
    $channelLabels = [
        'whatsapp_share' => __('shms.channel_whatsapp_share'),
        'pdf_download' => __('shms.channel_pdf_download'),
        'print' => __('shms.channel_print'),
        'email' => __('shms.channel_email'),
    ];
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $isDraft = $dispatchLogs->isEmpty();
    $reference = 'SHMS-RPT-01-' . $client->client_code . '-' . now()->format('Ymd-His');
@endphp
<style>
.print-only { display: none; }
@media print {
    @page {
        size: A4;
        margin: 14mm 12mm 20mm;
        @bottom-center {
            content: "{{ __('shms.report_page') }} " counter(page) " {{ __('shms.report_of') }} " counter(pages);
            font-size: 9px;
        }
    }
    .print-only { display: block !important; }
    .no-print { display: none !important; }
    body { background: #fff !important; }
    .report-print-card { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; }
}
</style>
<div class="max-w-4xl mx-auto space-y-5 pb-16 lg:pb-6">
    {{-- Top Controls --}}
    <div class="no-print flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl p-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('clients.show', $client) }}" class="text-xs font-semibold text-[#0F172A] hover:underline">&larr; {{ __('shms.back_to_emr') }}</a>
            <a href="{{ route('reports.hub') }}" class="text-xs font-semibold text-slate-500 hover:text-[#0F172A]">{{ __('shms.nav_reports') }}</a>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.parent', ['client' => $client->id, 'include_fees' => $includeFee ? 0 : 1]) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                {{ $includeFee ? __('shms.hide_fee_statement') : __('shms.include_fee_statement') }}
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg bg-[#0F172A] text-white text-xs font-bold cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                {{ __('shms.print_save_pdf') }}
            </button>
        </div>
    </div>

    @if(session('whatsapp_url'))
        <div class="no-print bg-emerald-50 border border-emerald-300 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs font-semibold text-emerald-900 flex items-start gap-2">
                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>{{ __('shms.dispatch_whatsapp_saved') }}</span>
            </div>
            <a href="{{ session('whatsapp_url') }}" target="_blank" rel="noopener" class="px-4 py-2 min-h-[36px] inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                {{ __('shms.open_whatsapp_share') }} &rarr;
            </a>
        </div>
    @endif

    {{-- Dispatch Panel --}}
    <div class="no-print bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-[#0F172A] text-xs uppercase tracking-wide flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                {{ __('shms.dispatch_panel_heading') }}
            </h2>
            <span class="text-[11px] font-mono text-teal-700">{{ __('shms.authorized_contacts', ['count' => $report['authorized_guardians']->count()]) }}</span>
        </div>
        @if($report['authorized_guardians']->isEmpty())
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                {{ __('shms.no_whitelisted_guardian') }}
            </div>
        @else
            <form id="parentDispatchForm" method="POST" action="{{ route('reports.parent.dispatch', $client) }}" class="grid sm:grid-cols-4 gap-2.5 items-end text-xs">
                @csrf
                <input type="hidden" name="include_fees" value="{{ $includeFee ? 1 : 0 }}">
                <div class="sm:col-span-2">
                    <label for="guardian_id" class="block font-semibold text-slate-600 mb-1">{{ __('shms.authorized_guardian') }} *</label>
                    <select id="guardian_id" name="guardian_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] bg-white">
                        @foreach($report['authorized_guardians'] as $g)
                            <option value="{{ $g->id }}">{{ $g->full_name }} ({{ $g->relationship }}) — {{ $g->phone }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="channel" class="block font-semibold text-slate-600 mb-1">{{ __('shms.dispatch_channel') }} *</label>
                    <select id="channel" name="channel" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] bg-white">
                        @foreach($channelLabels as $chKey => $chLabel)
                            <option value="{{ $chKey }}">{{ $chLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" onclick="openDispatchPreview()" class="py-2 px-4 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                    {{ __('shms.preview_and_dispatch') }}
                </button>
            </form>
        @endif
    </div>

    {{-- Printable Report --}}
    <article class="report-print-card relative bg-white border-2 border-[#0F172A] rounded-2xl overflow-hidden shadow-sm">
        @if($isDraft)
            <div class="pointer-events-none absolute inset-0 z-20 flex items-center justify-center overflow-hidden" aria-hidden="true">
                <span class="text-5xl sm:text-7xl font-extrabold tracking-widest text-slate-900/[0.06] rotate-[-28deg] whitespace-nowrap select-none">{{ __('shms.report_draft_preview') }}</span>
            </div>
        @endif
        <div class="bg-[#0F172A] text-white p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-[11px] font-mono uppercase tracking-widest text-teal-300">{{ __('shms.report_code') }} &bull; {{ __('shms.report_title_RPT_01') }}</div>
                <h1 class="text-xl sm:text-2xl font-extrabold mt-1">SHMS — {{ __('shms.report_header_title') }}</h1>
                <p class="text-xs text-slate-300 mt-0.5">{{ $adm?->centre?->name ?? __('shms.sober_house_centre') }} &bull; {{ __('shms.generated', ['date' => now()->format('d M Y H:i')]) }}</p>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    @if($isDraft)
                        <span class="px-2 py-0.5 rounded bg-amber-400 text-amber-950 text-[10px] font-extrabold uppercase tracking-wide">{{ __('shms.report_draft_badge') }}</span>
                    @else
                        <span class="px-2 py-0.5 rounded bg-emerald-400 text-emerald-950 text-[10px] font-extrabold uppercase tracking-wide">{{ __('shms.report_dispatched_badge') }}</span>
                    @endif
                    <span class="font-mono text-[10px] text-slate-300">{{ $reference }}</span>
                </div>
            </div>
            <div class="text-right">
                <div class="font-mono text-sm font-bold text-teal-300">{{ $client->client_code }}</div>
                <div class="text-base font-bold">{{ $client->full_name }}</div>
                <div class="text-xs text-slate-300">{{ __('shms.stay_day') }}: <span class="font-mono font-bold">{{ $adm?->stayDayCount() ?? 1 }}</span> &bull; {{ __('shms.status') }}: {{ $statusLabels[$client->status] ?? ucfirst(str_replace('_', ' ', (string) $client->status)) }}</div>
            </div>
        </div>

        <div class="p-6 space-y-6 text-sm">
            {{-- KPI strip --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ __('shms.attendance_roll_call') }}</div>
                    <div class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $report['attendance_pct'] }}%</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ __('shms.sessions_attended') }}</div>
                    <div class="text-2xl font-extrabold font-mono text-[#0D9488]">{{ $report['sessions_attended_count'] }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ __('shms.therapy_progress') }}</div>
                    <div class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $report['avg_progress'] ? $report['avg_progress'] . '/5' : 'N/A' }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ __('shms.assigned_facilitators') }}</div>
                    <div class="text-xs font-bold text-[#0F172A] mt-1">{{ $report['facilitators']->implode(', ') ?: ($adm?->centre?->name ?? __('shms.centre_team')) }}</div>
                </div>
            </div>

            {{-- Medical summary --}}
            <div class="space-y-2">
                <h3 class="font-bold text-[#0F172A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                    1. {{ __('shms.medical_wellness') }}
                </h3>
                @if(($canViewClinicalVitals ?? false) && $report['latest_vital'])
                    @php $v = $report['latest_vital']; @endphp
                    <div class="text-xs font-mono bg-teal-50/60 border border-teal-200 rounded-lg p-3 text-[#0F172A]">
                        {{ __('shms.vitals') }} ({{ $v->recorded_at->format('d M Y H:i') }}): BP {{ $v->bp_systolic ?? '-' }}/{{ $v->bp_diastolic ?? '-' }} mmHg &bull; {{ __('shms.pulse') }} {{ $v->pulse ?? '-' }} bpm &bull; {{ __('shms.temperature') }} {{ $v->temp_c ?? '-' }}°C &bull; {{ __('shms.weight') }} {{ $v->weight_kg ?? '-' }} kg
                    </div>
                @endif
                @forelse($report['doctor_safe_notes'] as $note)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 flex items-start gap-2">
                        <span class="text-[#0D9488] font-bold" aria-hidden="true">&bull;</span>
                        <span>{{ $note }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">{{ __('shms.medically_stable_fallback') }}</p>
                @endforelse
            </div>

            {{-- Psychology parent-safe summaries --}}
            <div class="space-y-2">
                <h3 class="font-bold text-[#0F172A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                    2. {{ __('shms.therapy_parent_safe') }}
                </h3>
                @forelse($report['therapy_summaries'] as $ts)
                    <div class="p-3 rounded-lg bg-emerald-50/50 border border-emerald-200 text-xs space-y-1">
                        <div class="flex flex-wrap justify-between gap-2 font-bold text-[#0F172A]">
                            <span>{{ $ts['date']?->format('d M Y') }} &bull; {{ __('shms.session_word') }} {{ ucfirst((string) $ts['mode']) }} ({{ $ts['psychologist'] }})</span>
                            <span class="font-mono text-[#0F766E]">{{ __('shms.progress') }}: {{ $ts['progress_score'] }}/5</span>
                        </div>
                        <p class="text-slate-700">{{ $ts['parent_safe_summary'] }}</p>
                        @if($ts['next_goal'])<div class="text-[11px] text-slate-500">{{ __('shms.next_focus') }}: {{ $ts['next_goal'] }}</div>@endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500">{{ __('shms.no_therapy_summaries') }}</p>
                @endforelse
            </div>

            {{-- Sessions & behavior --}}
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <h3 class="font-bold text-[#0F172A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                        3. {{ __('shms.program_classes') }}
                    </h3>
                    <div class="space-y-1.5 text-xs">
                        @forelse($report['recent_sessions'] as $att)
                            <div class="p-2 rounded bg-slate-50 border border-slate-100 flex justify-between gap-2">
                                <span class="font-medium text-[#0F172A]">{{ $att->session?->topic }}</span>
                                <span class="font-mono text-slate-500 whitespace-nowrap">{{ $att->session?->session_date?->format('d M Y') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">{{ __('shms.no_program_classes') }}</p>
                        @endforelse
                    </div>
                </div>
                <div class="space-y-2">
                    <h3 class="font-bold text-[#0F172A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                        4. {{ __('shms.behavior_milestones') }}
                    </h3>
                    <div class="space-y-1.5 text-xs">
                        @forelse($report['behavior_milestones'] as $bi)
                            <div class="p-2 rounded bg-slate-50 border border-slate-100">
                                <span class="font-bold uppercase text-[10px] {{ $bi->category === 'milestone' ? 'text-emerald-700' : 'text-amber-700' }}">[{{ $bi->category }}]</span>
                                <span class="font-semibold text-[#0F172A]">{{ $bi->title }}</span>
                                @if($bi->description)<span class="text-slate-700"> — {{ $bi->description }}</span>@endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">{{ __('shms.no_behavior_reports') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Fee summary --}}
            @if($report['include_fee_summary'])
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <h3 class="font-bold text-[#0F172A] text-xs uppercase tracking-wide">
                        5. {{ __('shms.fee_summary') }}
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-3 text-xs font-mono">
                        <div>{{ __('shms.total_billed') }}: <strong class="text-[#0F172A]">TZS {{ number_format($fee['total_billed']) }}</strong></div>
                        <div>{{ __('shms.total_paid') }}: <strong class="text-emerald-700">TZS {{ number_format($fee['total_paid']) }}</strong></div>
                        <div>{{ __('shms.balance_due') }}: <strong class="{{ $fee['balance_due'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">TZS {{ number_format($fee['balance_due']) }}</strong></div>
                    </div>
                </div>
            @endif

            {{-- Print footer --}}
            <div class="print-only border-t border-slate-400 pt-3 text-[10px]">
                <div class="grid grid-cols-2 gap-10 mb-3">
                    <div class="border-t border-slate-400 pt-1.5">
                        <div class="font-bold">{{ __('shms.report_signature_prepared') }}</div>
                        <div class="text-slate-500">{{ auth()->user()->name }} &bull; {{ __('shms.doc_signature_date') }}: __________________</div>
                    </div>
                    <div class="border-t border-slate-400 pt-1.5">
                        <div class="font-bold">{{ __('shms.report_signature_verified') }}</div>
                        <div class="text-slate-500">{{ __('shms.doc_signature_stamp') }}: __________________</div>
                    </div>
                </div>
                <div class="flex items-center justify-between text-slate-500">
                    <span>{{ __('shms.report_print_footer_note') }}</span>
                    <span class="font-mono">{{ $reference }}</span>
                </div>
            </div>
        </div>
    </article>

    {{-- Dispatch audit history --}}
    <div class="no-print bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-2">
        <h3 class="font-bold text-[#0F172A] text-xs uppercase tracking-wide">{{ __('shms.dispatch_audit_trail') }}</h3>
        @forelse($dispatchLogs as $dl)
            <div class="text-xs p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex flex-wrap justify-between gap-2">
                <span>
                    <strong>{{ $dl->guardian?->full_name }}</strong>
                    ({{ $channelLabels[$dl->channel] ?? $dl->channel }} &rarr; {{ $dl->recipient_contact }})
                </span>
                <span class="font-mono text-slate-500">{{ $dl->dispatched_at?->format('d M Y H:i') }} &bull; {{ $dl->dispatcher?->name }}</span>
            </div>
        @empty
            <p class="text-xs text-slate-500">{{ __('shms.no_dispatches_yet') }}</p>
        @endforelse
    </div>
</div>

{{-- Dispatch Preview Modal --}}
@if($report['authorized_guardians']->isNotEmpty())
    <div id="dispatchPreviewModal" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="dispatchPreviewModal-title" aria-hidden="true">
        <div onclick="closeShmsDrawer('dispatchPreviewModal')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4">
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden text-xs">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <h2 id="dispatchPreviewModal-title" class="text-sm font-bold text-slate-900">{{ __('shms.dispatch_preview_title') }}</h2>
                    <button type="button" onclick="closeShmsDrawer('dispatchPreviewModal')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center shms-focus" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
                </div>
                <div class="p-5 space-y-3">
                    <dl class="space-y-2">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500 font-semibold">{{ __('shms.recipient') }}</dt>
                            <dd id="dispatchPreviewGuardian" class="font-bold text-slate-900 text-right"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500 font-semibold">{{ __('shms.channel') }}</dt>
                            <dd id="dispatchPreviewChannel" class="font-semibold text-slate-900 text-right"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500 font-semibold">{{ __('shms.fee_included') }}</dt>
                            <dd id="dispatchPreviewFee" class="font-semibold text-slate-900 text-right"></dd>
                        </div>
                    </dl>
                    <p class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 leading-relaxed">{{ __('shms.dispatch_preview_note') }}</p>
                </div>
                <div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('dispatchPreviewModal')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 bg-white font-semibold cursor-pointer">{{ __('shms.cancel') }}</button>
                    <button type="submit" form="parentDispatchForm" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ __('shms.log_and_dispatch') }}</button>
                </div>
            </div>
        </div>
    </div>
@endif

<script>
function openDispatchPreview() {
    const form = document.getElementById('parentDispatchForm');
    if (!form) return;
    const gSel = document.getElementById('guardian_id');
    const cSel = document.getElementById('channel');
    const gText = document.getElementById('dispatchPreviewGuardian');
    const cText = document.getElementById('dispatchPreviewChannel');
    const fText = document.getElementById('dispatchPreviewFee');
    if (gText && gSel) gText.textContent = gSel.options[gSel.selectedIndex]?.textContent || '';
    if (cText && cSel) cText.textContent = cSel.options[cSel.selectedIndex]?.textContent || '';
    if (fText) fText.textContent = @json($includeFee ? __('shms.yes') : __('shms.no'));
    openShmsDrawer('dispatchPreviewModal');
}
</script>
@endsection
