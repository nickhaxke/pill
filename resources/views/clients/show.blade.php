@extends('layouts.app')

@section('title', $client->displayName() . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $locale = app()->getLocale();
    $role = auth()->user()->roleEnum();
    $canClinical = $role->canViewClinicalRecords();
    $assessment = $client->latestAssessment;
    $itp = $client->latestTreatmentPlan;
    $isActiveStay = $activeAdmission && $activeAdmission->admission_status === 'active';
    $inProbation = $isActiveStay && $activeAdmission->isInProbation();
    $aaCount = $isActiveStay ? $activeAdmission->aaNaAttendedCount() : 0;

    $tabs = [
        'timeline' => $sw ? 'Muhtasari' : 'Overview',
        'assessment' => $sw ? 'Tathmini' : 'Assessment',
        'itp' => $sw ? 'Mpango (ITP)' : 'Treatment Plan',
        'doctor' => $sw ? 'Daktari & Lab' : 'Medical & Labs',
        'vitals' => 'Vitals & MAR',
        'psychology' => $sw ? 'Ushauri' : 'Therapy',
        'sessions' => 'AA/NA & Roll',
        'behavior' => $sw ? 'Nidhamu' : 'Behavior',
        'billing' => $sw ? 'Malipo' : 'Billing',
        'belongings' => $sw ? 'Mkataba & Vitu' : 'Contract & Stays',
    ];
@endphp

<div class="space-y-4">
    {{-- Crisp EMR Sticky Patient Banner --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-2xs">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-start gap-3.5 min-w-0">
                @if($client->photoUrl())
                    <img src="{{ $client->photoUrl() }}" alt="{{ $client->full_name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                @else
                    <div class="w-12 h-12 rounded-xl bg-[#0F172A] text-white font-extrabold text-base flex items-center justify-center shrink-0">
                        {{ $client->initials() }}
                    </div>
                @endif

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900">{{ $client->displayName() }}</h1>
                        <span class="font-mono text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">{{ $client->client_code }}</span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ in_array($client->status, ['active', 'admitted'], true) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (in_array($client->status, ['prospect', 'opd_intake'], true) ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600') }}">
                            {{ str_replace('_', ' ', $client->status) }}
                        </span>

                        {{-- Red Safety Alerts Only --}}
                        @if($canClinical && $assessment?->isHighSuicideRisk())
                            <span class="px-2 py-0.5 rounded bg-red-600 text-white text-[11px] font-bold">
                                &#9888; HIGH SUICIDE RISK
                            </span>
                        @endif
                        @if($canClinical && $assessment?->isHighWithdrawalRisk())
                            <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 text-[11px] font-bold">
                                &#9888; WITHDRAWAL: {{ strtoupper($assessment->withdrawal_risk_level) }}
                            </span>
                        @endif
                        @if($canClinical && $client->allergies)
                            <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 text-[11px] font-semibold">
                                &#9888; {{ __('shms.allergies') }}: {{ $client->allergies }}
                            </span>
                        @endif
                    </div>

                    <div class="mt-1 text-xs text-slate-500">
                        {{ $client->gender }}{{ $client->ageYears() !== null ? ', '.$client->ageYears().'y' : '' }}
                        @if($canClinical && $client->substancesSummary()) &bull; <span class="text-slate-700 font-medium">{{ $client->substancesSummary() }}</span> @endif
                    </div>
                </div>
            </div>

            {{-- Compact Top-Right Actions --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @if($role->canManageAdmissions() && !$isActiveStay)
                    <a href="{{ route('admissions.create', $latestOpd ? ['opd_id' => $latestOpd->id] : []) }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        + {{ __('shms.admit_to_bed') }}
                    </a>
                @endif
                @if($role->canManageAdmissions())
                    <button type="button" onclick="openShmsDrawer('editClientDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ $sw ? 'Hariri' : 'Edit' }}
                    </button>
                @endif
                @if($isActiveStay && $role->canApproveTransfersAndDischarges())
                    <button type="button" onclick="openShmsDrawer('transferDischargeDrawer')" class="px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold cursor-pointer">
                        {{ __('shms.transfer') }} / {{ __('shms.discharge') }}
                    </button>
                @endif
                @if($role->canManageBilling())
                    <a href="{{ route('billing.index', ['client_id' => $client->id]) }}" class="px-2.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold">
                        {{ __('shms.nav_billing') }}
                    </a>
                @endif
                @if($role->canDispatchParentReports())
                    <a href="{{ route('reports.parent', $client) }}" class="px-2.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold">
                        Parent PDF
                    </a>
                @endif
            </div>
        </div>

        {{-- Structured 4-Tile Clinical & Account Snapshot --}}
        <div class="mt-3 grid grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
            <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80">
                <div class="text-[10px] uppercase font-semibold text-slate-400">{{ __('shms.centre') }} &amp; {{ __('shms.bed') }}</div>
                <div class="font-bold text-slate-900 mt-0.5 truncate">{{ $activeAdmission?->centre?->code ?? ($latestOpd?->centre?->code ?? 'OPD') }} &bull; {{ $activeAdmission?->bed?->displayLabel() ?? '—' }}</div>
            </div>
            <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80">
                <div class="text-[10px] uppercase font-semibold text-slate-400">{{ $sw ? 'Muda wa Kukaa' : 'Stay Status' }}</div>
                <div class="font-mono font-bold mt-0.5 {{ $inProbation ? 'text-amber-700' : 'text-teal-700' }}">
                    @if($isActiveStay)
                        {{ $inProbation ? 'Probation '.$activeAdmission->stayDayCount().'/90d' : 'Day '.$activeAdmission->stayDayCount() }}
                    @else
                        {{ ucfirst(str_replace('_', ' ', $client->status)) }}
                    @endif
                </div>
            </div>
            @if($canClinical)
                <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80">
                    <div class="text-[10px] uppercase font-semibold text-slate-400">AA/NA &amp; ITP</div>
                    <div class="font-mono font-bold text-slate-800 mt-0.5">
                        AA/NA: {{ $aaCount }}/90
                        @if($itp) &bull; <span class="text-teal-700">ITP {{ $itp->signedCount() }}/5</span> @endif
                    </div>
                </div>
            @endif
            @if($role->canManageBilling())
                <div class="px-3 py-2 rounded-lg border {{ $balanceDue > 0 ? 'bg-amber-50/50 border-amber-200' : 'bg-emerald-50/40 border-emerald-200' }}">
                    <div class="text-[10px] uppercase font-semibold text-slate-400">{{ $sw ? 'Salio la Akaunti' : 'Account Balance' }}</div>
                    <div class="font-mono font-bold mt-0.5 {{ $balanceDue > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                        {{ $balanceDue > 0 ? 'TZS '.number_format($balanceDue) : ($sw ? 'Imelipwa ✓' : 'Cleared ✓') }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Clean Horizontal EMR Chart Tabs --}}
        <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center gap-1 overflow-x-auto">
            @foreach($tabs as $key => $label)
                @if(!$canClinical && in_array($key, ['assessment', 'itp', 'sessions', 'behavior', 'vitals', 'doctor', 'psychology'], true)) @continue @endif
                @if($key === 'doctor' && !$role->canViewClinicalLabAndDoctorTab()) @continue @endif
                @if($key === 'billing' && !$role->canManageBilling()) @continue @endif
                <a href="{{ route('clients.show', ['client' => $client->id, 'tab' => $key]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ $activeTab === $key ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Tab Workspace --}}
    <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 shadow-2xs">
        @if($activeTab === 'assessment')
            @include('clients.partials.tab-assessment')

        @elseif($activeTab === 'itp')
            @include('clients.partials.tab-itp')

        @elseif($activeTab === 'timeline')
            <div class="grid lg:grid-cols-3 gap-5">
                {{-- Left 2/3: Chronological Timeline --}}
                <div class="lg:col-span-2 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Mtiririko wa Matukio' : 'Activity Timeline' }}</h2>
                        <div class="flex gap-1 text-[11px]">
                            @foreach(['all' => 'All', 'ops' => 'Ops', 'clinical' => 'Clinical', 'billing' => 'Billing'] as $tfKey => $tfLbl)
                                @if($tfKey === 'billing' && !$role->canManageBilling()) @continue @endif
                                @if($tfKey === 'clinical' && !$canClinical) @continue @endif
                                <a href="{{ route('clients.show', ['client' => $client->id, 'tab' => 'timeline', 'tfilter' => $tfKey]) }}"
                                   class="px-2 py-0.5 rounded font-semibold border {{ $timelineFilter === $tfKey ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-slate-50 text-slate-600 border-slate-200' }}">
                                    {{ $tfLbl }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2">
                        @forelse($timeline as $item)
                            @php
                                $badgeStyle = match($item['color']) {
                                    'red' => 'bg-red-50 text-red-700 border-red-200',
                                    'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'amber' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'teal' => 'bg-teal-50 text-teal-800 border-teal-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <div class="p-3 rounded-xl border border-slate-200 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[10.5px] font-bold border {{ $badgeStyle }}">{{ $item['badge'] }}</span>
                                        <span class="font-bold text-slate-900">{{ $item['title'] }}</span>
                                    </div>
                                    <span class="font-mono text-[11px] text-slate-400">{{ $item['date']->format('d M Y, H:i') }}</span>
                                </div>
                                <div class="text-[11px] text-teal-700 font-medium mt-0.5">{{ $item['meta'] }}</div>
                                <p class="text-slate-600 mt-0.5">{{ $item['body'] }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">{{ __('shms.no_data') }}</p>
                        @endforelse
                    </div>
                </div>

                {{-- Right 1/3: Compact Demographics & Kin/Sponsor Summary (Zero Inline Forms!) --}}
                <div class="space-y-4 text-xs">
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                            <span class="font-bold text-slate-900">{{ $sw ? 'Wasifu' : 'Profile Snapshot' }}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $client->consent_signed ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $client->consent_signed ? 'Consent ✓' : 'No Consent' }}
                            </span>
                        </div>
                        <div class="space-y-1 text-slate-700">
                            <div class="flex justify-between"><span class="text-slate-400">NIDA / ID:</span><span class="font-mono font-semibold">{{ $client->national_id ?: '—' }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Mobile:</span><span class="font-mono font-semibold">{{ $client->phone ?: '—' }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Location:</span><span class="font-medium">{{ collect([$client->district_ward, $client->region])->filter()->implode(', ') ?: '—' }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Marital / Kids:</span><span class="font-medium">{{ $client->marital_status ?: '—' }}{{ $client->children_count !== null ? ' ('.$client->children_count.')' : '' }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Work:</span><span class="font-medium">{{ collect([$client->profession, $client->occupation])->filter()->unique()->implode(' / ') ?: '—' }}</span></div>
                            @if($canClinical && $client->criminal_record_flag)
                                <div class="pt-1 text-amber-800 font-semibold">Legal Flag: {{ $client->criminal_record_notes ?: 'Disclosed' }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                            <span class="font-bold text-slate-900">Next of Kin &amp; Sponsor</span>
                            @if($role->canManageAdmissions())
                                <button type="button" onclick="openShmsDrawer('addGuardianDrawer')" class="text-xs font-bold text-[#0D9488] hover:underline cursor-pointer">+ Add</button>
                            @endif
                        </div>
                        @forelse($client->guardians as $g)
                            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-bold text-slate-900">{{ $g->full_name }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-teal-50 text-teal-800 text-[10px] font-bold">{{ $g->roleLabel($locale) }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500">{{ $g->relationship }} &bull; <span class="font-mono">{{ $g->phone }}</span></div>
                                @if($g->formattedAddress())
                                    <div class="text-[10.5px] text-slate-400">{{ $g->formattedAddress() }}</div>
                                @endif
                                @if($role->canManageAdmissions() || $role->canDispatchParentReports())
                                    <div class="flex items-center justify-between pt-1">
                                        <span class="text-[10.5px] font-semibold {{ $g->can_receive_reports ? 'text-emerald-700' : 'text-amber-700' }}">
                                            {{ $g->can_receive_reports ? 'Reports Enabled' : 'Reports Restricted' }}
                                        </span>
                                        <form method="POST" action="{{ route('guardians.toggle-reports', $g) }}">
                                            @csrf
                                            <button type="submit" class="text-[10.5px] font-semibold underline text-slate-600 cursor-pointer">
                                                {{ $g->can_receive_reports ? 'Restrict' : 'Allow' }}
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-slate-400">{{ __('shms.no_data') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

        @elseif($activeTab === 'sessions')
            <div class="space-y-4 text-xs">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500">90-in-90 AA/NA</div><div class="font-mono font-bold text-base text-[#0F766E]">{{ $aaCount }} / 90</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500">Roll Rate</div><div class="font-mono font-bold text-base text-emerald-700">{{ $attendanceRate }}%</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500">Present Rolls</div><div class="font-mono font-bold text-base text-slate-900">{{ $rollCalls->where('status', 'present')->count() }}</div></div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-slate-500">Pass / Sick</div><div class="font-mono font-bold text-base text-amber-700">{{ $rollCalls->whereIn('status', ['sick', 'hospital', 'authorized_leave'])->count() }}</div></div>
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">12-Step / Group Sessions</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-white border-b border-slate-100 uppercase text-[10.5px] text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Date</th>
                                    <th class="px-3 py-2">Topic</th>
                                    <th class="px-3 py-2">Facilitator</th>
                                    <th class="px-4 py-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($sessionAttendances as $att)
                                    <tr>
                                        <td class="px-4 py-2 font-mono text-slate-500">{{ $att->session?->session_date?->format('d M Y') }}</td>
                                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $att->session?->topic }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $att->session?->facilitator_name }}</td>
                                        <td class="px-4 py-2 text-right">
                                            <span class="px-2 py-0.5 rounded font-semibold {{ $att->attended ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                                {{ $att->attended ? ucfirst($att->participation_level) : 'Absent' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-5 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        @elseif($activeTab === 'behavior')
            <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Behavior &amp; Incidents</h2>
                    @if($activeAdmission && $role->canWriteDailyOps())
                        <button type="button" onclick="openShmsDrawer('logIncidentDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">
                            + {{ __('shms.log_incident') }}
                        </button>
                    @endif
                </div>

                @forelse($incidents as $inc)
                    <div class="p-3.5 rounded-xl border {{ $inc->severity === 'critical' && !$inc->reviewed_at ? 'border-red-300 bg-red-50/40' : 'border-slate-200' }} space-y-1">
                        <div class="flex flex-wrap justify-between items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $inc->title }} <span class="text-slate-400 font-normal">({{ $inc->category }})</span></span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono px-2 py-0.5 rounded text-[10.5px] font-bold {{ $inc->severity === 'critical' ? 'bg-red-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ strtoupper($inc->severity) }}</span>
                                @if($inc->reviewed_at)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10.5px] font-semibold">Reviewed ✓</span>
                                @elseif($role->canOverrideDailyLock())
                                    <form method="POST" action="{{ route('operations.incidents.review', $inc) }}">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded bg-slate-900 text-white text-[10.5px] font-semibold cursor-pointer">Acknowledge</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <p class="text-slate-600">{{ $inc->description }}</p>
                        @if($inc->action_taken)<div class="text-teal-800"><strong>Action:</strong> {{ $inc->action_taken }}</div>@endif
                        <div class="text-[11px] text-slate-400">{{ $inc->occurred_at->format('d M Y, H:i') }} &bull; {{ $inc->reporter?->name }}</div>
                    </div>
                @empty
                    <p class="text-slate-400">{{ __('shms.no_data') }}</p>
                @endforelse
            </div>

        @elseif($activeTab === 'vitals')
            <div class="space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Vitals &amp; Medication Administration (MAR)</h2>
                    @if($role->canAccessNurseWorkspace() && $activeAdmission)
                        <a href="{{ route('clinical.nurse', ['centre_id' => $activeAdmission->centre_id]) }}" class="font-semibold text-[#0D9488] hover:underline">Nursing Station &rarr;</a>
                    @endif
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[10.5px] text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Recorded</th>
                                    <th class="px-3 py-2">BP / Pulse</th>
                                    <th class="px-3 py-2">Temp / Weight</th>
                                    <th class="px-3 py-2">CIWA / Withdrawal</th>
                                    <th class="px-3 py-2">Note</th>
                                    <th class="px-4 py-2 text-right">Nurse</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($client->nursingVitals as $v)
                                    <tr>
                                        <td class="px-4 py-2 font-mono text-slate-500">{{ $v->recorded_at->format('d M H:i') }}</td>
                                        <td class="px-3 py-2 font-mono font-bold text-slate-900">{{ $v->bp_systolic ?? '—' }}/{{ $v->bp_diastolic ?? '—' }} &bull; {{ $v->pulse ?? '—' }}</td>
                                        <td class="px-3 py-2 font-mono">{{ $v->temp_c ?? '—' }}°C &bull; {{ $v->weight_kg ?? '—' }}kg</td>
                                        <td class="px-3 py-2 font-mono font-semibold text-amber-700">{{ $v->withdrawal_score ?? '—' }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $v->nursing_note ?: '—' }}</td>
                                        <td class="px-4 py-2 text-right text-slate-500">{{ $v->nurse?->name }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-5 text-center text-slate-400">No vitals recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">MAR History</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-white border-b border-slate-100 uppercase text-[10.5px] text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Date / Slot</th>
                                    <th class="px-3 py-2">Medication</th>
                                    <th class="px-3 py-2">Nurse</th>
                                    <th class="px-4 py-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($client->medicationAdministrations as $mar)
                                    <tr>
                                        <td class="px-4 py-2 font-mono text-slate-500">{{ $mar->scheduled_date->format('d M Y') }} ({{ ucfirst($mar->slot) }})</td>
                                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $mar->prescription?->drug_name }}</td>
                                        <td class="px-3 py-2 text-slate-600">{{ $mar->nurse?->name }}</td>
                                        <td class="px-4 py-2 text-right font-bold uppercase {{ $mar->status === 'given' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $mar->status }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-5 text-center text-slate-400">No MAR entries yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        @elseif($activeTab === 'doctor')
            <div class="space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Medical Consultations, Prescriptions &amp; Labs</h2>
                    @if($role->canAccessDoctorWorkspace())
                        <a href="{{ route('clinical.doctor', ['client_id' => $client->id]) }}" class="font-semibold text-[#0D9488] hover:underline">Doctor Workspace &rarr;</a>
                    @endif
                </div>

                @foreach($client->medicalConsultations as $mc)
                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-1">
                        <div class="flex justify-between font-bold text-slate-900">
                            <span>{{ $mc->diagnosis ?: 'Consultation' }}</span>
                            <span class="font-mono text-slate-400">{{ $mc->consulted_at->format('d M Y') }}</span>
                        </div>
                        <div class="text-teal-700 font-medium">Dr: {{ $mc->doctor?->name }}</div>
                        <p class="text-slate-600">{{ $mc->clinical_findings }} | Plan: {{ $mc->treatment_plan }}</p>
                    </div>
                @endforeach

                @if($client->prescriptions->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">Prescriptions</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($client->prescriptions as $rx)
                                        <tr>
                                            <td class="px-4 py-2 font-bold text-slate-900">{{ $rx->drug_name }}</td>
                                            <td class="px-3 py-2 text-slate-600">{{ $rx->dosage }} ({{ $rx->route }})</td>
                                            <td class="px-3 py-2 font-mono text-slate-500">{{ $rx->start_date->format('d M') }} – {{ $rx->end_date->format('d M') }}</td>
                                            <td class="px-4 py-2 text-right font-bold uppercase {{ $rx->status === 'active' ? 'text-emerald-700' : 'text-slate-400' }}">{{ $rx->status }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @foreach($client->labRecords as $lab)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="font-bold text-slate-900">{{ strtoupper($lab->test_type) }} ({{ $lab->facility_name }}) — {{ $lab->tested_at->format('d M Y') }}</div>
                        <p class="text-slate-600 mt-0.5">{{ $lab->result_summary }}</p>
                        @if($lab->attachment_path)
                            <a href="{{ asset('storage/' . $lab->attachment_path) }}" target="_blank" class="text-[#0D9488] font-semibold underline mt-1 inline-block">Attachment</a>
                        @endif
                    </div>
                @endforeach

                @if($client->medicalConsultations->isEmpty() && $client->prescriptions->isEmpty() && $client->labRecords->isEmpty())
                    <p class="text-slate-400">{{ __('shms.no_data') }}</p>
                @endif
            </div>

        @elseif($activeTab === 'psychology')
            <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Counselling &amp; Psychotherapy Sessions</h2>
                    @if($role->canAccessPsychologistWorkspace())
                        <a href="{{ route('clinical.psychologist', ['client_id' => $client->id]) }}" class="font-semibold text-[#0D9488] hover:underline">+ Record Session &rarr;</a>
                    @endif
                </div>

                @forelse($client->therapySessions as $ts)
                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex justify-between font-bold text-slate-900">
                            <span>{{ $ts->session_date->format('d M Y') }} &bull; {{ ucfirst($ts->mode) }} ({{ $ts->mood_state }})</span>
                            <span class="font-mono text-[#0F766E]">Score {{ $ts->progress_score }}/5 &bull; Risk: {{ strtoupper($ts->relapse_risk) }}</span>
                        </div>
                        <div class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200 text-emerald-900">
                            <strong>Parent-Safe Summary:</strong> {{ $ts->parent_safe_summary }}
                        </div>
                        @if($role->canViewConfidentialPsychologyNotes())
                            <div class="p-2.5 rounded-lg bg-red-50/70 border border-red-200 text-red-900">
                                <strong>&#128274; Confidential Clinical Note:</strong> {{ $ts->confidential_clinical_notes }}
                            </div>
                        @else
                            <div class="text-[11px] text-slate-400 italic">&#128274; Confidential clinical notes restricted to Psychologist, Doctor &amp; Top Director.</div>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400">{{ __('shms.no_data') }}</p>
                @endforelse
            </div>

        @elseif($activeTab === 'billing')
            <div class="space-y-4 text-xs">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div class="flex items-center gap-3">
                        <h2 class="text-sm font-bold text-slate-900">Invoices, Caution Money &amp; Receipts</h2>
                        @if($activeAdmission && $activeAdmission->caution_money_amount > 0)
                            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-800 font-mono font-semibold">
                                Caution Deposit: TZS {{ number_format((float) $activeAdmission->caution_money_amount) }} ({{ strtoupper($activeAdmission->caution_money_status) }})
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('reports.client.statement', $client) }}" class="px-2.5 py-1 rounded border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50">Statement PDF</a>
                        <a href="{{ route('billing.index', ['client_id' => $client->id]) }}" class="font-semibold text-[#0D9488] hover:underline">Cashier &rarr;</a>
                    </div>
                </div>

                @forelse($client->invoices as $inv)
                    <div class="p-3.5 rounded-xl border border-slate-200 space-y-2">
                        <div class="flex flex-wrap justify-between font-bold gap-2">
                            <span class="font-mono text-slate-900">{{ $inv->invoice_no }} ({{ ucfirst($inv->payer_type) }} &bull; {{ $inv->billing_period }})</span>
                            <span class="font-mono">Net: {{ number_format((float) $inv->net_total) }} &bull; Paid: {{ number_format((float) $inv->amount_paid) }} &bull; Bal: <strong class="text-red-700">{{ number_format($inv->balanceDue()) }}</strong></span>
                        </div>
                        @if($inv->items->isNotEmpty())
                            <div class="bg-slate-50 rounded-lg p-2.5 space-y-1">
                                @foreach($inv->items as $it)
                                    <div class="flex justify-between text-[11px] text-slate-700">
                                        <span>{{ $it->description }} (x{{ $it->quantity }})</span>
                                        <span class="font-mono font-semibold">{{ number_format((float) $it->line_total) }} TZS</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-slate-400">{{ __('shms.no_data') }}</p>
                @endforelse

                @if($client->payments->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">Receipts</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($client->payments as $pay)
                                        <tr>
                                            <td class="px-4 py-2 font-mono font-bold text-slate-900">{{ $pay->receipt_no }}</td>
                                            <td class="px-3 py-2 text-slate-500">{{ $pay->paid_at->format('d M Y') }} &bull; {{ strtoupper($pay->payment_method) }}</td>
                                            <td class="px-3 py-2 text-slate-700">{{ $pay->payer_name }}</td>
                                            <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700">{{ number_format((float) $pay->amount) }} TZS</td>
                                            <td class="px-4 py-2 text-right"><a href="{{ route('billing.receipt', $pay) }}" class="text-[#0D9488] font-semibold hover:underline">Receipt</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

        @elseif($activeTab === 'belongings')
            <div class="space-y-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-900">90-Day Contract, Safe Belongings &amp; Stay Episodes</h2>
                    <div class="flex flex-wrap gap-1.5">
                        @if($activeAdmission && $role->canManageAdmissions())
                            <button type="button" onclick="openShmsDrawer('addBelongingDrawer')" class="px-2.5 py-1 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">+ Add Item</button>
                        @endif
                        @if($activeAdmission)
                            <a href="{{ route('reports.client.intake', $activeAdmission) }}" class="px-2.5 py-1 rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50">Intake PDF</a>
                            <a href="{{ route('reports.client.clearance', $activeAdmission) }}" class="px-2.5 py-1 rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50">Clearance PDF</a>
                        @endif
                    </div>
                </div>

                @if($activeAdmission && !empty($activeAdmission->contract_signatures))
                    @php $sigs = $activeAdmission->contract_signatures; @endphp
                    <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-200 grid sm:grid-cols-4 gap-2">
                        <div><span class="text-slate-400 block text-[10.5px]">House Manager</span><span class="font-semibold text-slate-900">{{ $sigs['house_manager'] ?? '—' }}</span></div>
                        <div><span class="text-slate-400 block text-[10.5px]">Witness</span><span class="font-semibold text-slate-900">{{ $sigs['witness'] ?? '—' }}</span></div>
                        <div><span class="text-slate-400 block text-[10.5px]">Resident</span><span class="font-semibold text-slate-900">{{ $sigs['resident'] ?? '—' }}</span></div>
                        <div><span class="text-slate-400 block text-[10.5px]">Guardian</span><span class="font-semibold text-slate-900">{{ $sigs['guardian'] ?? '—' }}</span></div>
                    </div>
                @endif

                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">{{ __('shms.belongings') }}</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <tbody class="divide-y divide-slate-100">
                                @forelse($activeAdmission?->belongings ?? [] as $b)
                                    <tr>
                                        <td class="px-4 py-2 font-semibold text-slate-900">{{ $b->item_name }} (x{{ $b->quantity }})</td>
                                        <td class="px-3 py-2 text-slate-500">{{ $b->condition_notes ?: '—' }}</td>
                                        <td class="px-3 py-2 font-mono text-slate-600">{{ $b->custody_status }}</td>
                                        <td class="px-4 py-2 text-right">
                                            @if($role->canManageAdmissions())
                                                <form method="POST" action="{{ route('belongings.status', $b) }}" class="inline-flex items-center gap-1.5">
                                                    @csrf
                                                    <select name="custody_status" class="rounded border border-slate-300 px-2 py-1 bg-white text-[11px]">
                                                        <option value="held_in_safe" @selected($b->custody_status === 'held_in_safe')>Held in Safe</option>
                                                        <option value="with_client" @selected($b->custody_status === 'with_client')>With Client</option>
                                                        <option value="returned_at_discharge" @selected($b->custody_status === 'returned_at_discharge')>Returned</option>
                                                    </select>
                                                    <button type="submit" class="px-2 py-1 rounded bg-slate-900 text-white font-semibold cursor-pointer">Save</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-5 text-center text-slate-400">No belongings recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($client->admissions->isNotEmpty())
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">All Residency Episodes</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($client->admissions as $admRow)
                                        <tr>
                                            <td class="px-4 py-2 font-mono font-bold text-slate-900">{{ $admRow->admission_code }}</td>
                                            <td class="px-3 py-2 text-slate-700">{{ $admRow->centre?->name }} ({{ $admRow->bed?->displayLabel() ?? '—' }})</td>
                                            <td class="px-3 py-2 font-mono text-slate-500">Probation until {{ $admRow->probation_ends_at?->format('d M Y') ?? '—' }}</td>
                                            <td class="px-4 py-2 text-right font-mono">{{ $admRow->admitted_at?->format('d M Y') }} &rarr; {{ $admRow->actual_discharge_at?->format('d M Y') ?? 'ACTIVE' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

@include('clients.partials.drawers-profile')

<script>
function filterTransferBeds(centreId) {
    const sel = document.getElementById('transferBedSelect');
    if (!sel) return;
    let firstMatch = null;
    Array.from(sel.options).forEach(opt => {
        const match = opt.getAttribute('data-tcentre') === String(centreId);
        opt.hidden = !match;
        opt.disabled = !match;
        if (match && !firstMatch) firstMatch = opt;
    });
    sel.value = firstMatch ? firstMatch.value : '';
}
document.addEventListener('DOMContentLoaded', () => {
    const cSel = document.querySelector('select[name="to_centre_id"]');
    if (cSel) filterTransferBeds(cSel.value);
});
</script>
@endsection
