{{-- Enterprise Clinical & Recovery Command Panel (C1-C4 strictly separated; zero confidential psychology notes) --}}
@if($clinical['show_any'])
    <section id="clinical-panels" class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-teal-50 text-[#0D9488] ring-1 ring-teal-100 flex items-center justify-center">
                    @include('dashboard.partials.icon', ['name' => 'heart', 'class' => 'w-5 h-5'])
                </span>
                <div>
                    <h2 class="text-sm font-bold text-[#0F172A]">{{ $clinical['show_c1'] ? 'Doctor Clinical Overview' : __('shms.dash_clinical_insights') }}</h2>
                    <p class="text-[11px] text-slate-500">{{ $clinical['show_c1'] ? 'Day-1 arrivals awaiting medical clearance, pending lab reviews & clinical watchlist.' : ($clinical['show_c2'] ? 'Daily medication rounds (MAR), baseline vitals & pharmacy stock readiness.' : __('shms.dash_clinical_insights_sub')) }}</p>
                </div>
            </div>
            @if($clinical['show_c1'])
                <a href="{{ route('clinical.doctor') }}" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold transition">
                    Open Patients Queue &rarr;
                </a>
            @elseif($clinical['show_c2'])
                <a href="{{ route('clinical.nurse') }}" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold transition">
                    Open Nursing Station &rarr;
                </a>
            @elseif($clinical['show_c3'])
                <a href="{{ route('clinical.psychologist') }}" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white text-xs font-semibold transition">
                    {{ (auth()->user()?->hasPermission('clinical.counselling') && ! auth()->user()?->hasPermission('clinical.psychology')) ? 'Open Counselling Queue' : 'Open Therapy Queue' }} &rarr;
                </a>
            @endif
        </div>

        <div class="p-4 sm:p-5 space-y-5">
            {{-- Doctor Operational Summary Strip --}}
            @if($clinical['show_c1'])
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <a href="{{ route('clinical.doctor', ['view' => 'arrivals']) }}" class="p-3 rounded-xl bg-slate-50 hover:bg-amber-50/70 ring-1 ring-slate-200/80 hover:ring-amber-300 transition">
                        <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Arrivals Waiting</div>
                        <div class="mt-1 text-xl font-extrabold {{ $clinical['doctor_opd_queue_count'] > 0 ? 'text-[#D97706]' : 'text-[#0F172A]' }} tabular-nums">{{ $clinical['doctor_opd_queue_count'] }}</div>
                    </a>
                    <a href="{{ route('clinical.doctor', ['view' => 'attention']) }}" class="p-3 rounded-xl bg-slate-50 hover:bg-teal-50/60 ring-1 ring-slate-200/80 hover:ring-[#0D9488]/40 transition">
                        <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Unreviewed Labs</div>
                        <div class="mt-1 text-xl font-extrabold {{ ($clinical['pending_lab_reviews_count'] ?? 0) > 0 ? 'text-[#DC2626]' : 'text-[#0F172A]' }} tabular-nums">{{ $clinical['pending_lab_reviews_count'] ?? 0 }}</div>
                    </a>
                    <a href="{{ route('clinical.doctor', ['view' => 'attention']) }}" class="p-3 rounded-xl bg-slate-50 hover:bg-teal-50/60 ring-1 ring-slate-200/80 hover:ring-[#0D9488]/40 transition">
                        <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Reviews Due</div>
                        <div class="mt-1 text-xl font-extrabold text-[#0F172A] tabular-nums">{{ $clinical['reviews_due_count'] ?? 0 }}</div>
                    </a>
                    <a href="{{ route('clinical.doctor', ['view' => 'attention']) }}" class="p-3 rounded-xl bg-slate-50 hover:bg-teal-50/60 ring-1 ring-slate-200/80 hover:ring-[#0D9488]/40 transition">
                        <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Open Referrals</div>
                        <div class="mt-1 text-xl font-extrabold text-[#0F172A] tabular-nums">{{ $clinical['open_referrals_count'] ?? 0 }}</div>
                    </a>
                </div>

                {{-- Direct Actionable Arrivals Queue on Overview --}}
                <div class="rounded-xl ring-1 ring-slate-200/80 overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between text-xs">
                        <span class="font-bold text-[#0F172A]">New Arrivals Awaiting Doctor Assessment (Section R)</span>
                        <span class="font-mono text-[11px] font-bold {{ $clinical['doctor_opd_queue_count'] > 0 ? 'text-[#D97706]' : 'text-emerald-700' }}">
                            {{ $clinical['doctor_opd_queue_count'] }} waiting
                        </span>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($clinical['arrivals_list'] ?? [] as $arr)
                            <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-slate-50/70 transition">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-[#0F172A]">{{ $arr->client?->displayName() }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[10px] font-semibold text-slate-600">{{ $arr->centre?->code }}</span>
                                        @if($arr->emergency_flag)
                                            <span class="px-1.5 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold">URGENT</span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-500 mt-0.5">
                                        {{ $arr->intake_ref }} &middot; Arrived {{ $arr->arrival_at?->format('d M Y H:i') }}
                                    </div>
                                </div>
                                <a href="{{ route('clients.show', ['client' => $arr->client_id, 'action' => 'clearance']) }}"
                                   class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold shrink-0 transition">
                                    Assess &amp; Clear &rarr;
                                </a>
                            </div>
                        @empty
                            <div class="px-4 py-5 text-center text-slate-500 flex items-center justify-center gap-1.5">
                                @include('dashboard.partials.icon', ['name' => 'check', 'class' => 'w-4 h-4 text-emerald-600'])
                                All residential arrivals have completed Doctor assessment.
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Nurse & Psych/Program Stat Tiles --}}
            @if($clinical['show_c2'] || $clinical['show_c4'])
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @if($clinical['show_c2'])
                        <a href="{{ route('clinical.nurse') }}" class="p-3 rounded-xl bg-slate-50 hover:bg-teal-50/60 ring-1 ring-slate-200/70 hover:ring-[#0D9488]/40 transition">
                            <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">{{ __('shms.dash_kpi_mar_today') }}</div>
                            <div class="mt-1 text-xl font-extrabold text-[#0F766E] tabular-nums">{{ $clinical['mar_done_today'] }}<span class="text-sm text-slate-400 font-bold"> / {{ $clinical['mar_active_rx'] }}</span></div>
                        </a>
                    @endif
                    @if($clinical['show_c4'])
                        <div class="p-3 rounded-xl bg-slate-50 ring-1 ring-slate-200/70">
                            <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">{{ __('shms.dash_kpi_itp_pct') }}</div>
                            <div class="mt-1 text-xl font-extrabold text-[#0F172A] tabular-nums">{{ $clinical['itp_completion_pct'] }}%</div>
                            <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full rounded-full bg-[#0D9488]" style="width: {{ min(100, $clinical['itp_completion_pct']) }}%"></div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 {{ ($clinical['show_c3'] && $clinical['show_c4']) ? 'md:grid-cols-2' : '' }} gap-4">
                {{-- C3: Active-Admission Clinical Risk Watchlist --}}
                @if($clinical['show_c3'])
                    <div class="rounded-xl ring-1 ring-red-100 bg-red-50/30 p-3.5">
                        <h3 class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#DC2626] mb-2">
                            @include('dashboard.partials.icon', ['name' => 'alert', 'class' => 'w-3.5 h-3.5'])
                            {{ __('shms.clinical_risk_queue') }}
                        </h3>
                        <div class="space-y-1.5 text-xs">
                            @forelse($clinical['high_risk_active'] as $hra)
                                <a href="{{ route('clients.show', ['client' => $hra->client_id, 'tab' => 'assessment']) }}" class="py-2 px-2.5 rounded-lg bg-white ring-1 ring-red-100 hover:ring-red-300 flex items-center justify-between gap-2 transition">
                                    <span class="font-semibold text-slate-900 truncate">{{ $hra->client?->displayName() }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-red-50 text-[#DC2626] font-bold text-[10px] shrink-0">
                                        {{ $hra->isHighSuicideRisk() ? __('shms.suicide_risk_high_short') : __('shms.withdrawal_risk_label') . ' ' . strtoupper((string) $hra->withdrawal_risk_level) }}
                                    </span>
                                </a>
                            @empty
                                <p class="text-slate-500 py-2 flex items-center gap-1.5">
                                    @include('dashboard.partials.icon', ['name' => 'check', 'class' => 'w-3.5 h-3.5 text-emerald-600'])
                                    {{ __('shms.risk_queue_none') }}
                                </p>
                            @endforelse
                        </div>
                    </div>
                @endif

                {{-- C4: Residents Awaiting ITP (Nurse / Psych / Program) --}}
                @if($clinical['show_c4'])
                    <div class="rounded-xl ring-1 ring-slate-200/80 bg-slate-50/40 p-3.5">
                        <h3 class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-2">
                            @include('dashboard.partials.icon', ['name' => 'clipboard', 'class' => 'w-3.5 h-3.5'])
                            {{ __('shms.residents_awaiting_itp') }}
                        </h3>
                        <div class="space-y-1.5 text-xs">
                            @forelse($clinical['missing_itp_admissions'] as $mia)
                                <a href="{{ route('clients.show', ['client' => $mia->client_id, 'tab' => 'itp']) }}" class="py-2 px-2.5 rounded-lg bg-white ring-1 ring-slate-200 hover:ring-[#0D9488]/50 flex items-center justify-between gap-2 transition">
                                    <span class="font-semibold text-slate-900 truncate">{{ $mia->client?->displayName() }} <span class="text-slate-400 font-mono text-[10.5px]">{{ $mia->centre?->code }}</span></span>
                                    <span class="text-[#0D9488] font-semibold text-[11px] shrink-0">{{ ($clinical['show_c1'] || $clinical['show_c2']) ? 'View ITP' : __('shms.create_itp') }} &rarr;</span>
                                </a>
                            @empty
                                <p class="text-emerald-700 py-2 font-medium flex items-center gap-1.5">
                                    @include('dashboard.partials.icon', ['name' => 'check', 'class' => 'w-3.5 h-3.5'])
                                    {{ __('shms.all_residents_have_itp') }}
                                </p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
