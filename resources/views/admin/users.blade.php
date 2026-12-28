@extends('layouts.app')

@section('title', __('shms.nav_users') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $canEdit = auth()->user()->hasPermission('settings.users');
    $tierByRoleKey = [
        'top_director' => 'hq',
        'manager' => 'hq',
        'program_manager' => 'hq',
        'assistant_manager' => 'hq',
        'accountant' => 'hq',
        'head_supervisor' => 'centre',
        'assistant_supervisor' => 'centre',
        'cook' => 'centre',
        'doctor' => 'clinical',
        'nurse' => 'clinical',
        'psychologist' => 'clinical',
        'counsellor' => 'clinical',
    ];
    $roleStr = static fn ($u): string => $u->role_key instanceof \BackedEnum ? (string) $u->role_key->value : (string) $u->role_key;
    $tierFilter = request('tier', 'all');
    $filteredStaff = $tierFilter === 'all'
        ? $staff
        : $staff->filter(fn ($u) => ($tierByRoleKey[$roleStr($u)] ?? 'centre') === $tierFilter);
    $closeIcon = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>';
    $roleDescriptions = [
        'top_director' => __('shms.role_desc_top_director'),
        'manager' => __('shms.role_desc_manager'),
        'program_manager' => __('shms.role_desc_program_manager'),
        'assistant_manager' => __('shms.role_desc_assistant_manager'),
        'accountant' => __('shms.role_desc_accountant'),
        'head_supervisor' => __('shms.role_desc_head_supervisor'),
        'assistant_supervisor' => __('shms.role_desc_assistant_supervisor'),
        'cook' => __('shms.role_desc_cook'),
        'doctor' => __('shms.role_desc_doctor'),
        'nurse' => __('shms.role_desc_nurse'),
        'psychologist' => __('shms.role_desc_psychologist'),
        'counsellor' => __('shms.role_desc_counsellor'),
    ];
    $roleMeta = [];
    foreach ($roles as $r) {
        $roleMeta[$r->value] = [
            'scope' => $r->scopeMode(),
            'desc' => $roleDescriptions[$r->value] ?? '',
        ];
    }
@endphp

<div class="space-y-4">
    {{-- Compact Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">{{ __('shms.nav_users') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('shms.staff_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.audit', ['action' => 'user']) }}" class="px-3 py-1.5 min-h-[36px] inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                {{ __('shms.staff_audit_link') }}
            </a>
            @if($canEdit)
                <button type="button" onclick="openShmsDrawer('addStaffDrawer')"
                        class="px-3.5 py-1.5 min-h-[36px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-semibold transition cursor-pointer">
                    {{ __('shms.add_staff') }}
                </button>
            @endif
        </div>
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-red-50 border border-red-300 text-xs text-red-800">
            <div class="font-bold mb-1">{{ __('shms.validation_summary') }}</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filters --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="inline-flex rounded-lg bg-white border border-slate-200 p-0.5 text-xs font-semibold">
            @foreach([
                'all' => __('shms.all'),
                'hq' => __('shms.tier_hq'),
                'clinical' => __('shms.tier_clinical'),
                'ops' => __('shms.tier_ops'),
            ] as $tKey => $tLabel)
                <a href="{{ route('admin.users', ['tier' => $tKey]) }}" aria-current="{{ $tierFilter === $tKey ? 'page' : 'false' }}"
                   class="px-2.5 py-1.5 min-h-[36px] inline-flex items-center rounded-md transition {{ $tierFilter === $tKey ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ $tLabel }}
                </a>
            @endforeach
        </div>
        <div>
            <label for="staffSearch" class="sr-only">{{ __('shms.search_staff') }}</label>
            <input id="staffSearch" type="search" placeholder="{{ __('shms.search_staff') }}"
                   class="rounded-lg border border-slate-300 px-3 py-1.5 min-h-[36px] text-xs w-52 bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
        </div>
    </div>

    {{-- Clean Full-Width Staff Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <caption class="sr-only">{{ __('shms.nav_users') }}</caption>
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold sticky top-0 z-10">
                    <tr>
                        <th scope="col" class="px-4 py-2.5">{{ __('shms.staff') }}</th>
                        <th scope="col" class="px-4 py-2.5">{{ __('shms.role') }}</th>
                        <th scope="col" class="px-4 py-2.5">{{ __('shms.scope') }}</th>
                        <th scope="col" class="px-4 py-2.5">{{ __('shms.centres_status') }}</th>
                        @if($canEdit)
                            <th scope="col" class="px-4 py-2.5 text-right">{{ __('shms.actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="staffTableBody">
                    @forelse($filteredStaff as $s)
                        @php $sRoleKey = $roleStr($s); $meta = $roleMeta[$sRoleKey] ?? ['scope' => $s->scope_mode, 'desc' => '']; @endphp
                        <tr class="hover:bg-slate-50/70 {{ $s->is_active ? '' : 'bg-red-50/30 opacity-75' }}"
                            data-staff-search="{{ strtolower($s->name . ' ' . $s->email . ' ' . $s->roleLabel(app()->getLocale())) }}">
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-900 flex items-center gap-1.5">
                                    <span>{{ $s->name }}</span>
                                    @if(! $s->is_active)
                                        <span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 text-[10px] font-bold">{{ __('shms.inactive') }}</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] text-slate-500">{{ $s->email }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-[#0F766E]">{{ $s->roleLabel(app()->getLocale()) }}</div>
                                <div class="text-[11px] text-slate-500 max-w-xs">{{ $meta['desc'] }}</div>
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
                                            @forelse($centres as $c)
                                                <label class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 px-2 py-1.5 rounded cursor-pointer hover:border-teal-300 whitespace-nowrap min-h-[32px]">
                                                    <input type="checkbox" name="centre_ids[]" value="{{ $c->id }}" class="w-3.5 h-3.5 rounded border-slate-300 accent-[#0D9488]" @checked($s->centres->contains('id', $c->id))>
                                                    <span class="font-mono text-[10.5px] leading-none">{{ $c->code }}</span>
                                                </label>
                                            @empty
                                                <span class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 px-2 py-1 rounded whitespace-nowrap">
                                                    {{ $sw ? 'Hakuna vituo bado' : 'No centres yet' }} &mdash;
                                                    <a href="{{ route('settings.center.show', 'centres') }}" class="underline font-bold">{{ $sw ? 'Tengeneza Kituo' : 'Create Centre' }}</a>
                                                </span>
                                            @endforelse
                                        @endif

                                        @if($s->id !== auth()->id())
                                            <input type="hidden" name="is_active" value="0">
                                            <label class="inline-flex items-center gap-1.5 px-2 py-1.5 min-h-[32px] rounded text-slate-700 font-medium cursor-pointer whitespace-nowrap">
                                                <input type="checkbox" name="is_active" value="1" class="w-3.5 h-3.5 rounded border-slate-300 accent-[#0D9488]" @checked($s->is_active)>
                                                <span>{{ __('shms.active') }}</span>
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
                                        <button type="submit" form="staffCentresForm-{{ $s->id }}" class="px-2.5 py-1.5 min-h-[32px] rounded-md bg-slate-900 hover:bg-slate-800 text-white font-semibold cursor-pointer whitespace-nowrap">
                                            {{ __('shms.save') }}
                                        </button>
                                        @php
                                            $staffPayload = [
                                                'id' => $s->id,
                                                'name' => $s->name,
                                                'email' => $s->email,
                                                'phone' => $s->phone ?? '',
                                                'role_key' => $roleStr($s),
                                                'preferred_lang' => $s->preferred_lang ?? 'en',
                                                'update_url' => route('admin.users.update', $s),
                                            ];
                                        @endphp
                                        <button type="button" onclick='openEditStaffModal(@json($staffPayload))'
                                                class="px-2.5 py-1.5 min-h-[32px] rounded-md border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer whitespace-nowrap">
                                            {{ __('shms.edit') }}
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canEdit ? 5 : 4 }}" class="px-4 py-10 text-center text-slate-500">
                                <p class="text-xs font-medium">{{ __('shms.no_staff_match') }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p id="staffSearchEmpty" class="hidden px-4 py-6 text-center text-xs text-slate-500">{{ __('shms.no_staff_match') }}</p>
    </div>
</div>

@if($canEdit)
    {{-- Slide-Over Drawer: Add New Staff --}}
    <div id="addStaffDrawer" data-shms-drawer class="fixed inset-0 z-[60] hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addStaffDrawer-title" aria-hidden="true">
        <div onclick="closeShmsDrawer('addStaffDrawer')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
            <div class="shrink-0 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 id="addStaffDrawer-title" class="text-sm font-bold text-slate-900">{{ __('shms.add_staff') }}</h2>
                <button type="button" onclick="closeShmsDrawer('addStaffDrawer')" class="w-9 h-9 -mr-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">{!! $closeIcon !!}</button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}" class="flex-1 flex flex-col min-h-0 text-xs">
                @csrf
                <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                    <div>
                        <label for="addStaffName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.full_name') }} *</label>
                        <input id="addStaffName" type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-sm">
                    </div>
                    <div>
                        <label for="addStaffEmail" class="block font-semibold text-slate-700 mb-1">{{ __('shms.email_or_phone') }} *</label>
                        <input id="addStaffEmail" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-sm">
                    </div>
                    <div>
                        <label for="addStaffPhone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.phone') }}</label>
                        <input id="addStaffPhone" type="text" name="phone" value="{{ old('phone') }}" placeholder="+255..." class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-sm font-mono">
                    </div>
                    <div class="grid grid-cols-1 gap-2">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="addStaffPassword" class="font-semibold text-slate-700">{{ __('shms.password') }} *</label>
                                <button type="button" onclick="generateStaffPassword('addStaffPassword', 'addStaffPasswordConfirm')" class="text-[11px] font-semibold text-[#0D9488] hover:underline cursor-pointer">{{ __('shms.generate_password') }}</button>
                            </div>
                            <div class="relative">
                                <input id="addStaffPassword" type="password" name="password" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-sm pr-16">
                                <button type="button" onclick="togglePasswordField('addStaffPassword', this)" class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">{{ __('shms.show_password') }}</button>
                            </div>
                        </div>
                        <div>
                            <label for="addStaffPasswordConfirm" class="block font-semibold text-slate-700 mb-1">{{ __('shms.confirm_password') }} *</label>
                            <input id="addStaffPasswordConfirm" type="password" name="password_confirmation" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-sm">
                            <p id="addStaffPasswordMismatch" class="hidden text-[11px] text-red-700 font-semibold mt-1">{{ __('shms.password_mismatch') }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="addStaffRole" class="block font-semibold text-slate-700 mb-1">{{ __('shms.role') }}</label>
                            <select id="addStaffRole" name="role_key" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] text-xs font-semibold bg-white">
                                @foreach($roles as $r)
                                    <option value="{{ $r->value }}" @selected(old('role_key') === $r->value)>{{ $r->label(app()->getLocale()) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="addStaffLang" class="block font-semibold text-slate-700 mb-1">{{ __('shms.language') }}</label>
                            <select id="addStaffLang" name="preferred_lang" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] text-xs font-semibold bg-white">
                                <option value="en" @selected(old('preferred_lang') === 'en')>{{ __('shms.lang_english_option') }}</option>
                                <option value="sw" @selected(old('preferred_lang') === 'sw')>{{ __('shms.lang_kiswahili_option') }}</option>
                            </select>
                        </div>
                    </div>
                    <p id="addStaffRoleDesc" class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-600"></p>
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-semibold text-slate-700">{{ __('shms.assigned_centres') }}</label>
                            <span id="addStaffCentreHint" class="text-[11px] text-slate-500"></span>
                        </div>
                        <div class="grid grid-cols-2 gap-2" id="addStaffCentres">
                            @foreach($centres as $c)
                                <label class="flex items-center gap-2 p-2 min-h-[36px] rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
                                    <input type="checkbox" name="centre_ids[]" value="{{ $c->id }}" class="rounded border-slate-300 accent-[#0D9488]">
                                    <span class="truncate">{{ $c->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                    <button type="button" onclick="closeShmsDrawer('addStaffDrawer')" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.create_account') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Single Reusable Centered Pop-Up Modal: Edit Staff (eliminates per-row drawer bloat!) --}}
    <div id="editStaffModal" class="fixed inset-0 z-[60] hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="editStaffModalTitle">
        <div onclick="closeEditStaffModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
        <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="shrink-0 px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between">
                <h2 id="editStaffModalTitle" class="text-sm font-bold">Edit Staff</h2>
                <button type="button" onclick="closeEditStaffModal()" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 cursor-pointer flex items-center justify-center" aria-label="{{ __('shms.close') }}">&times;</button>
            </div>
            <form id="editStaffForm" method="POST" action="" class="flex-1 flex flex-col min-h-0 text-xs">
                @csrf
                @method('PUT')
                <div class="flex-1 overflow-y-auto p-5 space-y-3.5">
                    <div>
                        <label for="editStaffName" class="block font-semibold text-slate-700 mb-1">{{ __('shms.full_name') }}</label>
                        <input id="editStaffName" type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="editStaffEmail" class="block font-semibold text-slate-700 mb-1">{{ __('shms.email_or_phone') }}</label>
                            <input id="editStaffEmail" type="email" disabled class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 min-h-[36px] text-xs font-mono text-slate-500">
                        </div>
                        <div>
                            <label for="editStaffPhone" class="block font-semibold text-slate-700 mb-1">{{ __('shms.phone') }}</label>
                            <input id="editStaffPhone" type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-xs font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="editStaffRole" class="block font-semibold text-slate-700 mb-1">{{ __('shms.role') }}</label>
                            <select id="editStaffRole" name="role_key" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] text-xs font-semibold bg-white">
                                @foreach($roles as $r)
                                    <option value="{{ $r->value }}">{{ $r->label(app()->getLocale()) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="editStaffLang" class="block font-semibold text-slate-700 mb-1">{{ __('shms.language') }}</label>
                            <select id="editStaffLang" name="preferred_lang" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 min-h-[36px] text-xs font-semibold bg-white">
                                <option value="en">{{ __('shms.lang_english_option') }}</option>
                                <option value="sw">{{ __('shms.lang_kiswahili_option') }}</option>
                            </select>
                        </div>
                    </div>
                    <p id="editStaffRoleDesc" class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-600"></p>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="editStaffPassword" class="block font-semibold text-slate-700 mb-1">{{ __('shms.reset_password_optional') }}</label>
                            <input id="editStaffPassword" type="password" name="password" minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-xs">
                        </div>
                        <div>
                            <label for="editStaffPasswordConfirm" class="block font-semibold text-slate-700 mb-1">{{ __('shms.confirm_password') }}</label>
                            <input id="editStaffPasswordConfirm" type="password" name="password_confirmation" minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 min-h-[36px] text-xs">
                        </div>
                    </div>
                </div>
                <div class="shrink-0 px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex justify-end gap-2">
                    <button type="button" onclick="closeEditStaffModal()" class="px-4 py-2 min-h-[38px] rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ __('shms.close') }}</button>
                    <button type="submit" class="px-4 py-2 min-h-[38px] rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-semibold cursor-pointer">{{ __('shms.save_changes') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
const staffRolesMeta = @json($roleMeta);
@php
    $staffScopeMessages = [
        'single' => __('shms.centre_rule_single'),
        'multi' => __('shms.centre_rule_multi'),
        'global' => __('shms.centre_rule_global'),
    ];
@endphp
const staffScopeMessages = @json($staffScopeMessages);

function applyStaffRoleUi(roleSelect, descEl, hintEl, centresWrap) {
    if (!roleSelect) return;
    const meta = staffRolesMeta[roleSelect.value] || { scope: 'global', desc: '' };
    if (descEl) descEl.textContent = meta.desc || '';
    if (hintEl) hintEl.textContent = staffScopeMessages[meta.scope] || '';
    if (!centresWrap) return;
    const isGlobal = meta.scope === 'global';
    centresWrap.classList.toggle('opacity-50', isGlobal);
    centresWrap.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        cb.disabled = isGlobal;
        if (isGlobal) cb.checked = false;
    });
}

function togglePasswordField(id, btn) {
    const field = document.getElementById(id);
    if (!field) return;
    const show = field.type === 'password';
    field.type = show ? 'text' : 'password';
    btn.textContent = show ? @json(__('shms.hide_password')) : @json(__('shms.show_password'));
}

function generateStaffPassword(passId, confirmId) {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
    let pwd = '';
    const arr = new Uint32Array(12);
    (window.crypto || window.msCrypto).getRandomValues(arr);
    for (let i = 0; i < arr.length; i++) pwd += chars[arr[i] % chars.length];
    const p = document.getElementById(passId);
    const c = document.getElementById(confirmId);
    if (p) { p.type = 'text'; p.value = pwd; }
    if (c) { c.type = 'text'; c.value = pwd; }
    if (p) p.dispatchEvent(new Event('change', { bubbles: true }));
}

function openEditStaffModal(s) {
    const form = document.getElementById('editStaffForm');
    if (form) form.action = s.update_url || '';
    document.getElementById('editStaffModalTitle').textContent = s.name || 'Edit Staff';
    document.getElementById('editStaffName').value = s.name || '';
    document.getElementById('editStaffEmail').value = s.email || '';
    document.getElementById('editStaffPhone').value = s.phone || '';
    const roleSel = document.getElementById('editStaffRole');
    if (roleSel) {
        roleSel.value = s.role_key || '';
        applyStaffRoleUi(roleSel, document.getElementById('editStaffRoleDesc'), null, null);
    }
    const langSel = document.getElementById('editStaffLang');
    if (langSel) langSel.value = s.preferred_lang || 'en';
    document.getElementById('editStaffPassword').value = '';
    document.getElementById('editStaffPasswordConfirm').value = '';
    document.getElementById('editStaffModal')?.classList.remove('hidden');
}
function closeEditStaffModal() {
    document.getElementById('editStaffModal')?.classList.add('hidden');
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeEditStaffModal();
});

document.addEventListener('DOMContentLoaded', () => {
    const editRole = document.getElementById('editStaffRole');
    if (editRole) {
        editRole.addEventListener('change', () => applyStaffRoleUi(editRole, document.getElementById('editStaffRoleDesc'), null, null));
    }
    const search = document.getElementById('staffSearch');
    const tbody = document.getElementById('staffTableBody');
    const empty = document.getElementById('staffSearchEmpty');
    if (search && tbody) {
        search.addEventListener('input', () => {
            const q = search.value.trim().toLowerCase();
            let visible = 0;
            tbody.querySelectorAll('[data-staff-search]').forEach(row => {
                const match = !q || (row.dataset.staffSearch || '').includes(q);
                row.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            if (empty) empty.classList.toggle('hidden', visible > 0);
        });
    }

    const addRole = document.getElementById('addStaffRole');
    if (addRole) {
        const sync = () => applyStaffRoleUi(addRole, document.getElementById('addStaffRoleDesc'), document.getElementById('addStaffCentreHint'), document.getElementById('addStaffCentres'));
        addRole.addEventListener('change', sync);
        sync();
    }
    const form = document.querySelector('#addStaffDrawer form');
    if (form) {
        form.addEventListener('submit', e => {
            const p = document.getElementById('addStaffPassword');
            const c = document.getElementById('addStaffPasswordConfirm');
            const warn = document.getElementById('addStaffPasswordMismatch');
            if (p && c && p.value !== c.value) {
                e.preventDefault();
                if (warn) warn.classList.remove('hidden');
                c.focus();
                return;
            }
            if (warn) warn.classList.add('hidden');
        });
    }
});
</script>
@endpush
