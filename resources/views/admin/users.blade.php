@extends('layouts.app')

@section('title', __('shms.nav_users') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canEdit = auth()->user()->roleEnum()->canEditStaffAndRoles();
    $tierFilter = request('tier', 'all');
    $filteredStaff = $tierFilter === 'all'
        ? $staff
        : $staff->filter(fn ($u) => $u->roleEnum()->tierGroup() === $tierFilter);
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_users') }}</h1>
            <div class="inline-flex rounded-lg bg-white border border-slate-200 p-0.5 text-xs font-semibold">
                @foreach([
                    'all' => $sw ? 'Wote' : 'All',
                    'hq' => __('shms.tier_hq'),
                    'clinical' => __('shms.tier_clinical'),
                    'ops' => __('shms.tier_ops'),
                ] as $tKey => $tLabel)
                    <a href="{{ route('admin.users', ['tier' => $tKey]) }}"
                       class="px-2.5 py-1 rounded-md transition {{ $tierFilter === $tKey ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $tLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        @if($canEdit)
            <button type="button" onclick="openShmsDrawer('addStaffDrawer')"
                    class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold transition cursor-pointer">
                {{ __('shms.add_staff') }}
            </button>
        @endif
    </div>

    {{-- Clean Full-Width Staff Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                    <tr>
                        <th class="px-4 py-2.5">{{ $sw ? 'Mtumishi' : 'Staff' }}</th>
                        <th class="px-4 py-2.5">{{ $sw ? 'Jukumu' : 'Role' }}</th>
                        <th class="px-4 py-2.5">{{ $sw ? 'Upeo' : 'Scope' }}</th>
                        <th class="px-4 py-2.5">{{ $sw ? 'Vituo & Hali' : 'Centres & Status' }}</th>
                        @if($canEdit)
                            <th class="px-4 py-2.5 text-right">{{ $sw ? 'Hatua' : 'Actions' }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($filteredStaff as $s)
                        <tr class="hover:bg-slate-50/70 {{ $s->is_active ? '' : 'bg-red-50/30 opacity-75' }}">
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-900 flex items-center gap-1.5">
                                    <span>{{ $s->name }}</span>
                                    @if(! $s->is_active)
                                        <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-bold">{{ $sw ? 'ZIMA' : 'OFF' }}</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $s->email }}</div>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-[#0F766E]">
                                {{ $s->roleLabel(app()->getLocale()) }}
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10.5px] uppercase">{{ $s->scope_mode }}</span>
                            </td>
                            <td class="px-4 py-2.5">
                                @if($canEdit)
                                    <form id="staffCentresForm-{{ $s->id }}" method="POST" action="{{ route('admin.users.centres', $s) }}" class="flex flex-wrap items-center gap-1">
                                        @csrf
                                        @if($s->isGlobalRole())
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium whitespace-nowrap">{{ __('shms.all_centres') }}</span>
                                        @else
                                            @foreach($centres as $c)
                                                <label class="inline-flex items-center gap-1 bg-slate-50 border border-slate-200 px-1.5 py-1 rounded cursor-pointer hover:border-teal-300 whitespace-nowrap">
                                                    <input type="checkbox" name="centre_ids[]" value="{{ $c->id }}" class="w-3.5 h-3.5 rounded border-slate-300 accent-[#0D9488]" @checked($s->centres->contains('id', $c->id))>
                                                    <span class="font-mono text-[10.5px] leading-none">{{ $c->code }}</span>
                                                </label>
                                            @endforeach
                                        @endif

                                        @if($s->id !== auth()->id())
                                            <input type="hidden" name="is_active" value="0">
                                            <label class="inline-flex items-center gap-1 px-1.5 py-1 rounded text-slate-700 font-medium cursor-pointer whitespace-nowrap">
                                                <input type="checkbox" name="is_active" value="1" class="w-3.5 h-3.5 rounded border-slate-300 accent-[#0D9488]" @checked($s->is_active)>
                                                <span>{{ $sw ? 'Hai' : 'Active' }}</span>
                                            </label>
                                        @endif
                                    </form>
                                @else
                                    {{ $s->isGlobalRole() ? __('shms.all_centres') : $s->centres->pluck('code')->implode(', ') }}
                                @endif
                            </td>
                            @if($canEdit)
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="submit" form="staffCentresForm-{{ $s->id }}" class="px-2 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer whitespace-nowrap">
                                            {{ $sw ? 'Hifadhi' : 'Save' }}
                                        </button>
                                        <button type="button" onclick="openShmsDrawer('editStaffDrawer-{{ $s->id }}')"
                                                class="px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer whitespace-nowrap">
                                            {{ $sw ? 'Hariri' : 'Edit' }}
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canEdit)
    {{-- Slide-Over Drawer: Add New Staff --}}
    <div id="addStaffDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
        <div onclick="closeShmsDrawer('addStaffDrawer')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ __('shms.add_staff') }}</h2>
                <button type="button" onclick="closeShmsDrawer('addStaffDrawer')" class="w-7 h-7 rounded-lg text-slate-500 hover:bg-slate-100 text-sm font-semibold cursor-pointer" aria-label="Close">&#10005;</button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina Kamili *' : 'Full Name *' }}</label>
                    <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.email_or_phone') }} *</label>
                    <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Simu' : 'Phone' }}</label>
                    <input type="text" name="phone" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('shms.password') }} *</label>
                    <input type="password" name="password" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jukumu' : 'Role' }}</label>
                        <select name="role_key" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-semibold bg-white">
                            @foreach($roles as $r)
                                <option value="{{ $r->value }}">{{ $r->label(app()->getLocale()) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Lugha' : 'Language' }}</label>
                        <select name="preferred_lang" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-semibold bg-white">
                            <option value="en">English (EN)</option>
                            <option value="sw">Kiswahili (SW)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <div class="font-semibold text-slate-700 mb-1.5">{{ $sw ? 'Vituo' : 'Assigned Centres' }}</div>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach($centres as $c)
                            <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="centre_ids[]" value="{{ $c->id }}" class="rounded border-slate-300">
                                <span class="truncate">{{ $c->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="pt-3 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('addStaffDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ $sw ? 'Hifadhi' : 'Create Account' }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Slide-Over Drawers: Edit Individual Staff --}}
    @foreach($filteredStaff as $s)
        <div id="editStaffDrawer-{{ $s->id }}" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true">
            <div onclick="closeShmsDrawer('editStaffDrawer-{{ $s->id }}')" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $s->name }}</h2>
                    <button type="button" onclick="closeShmsDrawer('editStaffDrawer-{{ $s->id }}')" class="w-7 h-7 rounded-lg text-slate-500 hover:bg-slate-100 text-sm font-semibold cursor-pointer" aria-label="Close">&#10005;</button>
                </div>
                <form method="POST" action="{{ route('admin.users.update', $s) }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jina Kamili' : 'Full Name' }}</label>
                        <input type="text" name="name" value="{{ $s->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Simu' : 'Phone' }}</label>
                        <input type="text" name="phone" value="{{ $s->phone }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Jukumu' : 'Role' }}</label>
                            <select name="role_key" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-semibold bg-white">
                                @foreach($roles as $r)
                                    <option value="{{ $r->value }}" @selected($s->roleEnum() === $r)>{{ $r->label(app()->getLocale()) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Lugha' : 'Language' }}</label>
                            <select name="preferred_lang" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-semibold bg-white">
                                <option value="en" @selected($s->preferred_lang === 'en')>English (EN)</option>
                                <option value="sw" @selected($s->preferred_lang === 'sw')>Kiswahili (SW)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Badili Nenosiri (hiari)' : 'Reset Password (optional)' }}</label>
                        <input type="password" name="password" minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('editStaffDrawer-{{ $s->id }}')" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ $sw ? 'Sasisha' : 'Save Changes' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection
