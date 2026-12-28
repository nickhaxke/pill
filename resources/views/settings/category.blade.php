@extends('layouts.app')

@section('title', $meta['title'] . ' — SHMS')

@section('content')
<div class="max-w-6xl mx-auto space-y-5 pb-16 lg:pb-6">
    {{-- Focused Dedicated Settings Page Header --}}
    <div class="flex flex-wrap items-end justify-between gap-3 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-lg sm:text-xl font-extrabold text-[#0F172A] tracking-tight">{{ $meta['title'] }}</h1>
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

    {{-- 0. Company Profile Official Logo & Live Letterhead Preview --}}
    @if($category === 'company_profile' && !empty($companyProfile))
        @php $sw = app()->getLocale() === 'sw'; @endphp
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.04)] text-xs">
            <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-[#0F172A]">{{ $sw ? 'Logo ya Taasisi & Muonekano wa Nyaraka' : 'Institution Logo & Official Letterhead' }}</h2>
                <span class="text-[11px] font-mono text-slate-500">Sidebar &middot; Login &middot; Invoices &middot; PDFs</span>
            </div>
            <div class="p-5 grid lg:grid-cols-12 gap-5 items-center">
                <div class="lg:col-span-5 flex items-start gap-4">
                    <label for="companyLogoInput"
                           class="w-22 h-22 rounded-2xl border-2 border-dashed border-slate-300 hover:border-[#0D9488] bg-slate-50 flex items-center justify-center overflow-hidden shrink-0 cursor-pointer transition"
                           title="{{ $sw ? 'Bonyeza kuchagua picha ya logo' : 'Click to pick logo image' }}">
                        @if(!empty($companyProfile['logo_url']))
                            <img id="companyLogoPreviewImg" src="{{ $companyProfile['logo_url'] }}" alt="Company Logo" class="max-w-full max-h-full object-contain p-1.5">
                        @else
                            <img id="companyLogoPreviewImg" src="" alt="Company Logo Preview" class="hidden max-w-full max-h-full object-contain p-1.5">
                            <div id="companyLogoPlaceholder" class="w-12 h-12 rounded-xl bg-[#0F172A] text-white font-extrabold text-xl flex items-center justify-center">
                                {{ strtoupper(substr((string) ($companyProfile['name'] ?? 'P'), 0, 1)) }}
                            </div>
                        @endif
                    </label>
                    <div class="space-y-2 flex-1 min-w-0">
                        <form method="POST" action="{{ route('settings.center.company-profile.logo') }}" enctype="multipart/form-data" class="space-y-2">
                            @csrf
                            <input id="companyLogoInput" type="file" name="company_logo" accept="image/png,image/jpeg,image/webp,image/gif" required
                                   onchange="previewInstitutionLogo(this)"
                                   class="block w-full text-[11px] text-slate-600 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#0F172A] file:text-white file:font-semibold hover:file:bg-slate-800 cursor-pointer">
                            <div id="companyLogoFileMeta" class="hidden text-[11px] font-mono text-[#0F766E] truncate"></div>
                            @error('company_logo')
                                <div class="text-[11px] font-semibold text-[#DC2626]">{{ $message }}</div>
                            @enderror
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                                    {{ $sw ? 'Pakia & Hifadhi Logo' : 'Upload & Save Logo' }}
                                </button>
                                <span class="text-[10.5px] text-slate-400">PNG, JPG, WEBP, GIF (Max 5MB)</span>
                            </div>
                        </form>
                        @if(!empty($companyProfile['logo_url']))
                            <form method="POST" action="{{ route('settings.center.company-profile.logo') }}" class="inline">
                                @csrf
                                <input type="hidden" name="remove_logo" value="1">
                                <button type="submit" class="text-[11px] font-semibold text-[#DC2626] hover:underline cursor-pointer">
                                    {{ $sw ? 'Ondoa Logo' : 'Remove Logo' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Live Mini Invoice Header Preview --}}
                <div class="lg:col-span-7 p-4 rounded-xl border border-slate-200 bg-slate-50/70">
                    <div class="h-1.5 rounded-full bg-gradient-to-r from-[#0F172A] via-[#0D9488] to-[#0F172A] mb-3"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            @if(!empty($companyProfile['logo_url']))
                                <img id="letterheadLogoPreview" src="{{ $companyProfile['logo_url'] }}" alt="Logo preview" class="w-11 h-11 object-contain rounded-lg border border-slate-200 bg-white p-1">
                            @else
                                <img id="letterheadLogoPreview" src="" alt="Logo preview" class="hidden w-11 h-11 object-contain rounded-lg border border-slate-200 bg-white p-1">
                                <span id="letterheadLogoFallback" class="w-10 h-10 rounded-lg bg-[#0F172A] text-white font-extrabold text-sm flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr((string) ($companyProfile['name'] ?? 'P'), 0, 1)) }}
                                </span>
                            @endif
                            <div>
                                <div class="font-extrabold text-sm text-[#0F172A]">{{ $companyProfile['name'] }}</div>
                                <div class="text-[11px] font-semibold text-[#0D9488]">{{ $companyProfile['tagline'] }}</div>
                                <div class="text-[10.5px] text-slate-500 mt-0.5">
                                    {{ $companyProfile['address'] }} &middot; {{ $companyProfile['phone'] }}
                                    @if(!empty($companyProfile['email'])) &middot; {{ $companyProfile['email'] }} @endif
                                </div>
                                @if(!empty($companyProfile['tin']) || !empty($companyProfile['reg_no']))
                                    <div class="font-mono text-[10px] text-slate-500 mt-0.5">
                                        @if(!empty($companyProfile['reg_no'])) Reg: {{ $companyProfile['reg_no'] }} @endif
                                        @if(!empty($companyProfile['tin'])) &middot; TIN: {{ $companyProfile['tin'] }} @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-[9.5px] font-bold uppercase tracking-widest text-slate-400">Official Invoice</div>
                            <div class="font-mono text-xs font-extrabold text-[#0F172A]">INV-2026-0001</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
        function previewInstitutionLogo(input) {
            const file = input.files && input.files[0];
            if (!file) return;
            const meta = document.getElementById('companyLogoFileMeta');
            if (meta) {
                meta.textContent = file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
                meta.classList.remove('hidden');
            }
            const reader = new FileReader();
            reader.onload = function (e) {
                const src = e.target.result;
                const img1 = document.getElementById('companyLogoPreviewImg');
                const ph1 = document.getElementById('companyLogoPlaceholder');
                if (img1) { img1.src = src; img1.classList.remove('hidden'); }
                if (ph1) ph1.classList.add('hidden');
                const img2 = document.getElementById('letterheadLogoPreview');
                const ph2 = document.getElementById('letterheadLogoFallback');
                if (img2) { img2.src = src; img2.classList.remove('hidden'); }
                if (ph2) ph2.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        }
        </script>
    @endif

    {{-- 1. Key-Value Configuration Form (General, Company Profile, Finance, Clinical, HR, Inventory, Notifications, Security, System) --}}
    @if(!empty($fields))
        <form method="POST" action="{{ route('settings.center.update', $category) }}" @if($category === 'company_profile') enctype="multipart/form-data" @endif class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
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
        @if(!empty($orgData))
            <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-[#0F172A] text-teal-400 flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v4.5m0 0H7.5m4.5 0h4.5M7.5 9v4.5m9-4.5v4.5M4.5 13.5h6v6h-6v-6zm9 0h6v6h-6v-6zM9 2.25h6v3h-6v-3z"/></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-sm font-extrabold text-[#0F172A]">Live Organization Structure (Organogram)</h2>
                            <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 font-mono text-[10.5px] font-bold text-[#0F766E]">
                                {{ $orgData['summary']['total_staff'] }} Staff &middot; {{ $orgData['summary']['depth_levels'] }} Levels
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            View who reports to whom in real time, filter by department or centre, and update reporting lines directly.
                        </p>
                    </div>
                </div>
                <a href="{{ route('organization.structure') }}"
                   class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold transition">
                    Open Live Organogram &rarr;
                </a>
            </div>
        @endif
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
                    <button type="submit" class="sm:col-span-2 px-3 py-1.5 rounded-lg bg-[#0F172A] text-white text-xs font-bold cursor-pointer">+ Add Position</button>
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
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-[#0F172A]">Registered Centres &amp; Accommodation ({{ $centres->count() }})</h2>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="document.getElementById('createCentreModal').classList.remove('hidden')"
                            class="px-3.5 py-1.5 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white text-xs font-bold cursor-pointer">
                        + New Centre
                    </button>
                    <a href="{{ route('settings.index', ['tab' => 'centres']) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Rooms &amp; Beds &rarr;</a>
                </div>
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
                            <th scope="col" class="px-4 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($centres as $c)
                            <tr>
                                <td class="px-4 py-2.5 font-bold text-[#0F172A]">{{ $c->name }} <span class="font-mono text-[11px] text-slate-500">({{ $c->code }})</span></td>
                                <td class="px-3 py-2.5 uppercase text-[11px]">{{ $c->tier }}</td>
                                <td class="px-3 py-2.5">{{ $c->region }}</td>
                                <td class="px-3 py-2.5 text-center font-mono font-bold">{{ $c->beds_count }} / {{ $c->bed_capacity }}</td>
                                <td class="px-3 py-2.5"><span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $c->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $c->is_active ? 'ACTIVE' : 'INACTIVE' }}</span></td>
                                <td class="px-4 py-2.5 text-right">
                                    <button type="button"
                                            onclick="openAddBedCenterModal(@js(route('settings.beds.store', $c)), @js($c->name))"
                                            class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] text-[11px] font-semibold cursor-pointer">
                                        + Add Bed
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    No centres registered yet. Click <strong>+ New Centre</strong> above to create your first centre.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Centered Pop-Up Modal: Create New Centre --}}
        <div id="createCentreModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div onclick="document.getElementById('createCentreModal').classList.add('hidden')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between">
                    <h3 class="text-sm font-bold">Create New Centre</h3>
                    <button type="button" onclick="document.getElementById('createCentreModal').classList.add('hidden')" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer">&times;</button>
                </div>
                <form method="POST" action="{{ route('settings.centres.store') }}" class="p-5 space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="_redirect_to" value="settings_center">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Centre Code *</label>
                            <input type="text" name="code" required maxlength="20" placeholder="e.g. KIG-ME" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono uppercase">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Region *</label>
                            <input type="text" name="region" required maxlength="80" placeholder="e.g. Dar es Salaam" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Centre Name *</label>
                        <input type="text" name="name" required maxlength="191" placeholder="e.g. Kigamboni Men's Centre" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Physical Address</label>
                            <input type="text" name="address" maxlength="191" placeholder="e.g. Kigamboni, Dar es Salaam" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Phone</label>
                            <input type="text" name="phone" maxlength="40" placeholder="+255 7XX XXX XXX" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tier *</label>
                            <select name="tier" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                                <option value="standard_men">Standard Men</option>
                                <option value="standard_women">Standard Women</option>
                                <option value="vip">VIP</option>
                                <option value="mixed">Mixed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Bed Capacity *</label>
                            <input type="number" name="bed_capacity" value="30" min="1" max="500" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('createCentreModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Create Centre</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Centered Pop-Up Modal: Add Bed to Centre --}}
        <div id="addBedCenterModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div onclick="document.getElementById('addBedCenterModal').classList.add('hidden')" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
            <div class="relative w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between">
                    <h3 id="addBedCenterTitle" class="text-sm font-bold">Add Room &amp; Bed</h3>
                    <button type="button" onclick="document.getElementById('addBedCenterModal').classList.add('hidden')" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer">&times;</button>
                </div>
                <form id="addBedCenterForm" method="POST" action="" class="p-5 space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="_redirect_to" value="settings_center">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Room Name *</label>
                        <input type="text" name="room_name" required placeholder="e.g. Room 1" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Bed Label *</label>
                        <input type="text" name="bed_label" required placeholder="e.g. Bed A" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('addBedCenterModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Add Bed</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
        function openAddBedCenterModal(url, name) {
            document.getElementById('addBedCenterForm').action = url;
            document.getElementById('addBedCenterTitle').textContent = 'Add Bed — ' + name;
            document.getElementById('addBedCenterModal').classList.remove('hidden');
        }
        </script>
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
                        <div class="lg:col-span-4 space-y-2">
                            <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto p-1 rounded-lg border border-slate-200/70 bg-white/60">
                                <input type="hidden" name="role_ids_submitted" value="1">
                                @foreach($roles as $r)
                                    <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded border border-slate-200 bg-white text-[10.5px]">
                                        <input type="checkbox" name="role_ids[]" value="{{ $r->id }}" @checked(in_array($r->id, $memberRoleIds, true))>
                                        <span>{{ $r->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-lg border border-slate-200/70 bg-slate-50">
                                <input type="hidden" name="centre_ids_submitted" value="1">
                                <span class="text-[10px] font-bold uppercase text-slate-500 px-1">Centres:</span>
                                @if($member->isGlobalRole())
                                    <span class="px-1.5 py-0.5 rounded bg-[#0F172A] text-white text-[10px] font-bold">HQ ALL</span>
                                @else
                                    @forelse($centres as $c)
                                        <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded border border-slate-200 bg-white text-[10.5px] font-mono">
                                            <input type="checkbox" name="centre_ids[]" value="{{ $c->id }}" @checked($member->centres->contains('id', $c->id))>
                                            <span>{{ $c->code }}</span>
                                        </label>
                                    @empty
                                        <span class="text-[10.5px] text-amber-700">No centres yet — <a href="{{ route('settings.center.show', 'centres') }}" class="underline font-semibold">create one</a></span>
                                    @endforelse
                                @endif
                            </div>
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
                                <button type="submit" class="px-3 py-1 rounded-lg bg-[#0F172A] text-white font-bold cursor-pointer">Save</button>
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
    @elseif($category === 'tariffs')
        @php
            $canApproveTariffs = auth()->user()->hasPermission('finance.approve');
            $tariffCategories = [
                'consultation' => 'Consultation & Assessment',
                'intake_kit' => 'Admission & Intake Kit',
                'monthly_stay' => 'Monthly Residential Stay',
                'lab_screening' => 'Lab & Screening',
                'medication' => 'Medication & Pharmacy',
                'therapy' => 'Therapy & Counselling',
                'damage_fee' => 'Property / Damage Fee',
                'deposit' => 'Refundable Caution Deposit',
            ];
            $tierScopes = ['all' => 'All Centres', 'standard' => 'Standard Tier', 'vip' => 'VIP Tier'];
        @endphp
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.04)] text-xs">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#0F172A]">Master Service Tariffs &amp; Centre Price Overrides ({{ $tariffs->count() }})</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">All Cashier quick-charges, admission bills, and monthly stay invoices read prices directly from this catalog.</p>
                </div>
                @if($canApproveTariffs)
                    <button type="button" onclick="openShmsDrawer('settingsAddTariffDrawer')"
                            class="px-3.5 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">
                        + Add Service Tariff
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <caption class="sr-only">Master Service Tariffs</caption>
                    <thead class="bg-slate-50/80 border-b border-slate-200 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Code</th>
                            <th scope="col" class="px-3 py-3">Service Name</th>
                            <th scope="col" class="px-3 py-3">Category</th>
                            <th scope="col" class="px-3 py-3">Tier</th>
                            <th scope="col" class="px-3 py-3 text-right">Base Price (TZS)</th>
                            <th scope="col" class="px-3 py-3">Centre Overrides</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            @if($canApproveTariffs)<th scope="col" class="px-4 py-3 text-right">Action</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($tariffs as $t)
                            @php
                                $overridePayload = $t->centreOverrides->mapWithKeys(fn ($o) => [(int) $o->centre_id => (float) $o->price])->all();
                                $editTariffCfg = [
                                    'action' => route('billing.tariffs.update', $t),
                                    'code' => $t->code,
                                    'name' => $t->name,
                                    'category' => $t->category,
                                    'tier_scope' => $t->tier_scope,
                                    'default_price' => (float) $t->default_price,
                                    'is_active' => (bool) $t->is_active,
                                    'overrides' => $overridePayload,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono font-bold text-[#0F172A]">{{ $t->code }}</td>
                                <td class="px-3 py-3 font-semibold text-slate-800">{{ $t->name }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $tariffCategories[$t->category] ?? ucfirst(str_replace('_', ' ', (string) $t->category)) }}</td>
                                <td class="px-3 py-3 uppercase text-[10.5px] font-bold text-slate-500">{{ $t->tier_scope }}</td>
                                <td class="px-3 py-3 text-right font-mono font-bold text-[#0F172A]">{{ number_format((float) $t->default_price, 0) }}</td>
                                <td class="px-3 py-3">
                                    @if($t->centreOverrides->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($t->centreOverrides as $ov)
                                                <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-[#0F766E] font-mono text-[10.5px] font-semibold">
                                                    {{ $ov->centre?->code }}: {{ number_format((float) $ov->price, 0) }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400">Standard default</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-0.5 rounded text-[10.5px] font-bold {{ $t->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                        {{ $t->is_active ? 'ACTIVE' : 'INACTIVE' }}
                                    </span>
                                </td>
                                @if($canApproveTariffs)
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button type="button"
                                                onclick='openSettingsEditTariff(@json($editTariffCfg))'
                                                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:border-[#0F172A] text-[#0F172A] font-bold cursor-pointer">
                                            Edit Price
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($canApproveTariffs)
            {{-- Add Service Tariff Drawer --}}
            <div id="settingsAddTariffDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="settingsAddTariffDrawer-title">
                <div onclick="closeShmsDrawer('settingsAddTariffDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                    <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                        <h2 id="settingsAddTariffDrawer-title" class="text-sm font-bold text-[#0F172A]">Add Master Service Tariff</h2>
                        <button type="button" onclick="closeShmsDrawer('settingsAddTariffDrawer')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('billing.tariffs.store') }}" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Tariff Code *</label>
                                <input type="text" name="code" required placeholder="e.g. TRF-CON02" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono uppercase">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Base Price (TZS) *</label>
                                <input type="number" name="default_price" required min="0" step="500" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold">
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Service Name *</label>
                            <input type="text" name="name" required placeholder="e.g. Specialist Psychiatric Review" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Category *</label>
                                <select name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                    @foreach($tariffCategories as $ck => $cl)
                                        <option value="{{ $ck }}">{{ $cl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Tier Scope *</label>
                                <select name="tier_scope" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                    @foreach($tierScopes as $tk => $tl)
                                        <option value="{{ $tk }}">{{ $tl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                            <button type="button" onclick="closeShmsDrawer('settingsAddTariffDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">Save Tariff</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Edit Price & Per-Centre Overrides Drawer --}}
            <div id="settingsEditTariffDrawer" data-shms-drawer class="fixed inset-0 z-50 hidden no-print" role="dialog" aria-modal="true" aria-labelledby="settingsEditTariffDrawer-title">
                <div onclick="closeShmsDrawer('settingsEditTariffDrawer')" aria-hidden="true" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
                <div class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col">
                    <div class="h-13 px-5 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h2 id="settingsEditTariffDrawer-title" class="text-sm font-bold text-[#0F172A]">Edit Price &amp; Centre Overrides</h2>
                            <div id="setEditTariffCode" class="font-mono text-[11px] text-[#0D9488] font-bold"></div>
                        </div>
                        <button type="button" onclick="closeShmsDrawer('settingsEditTariffDrawer')" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">&times;</button>
                    </div>
                    <form id="settingsEditTariffForm" method="POST" action="#" class="flex-1 overflow-y-auto p-5 space-y-3.5 text-xs">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Service Name *</label>
                            <input id="setEditTariffName" type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Category *</label>
                                <select id="setEditTariffCategory" name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                    @foreach($tariffCategories as $ck => $cl)
                                        <option value="{{ $ck }}">{{ $cl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Tier Scope *</label>
                                <select id="setEditTariffTier" name="tier_scope" required class="w-full rounded-xl border border-slate-300 px-3 py-2 bg-white">
                                    @foreach($tierScopes as $tk => $tl)
                                        <option value="{{ $tk }}">{{ $tl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3 items-end">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Base Price (TZS) *</label>
                                <input id="setEditTariffPrice" type="number" name="default_price" required min="0" step="500" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold">
                            </div>
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                                <input type="hidden" name="is_active" value="0">
                                <input id="setEditTariffActive" type="checkbox" name="is_active" value="1" class="rounded text-[#0D9488]">
                                <span class="font-semibold text-slate-700">Active</span>
                            </label>
                        </div>

                        <div class="pt-3 border-t border-slate-200 space-y-2">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Per-Centre Price Overrides (Optional)</div>
                            <p class="text-[11px] text-slate-500">Leave blank to inherit the base price above.</p>
                            <div class="space-y-2">
                                @foreach($centres as $c)
                                    <div class="flex items-center justify-between gap-3">
                                        <label class="text-slate-700 font-medium">{{ $c->name }} <span class="font-mono text-[10.5px] text-slate-400">({{ $c->code }})</span></label>
                                        <input type="number" min="0" step="500" name="centre_overrides[{{ $c->id }}]" data-centre-override="{{ $c->id }}" placeholder="Base price"
                                               class="w-36 rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono text-right">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                            <button type="button" onclick="closeShmsDrawer('settingsEditTariffDrawer')" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">Update Price</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
            function openSettingsEditTariff(cfg) {
                const form = document.getElementById('settingsEditTariffForm');
                form.action = cfg.action;
                document.getElementById('setEditTariffCode').textContent = cfg.code;
                document.getElementById('setEditTariffName').value = cfg.name || '';
                document.getElementById('setEditTariffCategory').value = cfg.category || 'consultation';
                document.getElementById('setEditTariffTier').value = cfg.tier_scope || 'all';
                document.getElementById('setEditTariffPrice').value = cfg.default_price ?? 0;
                document.getElementById('setEditTariffActive').checked = !!cfg.is_active;
                form.querySelectorAll('[data-centre-override]').forEach(inp => {
                    const cId = inp.dataset.centreOverride;
                    inp.value = (cfg.overrides && cfg.overrides[cId] !== undefined) ? cfg.overrides[cId] : '';
                });
                openShmsDrawer('settingsEditTariffDrawer');
            }
            </script>
        @endif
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
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#0F172A] text-white text-xs font-bold cursor-pointer">Clear View &amp; App Cache</button>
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
