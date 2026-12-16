@extends('layouts.app')

@section('title', __('shms.nav_audit') . ' — SHMS')

@section('content')
@php $sw = app()->getLocale() === 'sw'; @endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#0B1F3A]">{{ __('shms.nav_audit') }}</h1>
        </div>
        <form method="GET" action="{{ route('admin.audit') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="{{ $sw ? 'Tafuta mtumishi, kitendo, sababu...' : 'Search user, action, reason...' }}"
                   class="rounded-lg border border-slate-300 px-3 py-1.5 w-52 bg-white">
            <select name="action" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                <option value="">{{ $sw ? 'Moduli Zote' : 'All Modules' }}</option>
                @foreach(($actionPrefixes ?? []) as $pref)
                    <option value="{{ $pref }}" @selected(($actionFilter ?? '') === $pref)>{{ strtoupper($pref) }}</option>
                @endforeach
            </select>
            <select name="centre_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                <option value="">{{ $sw ? 'Vituo Vyote' : 'All Centres' }}</option>
                <option value="global" @selected(($centreFilter ?? '') === 'global')>GLOBAL / HQ</option>
                @foreach(($centres ?? []) as $c)
                    <option value="{{ $c->id }}" @selected((string) ($centreFilter ?? '') === (string) $c->id)>{{ $c->code }} — {{ $c->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0B1F3A] text-white font-semibold cursor-pointer">{{ $sw ? 'Chuja' : 'Filter' }}</button>
            @if(!empty($q) || !empty($actionFilter) || !empty($centreFilter))
                <a href="{{ route('admin.audit') }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-600 font-semibold">{{ $sw ? 'Futa' : 'Reset' }}</a>
            @endif
        </form>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ $sw ? 'Muda' : 'Timestamp' }}</th>
                    <th class="px-4 py-3">{{ $sw ? 'Mtumiaji / Cheo' : 'User / Role' }}</th>
                    <th class="px-4 py-3">{{ $sw ? 'Kituo' : 'Centre' }}</th>
                    <th class="px-4 py-3">{{ $sw ? 'Kitendo' : 'Action' }}</th>
                    <th class="px-4 py-3">{{ $sw ? 'Sababu / Maelezo' : 'Reason / Details' }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($logs as $log)
                <tr>
                    <td class="px-4 py-3 font-mono text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td class="px-4 py-3">
                        <div class="font-bold text-[#0B1F3A]">{{ $log->user?->name ?? 'System' }}</div>
                        <div class="font-mono text-[10px] text-slate-400">{{ $log->role_key }}</div>
                    </td>
                    <td class="px-4 py-3">{{ $log->centre?->code ?? 'GLOBAL' }}</td>
                    <td class="px-4 py-3 font-mono font-semibold text-[#0F766E]">{{ $log->action }}</td>
                    <td class="px-4 py-3 text-slate-600">
                        @if($log->reason)<div class="font-semibold text-amber-800">Reason: {{ $log->reason }}</div>@endif
                        @if($log->new_values)<div class="font-mono text-[11px] text-slate-500">{{ json_encode($log->new_values) }}</div>@endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
