@extends('layouts.app')

@section('title', $meta['title'] . ' — SHMS')

@section('content')
<div class="max-w-6xl mx-auto space-y-5 pb-16 lg:pb-6">
    {{-- Focused Dedicated Settings Page Header --}}
    <div class="flex flex-wrap items-end justify-between gap-3 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-lg sm:text-xl font-extrabold text-[#0B1F3A] tracking-tight">{{ $meta['title'] }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ $meta['desc'] }}</p>
        </div>

        @if(!empty($fields))
            <form method="GET" action="{{ route('settings.center.show', $category) }}" class="flex items-center gap-2 text-xs">
                <label for="settingsScopeCentre" class="font-semibold text-slate-600">Scope:</label>
                <select id="settingsScopeCentre" name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-800">
                    <option value="">Global (All Centres Default)</option>
                    @foreach($centres as $c)
                        <option value="{{ $c->id }}" @selected($selectedCentreId === $c->id)>Centre Override: {{ $c->name }} ({{ $c->code }})</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    {{-- 1. Key-Value Configuration Form (General, Finance, Clinical, HR, Inventory, Notifications, Security, System) --}}
    @if(!empty($fields))
        <form method="POST" action="{{ route('settings.center.update', $category) }}" class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            @csrf
            @if($selectedCentreId)
                <input type="hidden" name="centre_id" value="{{ $selectedCentreId }}">
            @endif
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">
                    {{ $selectedCentreId ? 'Centre-Specific Configuration Override' : 'Global Institutional Configuration' }}
                </span>
                <span class="text-[11px] font-mono text-slate-500">{{ count($fields) }} configurable parameters</span>
            </div>
            <div class="p-5 grid md:grid-cols-2 gap-4">
                @foreach($fields as $f)
                    @php $val = $values[$f['key']] ?? $f['default']; @endphp
                    @if($f['type'] === 'bool')
                        <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                            <span class="text-xs font-semibold text-slate-800">{{ $f['label'] }}</span>
                            <input type="checkbox" name="settings[{{ $f['key'] }}]" value="1" @checked($val === '1' || $val === 'true') class="w-4 h-4 rounded text-[#0D9488]">
                        </label>
                    @elseif($f['type'] === 'select')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $f['label'] }}</label>
                            <select name="settings[{{ $f['key'] }}]" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                                @foreach($f['options'] ?? [] as $optVal => $optLabel)
                                    <option value="{{ $optVal }}" @selected((string) $val === (string) $optVal)>{{ $optLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $f['label'] }}</label>
                            <input type="{{ $f['type'] }}" name="settings[{{ $f['key'] }}]" value="{{ $val }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs bg-white">
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                <a href="{{ route('settings.center') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700">Cancel</a>
                <button type="reset" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 cursor-pointer">Reset</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">Save Changes</button>
            </div>
        </form>
    @endif

    {{-- 2. Specialized Category Panels --}}
    @if($category === 'organization')
        <div class="grid lg:grid-cols-2 gap-5">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <h2 class="text-sm font-bold text-slate-900">Departments ({{ $departments->count() }})</h2>
                <form method="POST" action="{{ route('settings.center.departments.store') }}" class="grid sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    @csrf
                    <input type="text" name="code" required placeholder="Code (e.g. QUAL)" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <input type="text" name="name" required placeholder="Department Name" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <select name="scope_type" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="centre">Centre Department</option>
                        <option value="hq">Headquarters (HQ)</option>
                        <option value="both">Both HQ &amp; Centre</option>
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white text-xs font-bold cursor-pointer">+ Add Department</button>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <caption class="sr-only">Organizational Departments</caption>
                        <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                            <tr>
                                <th scope="col" class="px-3 py-2">Code / Name</th>
                                <th scope="col" class="px-3 py-2">Scope</th>
                                <th scope="col" class="px-3 py-2 text-right">Staff</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($departments as $dept)
                                <tr>
                                    <td class="px-3 py-2">
                                        <span class="font-mono font-bold text-[#0F766E]">{{ $dept->code }}</span> &mdash; {{ $dept->name }}
                                        @if(!$dept->is_active)<span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px]">INACTIVE</span>@endif
                                    </td>
                                    <td class="px-3 py-2 uppercase text-[10.5px] font-bold text-slate-600">{{ $dept->scope_type }}</td>
                                    <td class="px-3 py-2 text-right font-mono">
                                        <span class="mr-2">{{ $dept->users_count }}</span>
                                        <form method="POST" action="{{ route('settings.center.departments.toggle', $dept) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2 py-0.5 rounded border border-slate-300 text-[10.5px] font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">{{ $dept->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <h2 class="text-sm font-bold text-slate-900">Positions &amp; Leadership Hierarchy ({{ $positions->count() }})</h2>
                <form method="POST" action="{{ route('settings.center.positions.store') }}" class="grid sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    @csrf
                    <input type="text" name="code" required placeholder="Code (e.g. POS-RC)" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <input type="text" name="title" required placeholder="Position Title" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <select name="department_id" required class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                    <select name="hierarchy_level" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="executive">Executive</option>
                        <option value="general_management">General Management</option>
                        <option value="centre_management">Centre Management</option>
                        <option value="department_management">Department Management</option>
                        <option value="supervision">Supervision</option>
                        <option value="staff">Staff</option>
                    </select>
                    <button type="submit" class="sm:col-span-2 px-3 py-1.5 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">+ Add Position</button>
                </form>
                <div class="overflow-x-auto max-h-72">
                    <table class="w-full text-xs text-left">
                        <caption class="sr-only">Organizational Positions</caption>
                        <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                            <tr>
                                <th scope="col" class="px-3 py-2">Position</th>
                                <th scope="col" class="px-3 py-2">Department</th>
                                <th scope="col" class="px-3 py-2">Level</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($positions as $pos)
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-slate-900">
                                        {{ $pos->title }} <span class="font-mono text-[10px] text-slate-400">{{ $pos->code }}</span>
                                        @if(!$pos->is_active)<span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px]">INACTIVE</span>@endif
                                    </td>
                                    <td class="px-3 py-2 text-slate-600">{{ $pos->department?->name ?? '—' }}</td>
                                    <td class="px-3 py-2 flex items-center justify-between gap-2">
                                        <span class="uppercase text-[10px] font-bold text-slate-600">{{ str_replace('_', ' ', $pos->hierarchy_level) }}</span>
                                        <form method="POST" action="{{ route('settings.center.positions.toggle', $pos) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2 py-0.5 rounded border border-slate-300 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">{{ $pos->is_active ? 'Disable' : 'Enable' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @elseif($category === 'centres')
        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Registered Centres &amp; Accommodation ({{ $centres->count() }})</h2>
                <a href="{{ route('settings.index', ['tab' => 'centres']) }}" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] text-white text-xs font-bold">Manage Rooms &amp; Beds &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">Centres &amp; Facilities</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-4 py-2.5">Centre</th>
                            <th scope="col" class="px-3 py-2.5">Tier</th>
                            <th scope="col" class="px-3 py-2.5">Region</th>
                            <th scope="col" class="px-3 py-2.5 text-center">Beds</th>
                            <th scope="col" class="px-3 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($centres as $c)
                            <tr>
                                <td class="px-4 py-2.5 font-bold text-slate-900">{{ $c->name }} <span class="font-mono text-[11px] text-slate-500">({{ $c->code }})</span></td>
                                <td class="px-3 py-2.5 uppercase text-[11px]">{{ $c->tier }}</td>
                                <td class="px-3 py-2.5">{{ $c->region }}</td>
                                <td class="px-3 py-2.5 text-center font-mono font-bold">{{ $c->beds_count }} / {{ $c->bed_capacity }}</td>
                                <td class="px-3 py-2.5"><span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $c->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $c->is_active ? 'ACTIVE' : 'INACTIVE' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($category === 'users')
        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">Staff Accounts, Department &amp; Multi-Role Assignments ({{ $staff->count() }})</h2>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="openShmsDrawer('addStaffCenterDrawer')" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">+ New Staff</button>
                    <a href="{{ route('admin.users') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Manage Centre Scopes &amp; Status</a>
                </div>
            </div>
            <div class="space-y-3">
                @foreach($staff as $member)
                    @php $memberRoleIds = $member->roles->pluck('id')->all(); @endphp
                    <form method="POST" action="{{ route('settings.center.users.assign', $member) }}" class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/40 grid lg:grid-cols-12 gap-3 items-center text-xs">
                        @csrf
                        <div class="lg:col-span-3">
                            <div class="font-bold text-slate-900">{{ $member->name }}</div>
                            <div class="text-[11px] text-slate-500 font-mono">{{ $member->email }} &bull; {{ $member->roleLabel() }}</div>
                        </div>
                        <div class="lg:col-span-2">
                            <select name="department_id" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                <option value="">Department...</option>
                                @foreach($departments as $d)
                                    <option value="{{ $d->id }}" @selected($member->department_id === $d->id)>{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <select name="reports_to_user_id" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 bg-white">
                                <option value="">Reports to...</option>
                                @foreach($staff as $mgr)
                                    @if($mgr->id !== $member->id)
                                        <option value="{{ $mgr->id }}" @selected($member->reports_to_user_id === $mgr->id)>{{ $mgr->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="lg:col-span-4 flex flex-wrap gap-1.5 max-h-36 overflow-y-auto p-1 rounded-lg border border-slate-200/70 bg-white/60">
                            <input type="hidden" name="role_ids_submitted" value="1">
                            @foreach($roles as $r)
                                <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded border border-slate-200 bg-white text-[10.5px]">
                                    <input type="checkbox" name="role_ids[]" value="{{ $r->id }}" @checked(in_array($r->id, $memberRoleIds, true))>
                                    <span>{{ $r->name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="lg:col-span-1 text-right">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">Save</button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- Direct + New Staff Drawer inside Settings Center --}}
        <div id="addStaffCenterDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="addStaffCenterDrawer-title">
            <div onclick="closeShmsDrawer('addStaffCenterDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                    <h2 id="addStaffCenterDrawer-title" class="text-sm font-bold text-slate-900">Create New Staff Account</h2>
                    <button type="button" onclick="closeShmsDrawer('addStaffCenterDrawer')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">&times;</button>
                </div>
                <form method="POST" action="{{ route('admin.users.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Email *</label>
                            <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Phone</label>
                            <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Primary Role *</label>
                            <select name="role_key" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                @foreach(\App\Enums\UserRole::cases() as $ur)
                                    <option value="{{ $ur->value }}">{{ $ur->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Language *</label>
                            <select name="preferred_lang" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                <option value="en">English</option>
                                <option value="sw">Kiswahili</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Assigned Centres (required for Single/Multi-centre roles)</label>
                        <div class="grid grid-cols-2 gap-1.5 p-2.5 rounded-lg border border-slate-200 bg-slate-50">
                            @foreach($centres as $c)
                                <label class="inline-flex items-center gap-1.5">
                                    <input type="checkbox" name="centre_ids[]" value="{{ $c->id }}">
                                    <span>{{ $c->code }} &mdash; {{ $c->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Password *</label>
                            <input type="password" name="password" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Confirm Password *</label>
                            <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                        <button type="button" onclick="closeShmsDrawer('addStaffCenterDrawer')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Create Staff</button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($category === 'roles')
        <div class="space-y-4">
            <form method="POST" action="{{ route('settings.center.roles.store') }}" class="bg-white border border-slate-200 rounded-2xl p-5 grid sm:grid-cols-4 gap-3 text-xs">
                @csrf
                <input type="text" name="name" required placeholder="New Role Name (e.g. Quality Auditor)" class="rounded-lg border border-slate-300 px-3 py-2">
                <select name="tier_group" class="rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="ops">Operations Tier</option>
                    <option value="clinical">Clinical Tier</option>
                    <option value="hq">HQ Tier</option>
                </select>
                <select name="scope_mode" class="rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value="single">Single Centre</option>
                    <option value="multi">Multi-Centre</option>
                    <option value="global">Global HQ</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] text-white font-bold cursor-pointer">+ Create Role</button>
            </form>

            <div class="grid md:grid-cols-2 gap-4">
                @foreach($roles as $roleObj)
                    @php $assignedPermIds = $roleObj->permissions->pluck('id')->all(); @endphp
                    <form method="POST" action="{{ route('settings.center.roles.permissions', $roleObj) }}" class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3 text-xs">
                        @csrf
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <div>
                                <div class="font-bold text-slate-900">{{ $roleObj->name }} <span class="font-mono text-[10.5px] text-slate-400">({{ $roleObj->slug }})</span></div>
                                <div class="text-[11px] text-slate-500 uppercase">{{ $roleObj->tier_group }} &bull; {{ $roleObj->scope_mode }} &bull; {{ $roleObj->users_count }} users</div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if(!$roleObj->is_system)
                                    <button type="submit" form="toggleRole-{{ $roleObj->id }}" class="px-2.5 py-1 rounded-lg border border-slate-300 text-slate-700 font-semibold cursor-pointer">{{ $roleObj->is_active ? 'Disable' : 'Enable' }}</button>
                                @endif
                                <button type="submit" class="px-3 py-1 rounded-lg bg-[#0B1F3A] text-white font-bold cursor-pointer">Save</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 max-h-44 overflow-y-auto pr-1">
                            @foreach($permissions as $mod => $modPerms)
                                @foreach($modPerms as $perm)
                                    @php $optionABlocked = (in_array($roleObj->slug, \App\Http\Controllers\SettingsCenterController::NON_CLINICAL_SYSTEM_ROLE_SLUGS, true) || $roleObj->scope_mode === 'global') && str_starts_with($perm->slug, 'clinical.'); @endphp
                                    <label class="inline-flex items-center gap-1.5 text-[11px] {{ $optionABlocked ? 'text-slate-400 cursor-not-allowed' : 'text-slate-700' }}" @if($optionABlocked) title="Blocked by clinical separation &amp; Option A governance policy" @endif>
                                        <input type="checkbox" name="permission_ids[]" value="{{ $perm->id }}" @checked(in_array($perm->id, $assignedPermIds, true)) @disabled($optionABlocked)>
                                        <span class="truncate" title="{{ $perm->slug }}">{{ $perm->slug }}</span>
                                    </label>
                                @endforeach
                            @endforeach
                        </div>
                    </form>
                @endforeach
            </div>
            @foreach($roles as $roleObj)
                @if(!$roleObj->is_system)
                    <form id="toggleRole-{{ $roleObj->id }}" method="POST" action="{{ route('settings.center.roles.toggle', $roleObj) }}" class="hidden">@csrf</form>
                @endif
            @endforeach
        </div>
    @elseif($category === 'security')
        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Active Authenticated Sessions ({{ $activeSessions->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <caption class="sr-only">Active Sessions</caption>
                    <thead class="bg-slate-50 text-slate-500 text-[11px] uppercase border-b border-slate-200">
                        <tr>
                            <th scope="col" class="px-3 py-2">User</th>
                            <th scope="col" class="px-3 py-2">Role</th>
                            <th scope="col" class="px-3 py-2">IP Address</th>
                            <th scope="col" class="px-3 py-2">Last Activity</th>
                            <th scope="col" class="px-3 py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($activeSessions as $sess)
                            <tr>
                                <td class="px-3 py-2 font-semibold text-slate-900">{{ $sess->name ?? 'Unknown' }} <span class="text-slate-500 font-mono text-[11px]">{{ $sess->email }}</span></td>
                                <td class="px-3 py-2 font-mono text-[11px]">{{ $sess->role_key }}</td>
                                <td class="px-3 py-2 font-mono text-[11px]">{{ $sess->ip_address }}</td>
                                <td class="px-3 py-2 font-mono text-[11px]">{{ \Carbon\Carbon::createFromTimestamp($sess->last_activity)->diffForHumans() }}</td>
                                <td class="px-3 py-2 text-right">
                                    <form method="POST" action="{{ route('settings.center.sessions.terminate', $sess->id) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-red-600 text-white text-[11px] font-bold cursor-pointer">Revoke</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">No active DB sessions recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($category === 'system')
        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">System Health &amp; Maintenance Diagnostics</h2>
                <form method="POST" action="{{ route('settings.center.system.clear-cache') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer">Clear View &amp; App Cache</button>
                </form>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                @foreach($systemHealth as $k => $v)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10.5px] uppercase font-bold text-slate-500">{{ str_replace('_', ' ', $k) }}</div>
                        <div class="font-mono font-bold text-slate-900 mt-1">{{ $v }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
