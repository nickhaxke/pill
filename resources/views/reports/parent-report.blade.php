@extends('layouts.app')

@section('title', 'RPT-01: ' . $report['client']->displayName() . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $client = $report['client'];
    $adm = $report['admission'];
    $fee = $report['fee_summary'];
@endphp
<div class="max-w-4xl mx-auto space-y-5 pb-16 lg:pb-6">
    {{-- Top Controls (No Print) --}}
    <div class="no-print flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl p-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('clients.show', $client) }}" class="text-xs font-semibold text-[#0B1F3A] hover:underline">&larr; {{ $sw ? 'Rudi kwenye Faili' : 'Back to Client EMR' }}</a>
            <a href="{{ route('reports.hub') }}" class="text-xs font-semibold text-slate-500 hover:text-[#0B1F3A]">{{ __('shms.nav_reports') }}</a>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.parent', ['client' => $client->id, 'include_fees' => $includeFee ? 0 : 1]) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                {{ $includeFee ? ($sw ? 'Ficha Jedwali la Ada' : 'Hide Fee Statement') : ($sw ? 'Onyesha Jedwali la Ada' : 'Include Fee Statement') }}
            </a>
            <button onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">
                &#128424; {{ $sw ? 'Chapisha / Hifadhi PDF' : 'Print / Save PDF' }}
            </button>
        </div>
    </div>

    @if(session('whatsapp_url'))
        <div class="no-print bg-emerald-50 border border-emerald-300 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs font-semibold text-emerald-900">
                &#10003; {{ $sw ? 'Mrejesho umehifadhiwa kwenye daftari la dispatch. Bonyeza hapa kufungua WhatsApp ya Mzazi:' : 'Dispatch logged cleanly! Click to launch WhatsApp share with sanitized guardian text:' }}
            </div>
            <a href="{{ session('whatsapp_url') }}" target="_blank" rel="noopener" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                Open WhatsApp Share &rarr;
            </a>
        </div>
    @endif

    {{-- Official Whitelist Dispatch Panel (No Print) --}}
    <div class="no-print bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide">
                &#128274; {{ $sw ? 'Rule 4.1: Tuma Ripoti kwa Mlezi Aliyethibitishwa (Whitelist)' : 'Rule 4.1: Dispatch Report to Authorized Guardian Only' }}
            </h2>
            <span class="text-[11px] font-mono text-teal-700">{{ $report['authorized_guardians']->count() }} authorized contact(s)</span>
        </div>
        @if($report['authorized_guardians']->isEmpty())
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                {{ $sw ? 'Hakuna mlezi aliyewekewa ruhusa ya kupokea ripoti (can_receive_reports) kwa mteja huyu.' : 'No guardian is whitelisted to receive reports for this client.' }}
            </div>
        @else
            <form method="POST" action="{{ route('reports.parent.dispatch', $client) }}" class="grid sm:grid-cols-4 gap-2.5 items-end text-xs">
                @csrf
                <input type="hidden" name="include_fees" value="{{ $includeFee ? 1 : 0 }}">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1">{{ $sw ? 'Mlezi Aliyeruhusiwa *' : 'Authorized Guardian *' }}</label>
                    <select name="guardian_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        @foreach($report['authorized_guardians'] as $g)
                            <option value="{{ $g->id }}">{{ $g->full_name }} ({{ $g->relationship }}) — {{ $g->phone }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">{{ $sw ? 'Njia ya Kutuma *' : 'Dispatch Channel *' }}</label>
                    <select name="channel" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="whatsapp_share">WhatsApp Share</option>
                        <option value="pdf_download">PDF Download</option>
                        <option value="print">Hand-Signed Print</option>
                        <option value="email">Email Dispatch</option>
                    </select>
                </div>
                <button type="submit" class="py-2 px-4 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                    {{ $sw ? 'Rekodi & Tuma Ripoti' : 'Log & Dispatch' }}
                </button>
            </form>
        @endif
    </div>

    {{-- Printable A4 Report Body --}}
    <article class="bg-white border-2 border-[#0B1F3A] rounded-2xl overflow-hidden shadow-sm">
        {{-- Header --}}
        <div class="bg-[#0B1F3A] text-white p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-[11px] font-mono uppercase tracking-widest text-teal-300">RPT-01 &bull; Unified Client Master Progress Report</div>
                <h1 class="text-xl sm:text-2xl font-extrabold mt-1">SHMS — Clinical & Recovery Progress File</h1>
                <p class="text-xs text-slate-300 mt-0.5">{{ $adm?->centre?->name ?? 'Sober House Centre' }} &bull; Generated {{ now()->format('Y-m-d H:i') }}</p>
            </div>
            <div class="text-right">
                <div class="font-mono text-sm font-bold text-teal-300">{{ $client->client_code }}</div>
                <div class="text-base font-bold">{{ $client->full_name }}</div>
                <div class="text-xs text-slate-300">Stay Day: <span class="font-mono font-bold">{{ $adm?->stayDayCount() ?? 1 }}</span> &bull; Status: {{ strtoupper($client->status) }}</div>
            </div>
        </div>

        <div class="p-6 space-y-6 text-sm">
            {{-- KPI Strip --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ $sw ? 'Mahudhurio (Roll Call)' : 'Roll Call Attendance' }}</div>
                    <div class="text-2xl font-extrabold font-mono text-[#0B1F3A]">{{ $report['attendance_pct'] }}%</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ $sw ? 'Vipindi Alivyohudhuria' : 'Sessions Attended' }}</div>
                    <div class="text-2xl font-extrabold font-mono text-[#0D9488]">{{ $report['sessions_attended_count'] }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ $sw ? 'Maendeleo (Saikolojia)' : 'Therapy Progress' }}</div>
                    <div class="text-2xl font-extrabold font-mono text-[#0B1F3A]">{{ $report['avg_progress'] ? $report['avg_progress'] . '/5' : 'N/A' }}</div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[11px] uppercase text-slate-500 font-semibold">{{ $sw ? 'Wahusika (Supervisors)' : 'Assigned Facilitators' }}</div>
                    <div class="text-xs font-bold text-[#0B1F3A] mt-1">{{ $report['facilitators']->implode(', ') ?: ($adm?->centre?->name ?? 'Centre Team') }}</div>
                </div>
            </div>

            {{-- Medical & Nursing Parent-Safe Summary --}}
            <div class="space-y-2">
                <h3 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                    {{ $sw ? '1. Hali ya Kiafya (Muhtasari Salama wa Daktari & Nesi)' : '1. Medical & Nursing Wellness (Sanitized Summary)' }}
                </h3>
                @if($report['latest_vital'])
                    @php $v = $report['latest_vital']; @endphp
                    <div class="text-xs font-mono bg-teal-50/60 border border-teal-200 rounded-lg p-3 text-[#0B1F3A]">
                        Latest Nursing Vitals ({{ $v->recorded_at->format('Y-m-d') }}): BP {{ $v->bp_systolic ?? '-' }}/{{ $v->bp_diastolic ?? '-' }} mmHg &bull; Pulse {{ $v->pulse ?? '-' }} bpm &bull; Temp {{ $v->temp_c ?? '-' }}°C &bull; Weight {{ $v->weight_kg ?? '-' }} kg
                    </div>
                @endif
                @forelse($report['doctor_safe_notes'] as $note)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700">&#10010; {{ $note }}</div>
                @empty
                    <p class="text-xs text-slate-500">{{ $sw ? 'Hali ya afya inaendelea vizuri chini ya uangalizi wa daktari na nesi.' : 'Resident remains medically stable under routine nursing observation.' }}</p>
                @endforelse
            </div>

            {{-- Psychology Parent-Safe Summaries (STRICTLY NO CONFIDENTIAL NOTES!) --}}
            <div class="space-y-2">
                <h3 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                    {{ $sw ? '2. Muhtasari wa Mwanasaikolojia (Parent-Safe)' : '2. Psychologist & Counseling Progress (Parent-Safe)' }}
                </h3>
                @forelse($report['therapy_summaries'] as $ts)
                    <div class="p-3 rounded-lg bg-emerald-50/50 border border-emerald-200 text-xs space-y-1">
                        <div class="flex justify-between font-bold text-[#0B1F3A]">
                            <span>{{ $ts['date']?->format('Y-m-d') }} &bull; {{ ucfirst($ts['mode']) }} Session ({{ $ts['psychologist'] }})</span>
                            <span class="font-mono text-[#0F766E]">Progress: {{ $ts['progress_score'] }}/5</span>
                        </div>
                        <p class="text-slate-700">{{ $ts['parent_safe_summary'] }}</p>
                        @if($ts['next_goal'])<div class="text-[11px] text-slate-500">Next Focus: {{ $ts['next_goal'] }}</div>@endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500">{{ $sw ? 'Hakuna taarifa ya saikolojia iliyochapishwa bado.' : 'No therapy summaries posted yet.' }}</p>
                @endforelse
            </div>

            {{-- Program Sessions & Behavior Milestones --}}
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <h3 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                        {{ $sw ? '3. Vipindi & Masomo Aliyohudhuria' : '3. Attended Program Classes' }}
                    </h3>
                    <div class="space-y-1.5 text-xs">
                        @forelse($report['recent_sessions'] as $att)
                            <div class="p-2 rounded bg-slate-50 border border-slate-100 flex justify-between">
                                <span class="font-medium text-[#0B1F3A]">{{ $att->session?->topic }}</span>
                                <span class="font-mono text-slate-500">{{ $att->session?->session_date?->format('m-d') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">No recorded class attendances yet.</p>
                        @endforelse
                    </div>
                </div>
                <div class="space-y-2">
                    <h3 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide border-b border-slate-200 pb-1">
                        {{ $sw ? '4. Tabia & Hatua za Maendeleo' : '4. Shared Behavior & Milestones' }}
                    </h3>
                    <div class="space-y-1.5 text-xs">
                        @forelse($report['behavior_milestones'] as $bi)
                            <div class="p-2 rounded bg-slate-50 border border-slate-100">
                                <span class="font-bold uppercase text-[10px] {{ $bi->category === 'milestone' ? 'text-emerald-700' : 'text-amber-700' }}">[{{ $bi->category }}]</span>
                                <span class="font-semibold text-[#0B1F3A]">{{ $bi->title }}</span>
                                @if($bi->description)<span class="text-slate-700"> — {{ $bi->description }}</span>@endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Positive adjustment reported by supervisors.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Fee Summary (Toggleable) --}}
            @if($report['include_fee_summary'])
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <h3 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide">
                        {{ $sw ? '5. Taarifa ya Ada na Malipo (Financial Statement Summary)' : '5. Client Financial Fee Summary' }}
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-3 text-xs font-mono">
                        <div>Total Billed: <strong class="text-[#0B1F3A]">{{ number_format($fee['total_billed']) }} TZS</strong></div>
                        <div>Total Paid: <strong class="text-emerald-700">{{ number_format($fee['total_paid']) }} TZS</strong></div>
                        <div>Balance Due: <strong class="{{ $fee['balance_due'] > 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($fee['balance_due']) }} TZS</strong></div>
                    </div>
                </div>
            @endif
        </div>
    </article>

    {{-- Dispatch Audit History (No Print) --}}
    <div class="no-print bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-2">
        <h3 class="font-bold text-[#0B1F3A] text-xs uppercase tracking-wide">{{ $sw ? 'Kumbukumbu za Ripoti Zilizotumwa kwa Wazazi' : 'Parent Report Dispatch Audit Trail' }}</h3>
        @forelse($dispatchLogs as $dl)
            <div class="text-xs p-2.5 rounded-lg bg-slate-50 border border-slate-100 flex flex-wrap justify-between gap-2">
                <span><strong>{{ $dl->guardian?->full_name }}</strong> ({{ $dl->channel }} &rarr; {{ $dl->recipient_contact }})</span>
                <span class="font-mono text-slate-500">{{ $dl->dispatched_at->format('Y-m-d H:i') }} &bull; {{ $dl->dispatcher?->name }}</span>
            </div>
        @empty
            <p class="text-xs text-slate-400">No dispatches logged for this client yet.</p>
        @endforelse
    </div>
</div>
@endsection
