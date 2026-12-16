@extends('layouts.app')

@section('title', __('shms.nav_incidents') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $role = auth()->user()->roleEnum();
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_incidents') }}</h1>
        <button type="button" onclick="openShmsDrawer('newIncidentDrawer')"
                class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
            + {{ __('shms.log_incident') }}
        </button>
    </div>

    {{-- Full-Width Clean Incidents Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                    <tr>
                        <th class="px-4 py-2.5">{{ $sw ? 'Mteja' : 'Resident' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Tukio' : 'Incident' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Ukubwa' : 'Severity' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Muda & Aliyerekodi' : 'Logged' }}</th>
                        <th class="px-4 py-2.5 text-right">{{ $sw ? 'Hali' : 'Review' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($incidents as $inc)
                        <tr class="hover:bg-slate-50/70 {{ $inc->severity === 'critical' && !$inc->reviewed_at ? 'bg-red-50/30' : '' }}">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('clients.show', $inc->client_id) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">
                                    {{ $inc->client->displayName() }}
                                </a>
                                <div class="font-mono text-[11px] text-slate-400">{{ $inc->centre?->code }}</div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-900">{{ $inc->title }} <span class="text-slate-400 font-normal">({{ $inc->category }})</span></div>
                                <div class="text-slate-600 max-w-md truncate">{{ $inc->description }}</div>
                                @if($inc->action_taken)
                                    <div class="text-[11px] text-teal-700 font-medium">Action: {{ $inc->action_taken }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded font-mono text-[10.5px] font-bold {{ $inc->severity === 'critical' ? 'bg-red-600 text-white' : ($inc->category === 'milestone' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800') }}">
                                    {{ strtoupper($inc->severity) }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-[11px] text-slate-500">
                                <div class="font-mono">{{ $inc->occurred_at->format('d M H:i') }}</div>
                                <div>{{ $inc->reporter?->name }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                @if($inc->reviewed_at)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10.5px] font-semibold">Reviewed ✓</span>
                                @elseif($role->canOverrideDailyLock())
                                    <form method="POST" action="{{ route('operations.incidents.review', $inc) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-[#0F172A] text-white text-[11px] font-semibold cursor-pointer">Acknowledge</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">Open</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">{{ __('shms.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Log Incident --}}
<div id="newIncidentDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
    <div onclick="closeShmsDrawer('newIncidentDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">+ {{ __('shms.log_incident') }}</h2>
            <button type="button" onclick="closeShmsDrawer('newIncidentDrawer')" class="text-xs font-semibold text-slate-500 cursor-pointer">&#10005;</button>
        </div>
        <form method="POST" action="{{ route('operations.incidents.store') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Mteja *' : 'Resident *' }}</label>
                <select name="admission_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    @foreach($admissions as $adm)
                        <option value="{{ $adm->id }}">{{ $adm->client->client_code }} — {{ $adm->client->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Category</label>
                    <select name="category" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        @foreach($incidentCategories as $ic)
                            <option value="{{ $ic->code }}">{{ $ic->label($locale) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Severity</label>
                    <select name="severity" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 bg-white">
                        <option value="info">Info</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="critical">Critical (Alert HQ)</option>
                    </select>
                </div>
            </div>
            <input type="text" name="title" required placeholder="Headline *" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <textarea name="description" rows="3" required placeholder="Details *" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            <input type="text" name="action_taken" placeholder="Immediate action taken" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 p-1.5 bg-slate-50">
            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                <input type="number" name="damage_fee_amount" min="0" step="1000" placeholder="Damage Fee (TZS - optional)" class="w-full rounded border border-slate-300 px-2.5 py-1.5 font-mono bg-white">
                <label class="flex items-center gap-2"><input type="checkbox" name="create_maintenance_ticket" value="1" class="rounded"> Create Maintenance Ticket</label>
            </div>
            <div class="flex gap-4">
                <label class="flex items-center gap-1.5"><input type="checkbox" name="share_with_parent" value="1" class="rounded"> Parent Safe</label>
                <label class="flex items-center gap-1.5 font-bold text-red-700"><input type="checkbox" name="notify_hq" value="1" class="rounded"> Alert HQ</label>
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newIncidentDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">Save Incident</button>
            </div>
        </form>
    </div>
</div>
@endsection
