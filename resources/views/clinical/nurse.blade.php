@extends('layouts.app')

@section('title', __('shms.nav_nurse') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $slots = [
        'morning' => $sw ? 'Asubuhi (08:00)' : 'Morning (08:00)',
        'noon' => $sw ? 'Mchana (13:00)' : 'Noon (13:00)',
        'evening' => $sw ? 'Jioni (18:00)' : 'Evening (18:00)',
        'night' => $sw ? 'Usiku (21:00)' : 'Night (21:00)',
    ];
    $latestVitalByClient = $recentVitals->groupBy('client_id')->map->first();
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_nurse') }}</h1>
            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-xs font-bold">
                MAR {{ $administered->count() }}/{{ $duePrescriptions->count() }}
            </span>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="openShmsDrawer('recordVitalsDrawer')" class="px-3 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
                + {{ $sw ? 'Rekodi Vitals' : 'Record Vitals' }}
            </button>
            <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-800 text-xs font-semibold hover:bg-slate-50">
                {{ $sw ? 'Stoo ya Famasia' : 'Pharmacy Stock' }}
            </a>
        </div>
    </div>

    {{-- 1-Tap Shift Tabs + Auto-Submitting Centre & Date Bar --}}
    <div class="bg-white border border-slate-200 rounded-xl p-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-1">
            @foreach($slots as $slotKey => $slotLabel)
                <a href="{{ route('clinical.nurse', ['centre_id' => $centreId, 'date' => $date, 'slot' => $slotKey]) }}"
                   class="px-3 py-1.5 rounded-lg font-semibold transition {{ $slot === $slotKey ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:bg-slate-100' }}">
                    {{ $slotLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('clinical.nurse') }}" class="flex items-center gap-2">
            <input type="hidden" name="slot" value="{{ $slot }}">
            <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-semibold text-slate-700">
                @foreach($accessibleCentres as $c)
                    <option value="{{ $c->id }}" @selected($c->id === $centreId)>{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border border-slate-200 px-2.5 py-1.5 bg-white font-mono">
        </form>
    </div>

    <div class="grid lg:grid-cols-3 gap-4 items-start">
        {{-- MAR Queue Table --}}
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-bold text-slate-900">{{ $slots[$slot] ?? ucfirst($slot) }} &mdash; {{ $date }}</span>
                <div class="flex items-center gap-2">
                    <input type="text" id="nurse-mar-filter" placeholder="{{ $sw ? 'Tafuta mteja au dawa...' : 'Filter resident or drug...' }}"
                           class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs w-44">
                    <span class="font-mono text-[11px] text-slate-500">{{ $duePrescriptions->count() }} {{ $sw ? 'dozi' : 'due' }}</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="text-[11px] uppercase text-slate-500 bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="py-2 px-3">{{ $sw ? 'Mteja' : 'Resident' }}</th>
                            <th class="py-2 px-3">{{ $sw ? 'Dawa' : 'Medication' }}</th>
                            <th class="py-2 px-3">{{ $sw ? 'Hali / Hatua' : 'Administration' }}</th>
                            <th class="py-2 px-3 text-right">Vitals</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($duePrescriptions as $rx)
                            @php
                                $mar = $administered->get($rx->id);
                                $isDetox = $rx->admission?->admitted_at && $rx->admission->admitted_at->diffInDays(now()) <= 14;
                                $lv = $latestVitalByClient->get($rx->client_id);
                                $highCiwa = $lv && $lv->withdrawal_score !== null && $lv->withdrawal_score >= 10;
                            @endphp
                            <tr data-search="{{ strtolower($rx->client->full_name . ' ' . $rx->client->client_code . ' ' . $rx->drug_name . ' ' . ($rx->admission?->bed?->displayLabel() ?? '')) }}"
                                class="nurse-mar-row {{ $mar ? ($mar->status === 'given' ? 'bg-emerald-50/30' : 'bg-amber-50/30') : '' }}">
                                <td class="py-2.5 px-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('clients.show', ['client' => $rx->client_id, 'tab' => 'vitals']) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">
                                            {{ $rx->client->full_name }}
                                        </a>
                                        @if($isDetox)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Detox</span>
                                        @endif
                                        @if($highCiwa)
                                            <span class="px-1.5 py-0.5 rounded {{ $lv->withdrawal_score >= 15 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }} text-[10px] font-bold font-mono">
                                                CIWA {{ $lv->withdrawal_score }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-400">
                                        {{ $rx->client->client_code }}{{ $rx->admission?->bed ? ' • ' . $rx->admission->bed->displayLabel() : '' }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-[#0F766E]">{{ $rx->drug_name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $rx->dosage }} ({{ $rx->route }})</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($mar)
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $mar->status === 'given' ? 'bg-emerald-600 text-white' : ($mar->status === 'refused' ? 'bg-rose-600 text-white' : 'bg-amber-500 text-white') }}">
                                                {{ $mar->status }}
                                            </span>
                                            <span class="font-mono text-[11px] text-slate-400">{{ $mar->administered_at?->format('H:i') }}</span>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('clinical.nurse.mar.store') }}" class="flex flex-wrap items-center gap-1">
                                            @csrf
                                            <input type="hidden" name="prescription_id" value="{{ $rx->id }}">
                                            <input type="hidden" name="scheduled_date" value="{{ $date }}">
                                            <input type="hidden" name="slot" value="{{ $slot }}">
                                            <input type="text" name="note" placeholder="{{ $sw ? 'Maelezo' : 'Note' }}" class="rounded border border-slate-200 px-2 py-1 text-[11px] w-24">
                                            <button type="submit" name="status" value="given" class="px-2 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">{{ $sw ? 'Amepewa' : 'Given' }}</button>
                                            <button type="submit" name="status" value="refused" class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold cursor-pointer">{{ $sw ? 'Amekataa' : 'Refused' }}</button>
                                            <button type="submit" name="status" value="held" class="px-2 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white font-semibold cursor-pointer">{{ $sw ? 'Imesitishwa' : 'Held' }}</button>
                                        </form>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    @if($rx->admission_id)
                                        <button type="button" onclick="openNurseVitalsFor('{{ $rx->admission_id }}')" class="px-2 py-1 rounded border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-semibold cursor-pointer">
                                            + Vitals
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 px-3 text-center text-slate-400">{{ $sw ? 'Hakuna dawa kwenye muda huu.' : 'No doses scheduled for this shift.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Recent Vitals Compact Panel --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-900">
                {{ $sw ? 'Vitals & Detox za Karibuni' : 'Recent Vitals & Detox' }}
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentVitals as $v)
                            <tr>
                                <td class="py-2.5 px-3">
                                    <div class="flex justify-between font-semibold text-slate-900 gap-2">
                                        <span class="truncate">{{ $v->client?->full_name }}</span>
                                        <span class="font-mono text-[10px] text-slate-400 shrink-0">{{ $v->recorded_at->format('d M H:i') }}</span>
                                    </div>
                                    <div class="font-mono text-[11px] text-slate-600 mt-0.5">
                                        BP {{ $v->bp_systolic ?? '-' }}/{{ $v->bp_diastolic ?? '-' }} &bull; P {{ $v->pulse ?? '-' }} &bull; {{ $v->temp_c ?? '-' }}°C &bull; CIWA {{ $v->withdrawal_score ?? '-' }}
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="p-6 text-center text-slate-400">{{ $sw ? 'Hakuna vitals zilizorekodiwa.' : 'No vitals logged yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Record Nursing Vitals --}}
<div id="recordVitalsDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('recordVitalsDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ $sw ? 'Rekodi Vitals & Kipimo cha Detox' : 'Record Vitals & Detox Score' }}</h2>
            <button type="button" onclick="closeShmsDrawer('recordVitalsDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('clinical.nurse.vitals.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-slate-700">{{ $sw ? 'Mteja *' : 'Client *' }}</label>
                    @if($triageOpdVisits->isNotEmpty())
                        <div class="flex gap-1 text-[11px] font-bold">
                            <button type="button" id="vModeAdmBtn" onclick="setVitalsMode('adm')" class="px-2 py-0.5 rounded bg-[#0F172A] text-white cursor-pointer">{{ $sw ? 'Waliolazwa' : 'Residents' }}</button>
                            <button type="button" id="vModeOpdBtn" onclick="setVitalsMode('opd')" class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer">OPD</button>
                        </div>
                    @endif
                </div>
                <select id="vitalsAdmSelect" name="admission_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    @foreach($activeAdmissions as $adm)
                        <option value="{{ $adm->id }}">{{ $adm->client->client_code }} — {{ $adm->client->full_name }}</option>
                    @endforeach
                </select>
                @if($triageOpdVisits->isNotEmpty())
                    <select id="vitalsOpdSelect" name="opd_consultation_id" disabled class="hidden w-full rounded-lg border border-blue-300 px-3 py-2 bg-blue-50/40">
                        @foreach($triageOpdVisits as $ov)
                            <option value="{{ $ov->id }}">{{ $ov->visit_no }} — {{ $ov->client->full_name }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div><label class="block font-semibold text-slate-700 mb-1">BP Systolic</label><input type="number" name="bp_systolic" min="60" max="260" placeholder="120" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"></div>
                <div><label class="block font-semibold text-slate-700 mb-1">BP Diastolic</label><input type="number" name="bp_diastolic" min="30" max="160" placeholder="80" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"></div>
                <div><label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mapigo (bpm)' : 'Pulse (bpm)' }}</label><input type="number" name="pulse" min="30" max="220" placeholder="76" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"></div>
                <div><label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Joto (°C)' : 'Temp (°C)' }}</label><input type="number" step="0.1" name="temp_c" min="33" max="43" placeholder="36.8" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"></div>
                <div><label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Uzito (kg)' : 'Weight (kg)' }}</label><input type="number" step="0.1" name="weight_kg" min="20" max="250" placeholder="68.5" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"></div>
                <div><label class="block font-semibold text-slate-700 mb-1">CIWA / Detox</label><input type="number" name="withdrawal_score" min="0" max="60" placeholder="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono"></div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Maelezo ya Uchunguzi' : 'Observation Note' }}</label>
                <textarea name="nursing_note" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>

            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('recordVitalsDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
function setVitalsMode(mode) {
    const admSel = document.getElementById('vitalsAdmSelect');
    const opdSel = document.getElementById('vitalsOpdSelect');
    const admBtn = document.getElementById('vModeAdmBtn');
    const opdBtn = document.getElementById('vModeOpdBtn');
    if (!admSel || !opdSel) return;
    const isOpd = mode === 'opd';
    admSel.classList.toggle('hidden', isOpd);
    admSel.disabled = isOpd;
    admSel.required = !isOpd;
    opdSel.classList.toggle('hidden', !isOpd);
    opdSel.disabled = !isOpd;
    opdSel.required = isOpd;
    if (admBtn && opdBtn) {
        admBtn.className = isOpd ? 'px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer' : 'px-2 py-0.5 rounded bg-[#0F172A] text-white cursor-pointer';
        opdBtn.className = isOpd ? 'px-2 py-0.5 rounded bg-[#0D9488] text-white cursor-pointer' : 'px-2 py-0.5 rounded bg-slate-100 text-slate-700 cursor-pointer';
    }
}

function openNurseVitalsFor(admissionId) {
    setVitalsMode('adm');
    const admSel = document.getElementById('vitalsAdmSelect');
    if (admSel && admissionId) admSel.value = admissionId;
    openShmsDrawer('recordVitalsDrawer');
}

(function () {
    const f = document.getElementById('nurse-mar-filter');
    if (f) {
        f.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.nurse-mar-row').forEach(tr => {
                tr.classList.toggle('hidden', !!q && !(tr.dataset.search || '').includes(q));
            });
        });
    }
})();
</script>
@endsection
