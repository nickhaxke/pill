@extends('layouts.app')

@section('title', __('shms.nav_visitors') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $role = auth()->user()->roleEnum();
    $canOverrideProbation = $role->canOverrideDailyLock();
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_visitors') }}</h1>
            <div class="inline-flex rounded-lg bg-white border border-slate-200 p-0.5 text-xs font-semibold">
                @foreach([
                    'all' => $sw ? 'Zote' : 'All',
                    'visitor' => $sw ? 'Wageni' : 'Visitors',
                    'home_pass' => $sw ? 'Ruhusa' : 'Home Passes',
                ] as $tKey => $tLbl)
                    <a href="{{ route('operations.visitors', ['type' => $tKey, 'centre_id' => $centreId]) }}"
                       class="px-2.5 py-1 rounded-md transition {{ $filterType === $tKey ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $tLbl }}
                    </a>
                @endforeach
            </div>
        </div>

        <button type="button" onclick="openShmsDrawer('logVisitorPassDrawer')"
                class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
            + {{ $sw ? 'Rekodi Mgeni / Ruhusa' : 'Log Visitor / Pass' }}
        </button>
    </div>

    {{-- Dense Visitors & Home Passes Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                    <tr>
                        <th class="px-4 py-2.5">{{ $sw ? 'Mteja' : 'Resident' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Aina' : 'Type' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Mgeni / Msindikizaji' : 'Visitor / Escort' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Ukaguzi & Vitu' : 'Items & Contraband' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Muda' : 'Time' }}</th>
                        <th class="px-4 py-2.5 text-right">{{ $sw ? 'Hali' : 'Status' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($visits as $vp)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('clients.show', $vp->client_id) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">
                                    {{ $vp->client->displayName() }}
                                </a>
                                <div class="font-mono text-[11px] text-slate-500">
                                    {{ $vp->centre?->code }}
                                    @if($vp->admission?->isInProbation())
                                        &bull; <span class="text-amber-700 font-semibold">Probation {{ $vp->admission->stayDayCount() }}/90d</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded text-[10.5px] font-bold uppercase {{ $vp->entry_type === 'home_pass' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700' }}">
                                    {{ str_replace('_', ' ', $vp->entry_type) }}
                                </span>
                                @if($vp->is_overnight)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">OVERNIGHT</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-800">{{ $vp->visitor_or_escort_name }} <span class="text-slate-400 font-normal">({{ $vp->relationship }})</span></div>
                                @if($vp->phone)<div class="font-mono text-[11px] text-slate-500">{{ $vp->phone }}</div>@endif
                            </td>
                            <td class="px-3 py-2.5">
                                <div>{{ $vp->items_brought ?: 'None' }}</div>
                                @if($vp->contraband_cleared)
                                    <span class="text-[10.5px] text-emerald-700 font-semibold">&#10003; Contraband Cleared</span>
                                @endif
                                @if($vp->override_reason)
                                    <div class="text-[10.5px] text-amber-700 truncate max-w-[180px]">Approval: {{ $vp->override_reason }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 font-mono text-[11px] text-slate-500">
                                <div>In: {{ $vp->started_at?->format('d M H:i') }}</div>
                                @if($vp->ended_at)
                                    <div class="text-emerald-700">Out: {{ $vp->ended_at->format('d M H:i') }}</div>
                                @elseif($vp->expected_return_at)
                                    <div class="text-amber-700">Due: {{ $vp->expected_return_at->format('d M H:i') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                @if($vp->status === 'active')
                                    <form method="POST" action="{{ route('operations.visitors.complete', $vp) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer">
                                            {{ $vp->entry_type === 'home_pass' ? 'Mark Returned' : 'Check Out' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10.5px] font-semibold">CLOSED</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Log Visitor or Home Pass --}}
<div id="logVisitorPassDrawer" data-shms-drawer class="fixed inset-0 z-50 {{ $errors->any() ? '' : 'hidden' }} no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('logVisitorPassDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">+ {{ $sw ? 'Rekodi Mgeni / Ruhusa' : 'Log Visitor or Home Pass' }}</h2>
            <button type="button" onclick="closeShmsDrawer('logVisitorPassDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('operations.visitors.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mteja *' : 'Resident *' }}</label>
                <select name="admission_id" id="visitorAdmSelect" onchange="checkProbationResident(this)" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    @foreach($admissions as $adm)
                        <option value="{{ $adm->id }}" data-probation="{{ $adm->isInProbation() ? '1' : '0' }}" data-day="{{ $adm->stayDayCount() }}">
                            {{ $adm->client->client_code }} — {{ $adm->client->displayName() }} ({{ $adm->isInProbation() ? 'Probation '.$adm->stayDayCount().'/90d' : 'Day '.$adm->stayDayCount() }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="probationRuleNotice" class="hidden p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 space-y-1">
                <div class="font-bold">&#9888; 90-Day Probation Restriction Active</div>
                <div class="text-[11px]">Visits and off-premise passes require House Manager pre-approval; overnight passes require explicit override reason.</div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Entry Type *</label>
                    <select name="entry_type" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white font-semibold">
                        <option value="visitor">On-Premise Visitor</option>
                        <option value="home_pass">Off-Premise Pass</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Relation *</label>
                    <input type="text" name="relationship" required placeholder="Mother / Sponsor" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Visitor / Escort Name *</label>
                    <input type="text" name="visitor_or_escort_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Mobile</label>
                    <input type="text" name="phone" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Items Brought / Pass Destination</label>
                <input type="text" name="items_brought" placeholder="Clothes, soap / Clinic escort" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Expected Return (For Home Pass)</label>
                <input type="datetime-local" name="expected_return_at" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
            </div>

            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2 font-semibold text-emerald-800 cursor-pointer">
                    <input type="checkbox" name="contraband_cleared" value="1" checked class="rounded text-emerald-600">
                    <span>Contraband &amp; Substance Inspection Cleared</span>
                </label>

                <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_overnight" value="1" class="rounded text-amber-600">
                    <span>Overnight Off-Premise Pass</span>
                </label>

                @if($canOverrideProbation)
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
                        <label class="flex items-center gap-2 font-semibold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="probation_override_approved" value="1" class="rounded text-[#0D9488]">
                            <span>House Manager Probation Approval</span>
                        </label>
                        <input type="text" name="override_reason" placeholder="Approval / override reason (mandatory for 90d overnight)" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                @endif
            </div>

            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('logVisitorPassDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save Entry</button>
            </div>
        </form>
    </div>
</div>

<script>
function checkProbationResident(select) {
    const opt = select?.options[select.selectedIndex];
    const notice = document.getElementById('probationRuleNotice');
    if (notice && opt) {
        notice.classList.toggle('hidden', opt.dataset.probation !== '1');
    }
}
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('visitorAdmSelect');
    if (sel) checkProbationResident(sel);
});
</script>
@endsection
