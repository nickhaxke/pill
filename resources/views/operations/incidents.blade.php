@extends('layouts.app')

@section('title', __('shms.nav_incidents') . ' — SHMS')

@section('content')
@php
    $locale = app()->getLocale();
    $sw = $locale === 'sw';
    $role = auth()->user()->roleEnum();
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $categoryLabels = collect($incidentCategories ?? [])->mapWithKeys(
        fn ($ic) => [$ic->code => $ic->label($locale)]
    );
    $severityTones = [
        'info' => 'bg-slate-100 text-slate-700',
        'low' => 'bg-sky-50 text-sky-700',
        'medium' => 'bg-amber-50 text-amber-800',
        'critical' => 'bg-red-600 text-white',
    ];
    $severityLabels = [
        'info' => __('shms.severity_info'),
        'low' => __('shms.severity_low'),
        'medium' => __('shms.severity_medium'),
        'critical' => __('shms.severity_critical'),
    ];
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_incidents') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.incidents_subtitle') }}</p>
        </div>
        <button type="button" onclick="openShmsDrawer('newIncidentDrawer')"
                class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold cursor-pointer">
            + {{ __('shms.log_incident') }}
        </button>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.nav_incidents') }}</caption>
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold sticky top-0 z-10">
                    <tr>
                        <th scope="col" class="px-4 py-2.5">{{ __('shms.resident') }}</th>
                        <th scope="col" class="px-3 py-2.5">{{ __('shms.incident') }}</th>
                        <th scope="col" class="px-3 py-2.5">{{ __('shms.severity') }}</th>
                        <th scope="col" class="px-3 py-2.5">{{ __('shms.logged') }}</th>
                        <th scope="col" class="px-4 py-2.5 text-right">{{ __('shms.review') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($incidents as $inc)
                        <tr class="hover:bg-slate-50/70 {{ $inc->severity === 'critical' && !$inc->reviewed_at ? 'bg-red-50/30' : '' }}">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('clients.show', $inc->client_id) }}" class="font-bold text-slate-900 hover:text-[#0D9488]">
                                    {{ $inc->client->displayName() }}
                                </a>
                                <div class="font-mono text-[11px] text-slate-500">{{ $inc->centre?->code }}</div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-900">
                                    {{ $inc->title }}
                                    <span class="text-slate-500 font-normal">({{ $categoryLabels[$inc->category] ?? str_replace('_', ' ', $inc->category) }})</span>
                                </div>
                                <div class="text-slate-600 max-w-md truncate">{{ $inc->description }}</div>
                                @if($inc->action_taken)
                                    <div class="text-[11px] text-teal-700 font-medium">{{ __('shms.action_taken') }}: {{ $inc->action_taken }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded font-mono text-[10.5px] font-bold {{ $severityTones[$inc->severity] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $severityLabels[$inc->severity] ?? strtoupper((string) $inc->severity) }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-[11px] text-slate-500">
                                <div class="font-mono">{{ $inc->occurred_at->format('d M Y H:i') }}</div>
                                <div>{{ $inc->reporter?->name }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                @if($inc->reviewed_at)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10.5px] font-semibold">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        {{ __('shms.reviewed') }}
                                    </span>
                                @elseif(auth()->user()->hasPermission('operations.override'))
                                    <form method="POST" action="{{ route('operations.incidents.review', $inc) }}"
                                          data-confirm="{{ __('shms.confirm_ack_incident_message') }}"
                                          data-confirm-title="{{ __('shms.confirm_ack_incident_title') }}"
                                          data-confirm-label="{{ __('shms.acknowledge') }}"
                                          data-confirm-variant="primary">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 min-h-[32px] rounded bg-[#0F172A] text-white text-[11px] font-semibold cursor-pointer">{{ __('shms.acknowledge') }}</button>
                                    </form>
                                @else
                                    <span class="text-slate-500">{{ __('shms.open') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                <p class="text-xs font-medium">{{ __('shms.no_incidents_yet') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Slide-Over Drawer: Log Incident --}}
<div id="newIncidentDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="newIncidentDrawer-title" aria-hidden="true">
    <div onclick="closeShmsDrawer('newIncidentDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
        <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="newIncidentDrawer-title" class="text-sm font-bold text-slate-900">+ {{ __('shms.log_incident') }}</h2>
            <button type="button" onclick="closeShmsDrawer('newIncidentDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
        </div>
        <form method="POST" action="{{ route('operations.incidents.store') }}" enctype="multipart/form-data" class="flex-1 flex flex-col min-h-0 text-xs">
            @csrf
            <div class="flex-1 overflow-y-auto p-5 space-y-3">
                @include('clients.partials.form-errors')
                <div>
                    <label for="incAdmission" class="block font-semibold text-slate-700 mb-1">{{ __('shms.resident') }} *</label>
                    <select id="incAdmission" name="admission_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] bg-white">
                        @foreach($admissions as $adm)
                            <option value="{{ $adm->id }}">{{ $adm->client->client_code }} — {{ $adm->client->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="incCategory" class="block font-semibold text-slate-700 mb-1">{{ __('shms.category') }}</label>
                        <select id="incCategory" name="category" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                            @foreach($incidentCategories as $ic)
                                <option value="{{ $ic->code }}">{{ $ic->label($locale) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="incSeverity" class="block font-semibold text-slate-700 mb-1">{{ __('shms.severity') }}</label>
                        <select id="incSeverity" name="severity" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] bg-white">
                            <option value="info">{{ __('shms.severity_info') }}</option>
                            <option value="low">{{ __('shms.severity_low') }}</option>
                            <option value="medium">{{ __('shms.severity_medium') }}</option>
                            <option value="critical">{{ __('shms.severity_critical') }} ({{ __('shms.alert_hq') }})</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="incTitle" class="block font-semibold text-slate-700 mb-1">{{ __('shms.incident_title') }} *</label>
                    <input id="incTitle" type="text" name="title" required placeholder="{{ __('shms.incident_title') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                </div>
                <div>
                    <label for="incDescription" class="block font-semibold text-slate-700 mb-1">{{ __('shms.details') }} *</label>
                    <textarea id="incDescription" name="description" rows="3" required placeholder="{{ __('shms.details') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div>
                    <label for="incAction" class="block font-semibold text-slate-700 mb-1">{{ __('shms.immediate_action') }}</label>
                    <input id="incAction" type="text" name="action_taken" placeholder="{{ __('shms.immediate_action') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px]">
                </div>
                <div>
                    <label for="incPhoto" class="block font-semibold text-slate-700 mb-1">{{ __('shms.photo_optional') }}</label>
                    <input id="incPhoto" type="file" name="photo" accept="image/*" class="w-full rounded-lg border border-slate-300 p-1.5 bg-slate-50">
                </div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                    <div>
                        <label for="incDamageFee" class="block font-semibold text-slate-700 mb-1">{{ __('shms.damage_fee_optional') }}</label>
                        <input id="incDamageFee" type="number" name="damage_fee_amount" min="0" step="1000" placeholder="TZS" class="w-full rounded border border-slate-300 px-2.5 py-1.5 min-h-[36px] font-mono bg-white">
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="create_maintenance_ticket" value="1" class="rounded accent-[#0D9488]"> {{ __('shms.create_maintenance_ticket') }}</label>
                </div>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="share_with_parent" value="1" class="rounded accent-[#0D9488]"> {{ __('shms.parent_safe') }}</label>
                    <label class="flex items-center gap-1.5 font-bold text-red-700 cursor-pointer"><input type="checkbox" name="notify_hq" value="1" class="rounded accent-[#D97706]"> {{ __('shms.alert_hq') }}</label>
                </div>
            </div>
            <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                <button type="button" onclick="closeShmsDrawer('newIncidentDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] text-white font-semibold cursor-pointer">{{ __('shms.save_incident') }}</button>
            </div>
        </form>
    </div>
</div>

@if($errors->any())
    <script>document.addEventListener('DOMContentLoaded', () => { if (typeof openShmsDrawer === 'function') openShmsDrawer('newIncidentDrawer'); });</script>
@endif
@endsection
