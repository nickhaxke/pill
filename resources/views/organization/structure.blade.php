@extends('layouts.app')

@section('title', (app()->getLocale() === 'sw' ? 'Muundo wa Taasisi (Live)' : 'Live Organization Structure') . ' — SHMS')

@section('content')
@php
    $sw = app()->getLocale() === 'sw';
    $viewMode = request('view') === 'list' ? 'list' : 'tree';
@endphp

<style>
    .org-tree ul {
        padding-top: 20px;
        position: relative;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        gap: 14px;
    }
    .org-tree > ul {
        padding-top: 0;
    }
    .org-tree li {
        text-align: center;
        list-style-type: none;
        position: relative;
        padding: 20px 4px 0 4px;
    }
    .org-tree > ul > li {
        padding-top: 0;
    }
    .org-tree li::before,
    .org-tree li::after {
        content: '';
        position: absolute;
        top: 0;
        right: 50%;
        border-top: 2px solid #CBD5E1;
        width: 50%;
        height: 20px;
    }
    .org-tree li::after {
        right: auto;
        left: 50%;
        border-left: 2px solid #CBD5E1;
    }
    .org-tree li:only-child::after,
    .org-tree li:only-child::before {
        display: none;
    }
    .org-tree li:only-child {
        padding-top: 0;
    }
    .org-tree li:first-child::before,
    .org-tree li:last-child::after {
        border: 0 none;
    }
    .org-tree li:last-child::before {
        border-right: 2px solid #CBD5E1;
        border-radius: 0 6px 0 0;
    }
    .org-tree li:first-child::after {
        border-radius: 6px 0 0 0;
    }
    .org-tree ul ul::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        border-left: 2px solid #CBD5E1;
        width: 0;
        height: 20px;
    }
    .org-tree > ul > li::before,
    .org-tree > ul > li::after {
        display: none;
    }
    .org-tree ul.org-collapsed {
        display: none !important;
    }
    .org-card-highlight {
        outline: 2px solid #0D9488;
        box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.16);
    }
</style>

<div class="max-w-7xl mx-auto space-y-4 pb-16 lg:pb-6">
    {{-- Compact ERP Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 flex-wrap">
            <h1 class="text-xl font-extrabold text-[#0F172A] tracking-tight">
                {{ $sw ? 'Muundo wa Taasisi (Live Organogram)' : 'Live Organization Structure' }}
            </h1>
            <span class="px-2 py-0.5 rounded-md bg-teal-50 border border-teal-200 font-mono text-[11px] font-bold text-[#0F766E]">
                LIVE &bull; {{ $orgSummary['total_staff'] }} {{ $sw ? 'Watumishi' : 'Staff' }}
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs no-print">
            @if($canManageOrg)
                <a href="{{ route('settings.center.show', 'organization') }}"
                   class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold">
                    {{ $sw ? 'Idara & Vyeo' : 'Departments & Positions' }}
                </a>
                <a href="{{ route('settings.center.show', 'users') }}"
                   class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold">
                    {{ $sw ? 'Simamia Watumishi' : 'Manage Staff' }}
                </a>
            @endif
            <button type="button" onclick="window.print()"
                    class="px-3.5 py-2 rounded-lg bg-[#0F172A] hover:bg-slate-800 text-white font-bold cursor-pointer">
                {{ $sw ? 'Chapisha A4' : 'Print Chart' }}
            </button>
        </div>
    </div>

    {{-- 4 Compact Structure KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $sw ? 'Watumishi Kwenye Mti' : 'Staff in Structure' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $orgSummary['total_staff'] }}</span>
                <span class="text-[11px] text-slate-500">{{ $orgSummary['roots_count'] }} {{ $sw ? 'viongozi wa juu' : 'top root(s)' }}</span>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0D9488]">{{ $sw ? 'Ngazi za Uongozi' : 'Reporting Levels' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0D9488]">{{ $orgSummary['depth_levels'] }}</span>
                <span class="text-[11px] text-slate-500">{{ $sw ? 'ngazi hai' : 'active tiers' }}</span>
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $sw ? 'Idara Hai' : 'Active Departments' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono text-[#0F172A]">{{ $orgSummary['departments_count'] }}</span>
                <span class="text-[11px] text-slate-500">{{ $departments->count() }} {{ $sw ? 'jumla' : 'total' }}</span>
            </div>
        </div>
        <div class="bg-white border {{ $orgSummary['unlinked_count'] > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200' }} rounded-xl p-3.5">
            <div class="text-[11px] font-semibold uppercase tracking-wide {{ $orgSummary['unlinked_count'] > 0 ? 'text-amber-700' : 'text-slate-500' }}">{{ $sw ? 'Bila Msimamizi' : 'Missing Manager' }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold font-mono {{ $orgSummary['unlinked_count'] > 0 ? 'text-amber-700' : 'text-emerald-600' }}">{{ $orgSummary['unlinked_count'] }}</span>
                <span class="text-[11px] text-slate-500">{{ $orgSummary['unlinked_count'] > 0 ? ($sw ? 'Weka ripoti' : 'Needs link') : ($sw ? 'Kamili' : 'Complete') }}</span>
            </div>
        </div>
    </div>

    {{-- Toolbar: View Tabs + Filters + Zoom/Search --}}
    <div class="bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center justify-between gap-2.5 text-xs no-print">
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg bg-slate-100 p-0.5 font-semibold">
                <button type="button" id="orgTabTree" onclick="switchOrgView('tree')"
                        class="px-3 py-1.5 rounded-md cursor-pointer transition {{ $viewMode === 'tree' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ $sw ? 'Mti wa Uongozi' : 'Visual Org Tree' }}
                </button>
                <button type="button" id="orgTabList" onclick="switchOrgView('list')"
                        class="px-3 py-1.5 rounded-md cursor-pointer transition {{ $viewMode === 'list' ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ $sw ? 'Orodha ya Kuripoti' : 'Reporting Directory' }}
                </button>
            </div>

            <form method="GET" action="{{ route('organization.structure') }}" class="flex flex-wrap items-center gap-2">
                <select name="department_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                    <option value="">{{ $sw ? 'Idara Zote' : 'All Departments' }}</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->id }}" @selected($selectedDepartmentId === $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
                @if($centres->isNotEmpty())
                    <select name="centre_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <option value="">{{ $sw ? 'Vituo Vyote' : 'All Centres' }}</option>
                        @foreach($centres as $c)
                            <option value="{{ $c->id }}" @selected($selectedCentreId === $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($selectedDepartmentId || $selectedCentreId)
                    <a href="{{ route('organization.structure') }}" class="text-[#0F766E] font-semibold underline px-1">{{ $sw ? 'Futa' : 'Clear' }}</a>
                @endif
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="search" id="orgSearchInput" oninput="filterOrgNodes(this.value)"
                   placeholder="{{ $sw ? 'Tafuta jina au cheo...' : 'Search name or title...' }}"
                   class="w-44 sm:w-52 rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#0D9488]">
            <div id="orgTreeControls" class="inline-flex items-center gap-1 {{ $viewMode === 'list' ? 'hidden' : '' }}">
                <button type="button" onclick="setAllOrgBranches(true)" class="px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold cursor-pointer">{{ $sw ? 'Fungua Zote' : 'Expand' }}</button>
                <button type="button" onclick="setAllOrgBranches(false)" class="px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold cursor-pointer">{{ $sw ? 'Funga' : 'Collapse' }}</button>
                <button type="button" onclick="adjustOrgZoom(-0.1)" class="w-7 h-7 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold cursor-pointer" title="Zoom Out">&minus;</button>
                <button type="button" onclick="adjustOrgZoom(0)" id="orgZoomLabel" class="px-2 h-7 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-mono text-[11px] font-bold cursor-pointer">100%</button>
                <button type="button" onclick="adjustOrgZoom(0.1)" class="w-7 h-7 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold cursor-pointer" title="Zoom In">+</button>
            </div>
        </div>
    </div>

    {{-- Hierarchy Legend --}}
    <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600 px-1">
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#0F172A]"></span>{{ $sw ? 'Uongozi Mkuu' : 'Executive' }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#0D9488]"></span>{{ $sw ? 'Menejimenti Kuu' : 'General Management' }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-sky-600"></span>{{ $sw ? 'Mkuu wa Idara' : 'Dept Management' }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-indigo-600"></span>{{ $sw ? 'Usimamizi wa Kituo' : 'Centre Management' }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>{{ $sw ? 'Msimamizi' : 'Supervision' }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-400"></span>{{ $sw ? 'Mtumishi' : 'Staff' }}</span>
    </div>

    {{-- VIEW 1: Visual Interactive Org Tree --}}
    <div id="orgTreePanel" class="{{ $viewMode === 'list' ? 'hidden' : '' }} bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto p-6 min-h-[380px]" style="background-image: radial-gradient(#E2E8F0 1px, transparent 1px); background-size: 20px 20px;">
            @if(empty($orgRoots))
                <x-empty-state title="{{ $sw ? 'Hakuna watumishi wanaolingana na kichujio hiki.' : 'No staff match the selected filters.' }}" />
            @else
                <div id="orgZoomCanvas" class="org-tree inline-block min-w-full origin-top-left transition-transform duration-150">
                    <ul>
                        @foreach($orgRoots as $rootNode)
                            @include('organization.partials.org-node', ['node' => $rootNode, 'canManageOrg' => $canManageOrg])
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    {{-- VIEW 2: Reporting Chain Directory Table --}}
    <div id="orgListPanel" class="{{ $viewMode === 'list' ? '' : 'hidden' }} bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 border-b border-slate-200 uppercase text-[11px] text-slate-500 font-semibold">
                    <tr>
                        <th class="px-4 py-2.5">{{ $sw ? 'Mtumishi' : 'Staff Member' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Cheo & Ngazi' : 'Position & Tier' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Idara' : 'Department' }}</th>
                        <th class="px-3 py-2.5">{{ $sw ? 'Anareport Kwa (Mkuu Wake)' : 'Reports To (Superior)' }}</th>
                        <th class="px-3 py-2.5 text-center">{{ $sw ? 'Walio Chini Yake' : 'Direct Reports' }}</th>
                        @if($canManageOrg)
                            <th class="px-4 py-2.5 text-right no-print">{{ $sw ? 'Hatua' : 'Action' }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="orgDirectoryBody">
                    @forelse($orgFlat as $row)
                        <tr class="hover:bg-slate-50/70" data-org-row="{{ strtolower($row['name'].' '.$row['position_title'].' '.$row['department_name'].' '.$row['manager_name'].' '.$row['role_label']) }}">
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-[#0F172A]">{{ $row['name'] }}</div>
                                <div class="font-mono text-[10.5px] text-slate-500">{{ $row['email'] }}</div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-[#0F766E]">{{ $row['position_title'] }}</div>
                                <div class="text-[10px] uppercase font-bold text-slate-500">{{ $row['level_label'] }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $row['department_name'] }}</td>
                            <td class="px-3 py-2.5">
                                @if($row['manager_name'])
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-[#0F172A] font-semibold">
                                        &uarr; {{ $row['manager_name'] }}
                                    </span>
                                @elseif($row['hierarchy_level'] === 'executive')
                                    <span class="px-2 py-0.5 rounded-md bg-[#0F172A] text-white text-[10.5px] font-bold">{{ $sw ? 'Kiongozi Mkuu (Juu)' : 'Top Executive (Root)' }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 text-[10.5px] font-semibold">{{ $sw ? 'Hajaunganishwa' : 'Not Assigned' }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono font-bold text-[#0F172A]">{{ $row['direct_reports_count'] }}</td>
                            @if($canManageOrg)
                                <td class="px-4 py-2.5 text-right no-print">
                                    <button type="button"
                                            onclick="openOrgEditModal(this)"
                                            data-action="{{ route('organization.structure.reporting', $row['id']) }}"
                                            data-user-id="{{ $row['id'] }}"
                                            data-user-name="{{ $row['name'] }}"
                                            data-manager-id="{{ $row['reports_to_user_id'] ?? '' }}"
                                            data-department-id="{{ $row['department_id'] ?? '' }}"
                                            data-position-id="{{ $row['position_id'] ?? '' }}"
                                            class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[#0F172A] font-semibold cursor-pointer">
                                        {{ $sw ? 'Badilisha' : 'Edit Line' }}
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6"><x-empty-state title="{{ $sw ? 'Hakuna watumishi.' : 'No staff found.' }}" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canManageOrg)
    {{-- Centered Pop-Up Modal: Edit Live Reporting Line --}}
    <div id="editReportingModal" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="editReportingTitle">
        <div onclick="closeOrgEditModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[1px]"></div>
        <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 bg-[#0F172A] text-white flex items-center justify-between gap-2">
                <div>
                    <h2 id="editReportingTitle" class="text-sm font-extrabold">{{ $sw ? 'Badilisha Mstari wa Kuripoti' : 'Update Reporting Line' }}</h2>
                    <div id="editReportingSubtitle" class="text-[11px] text-teal-300 font-semibold"></div>
                </div>
                <button type="button" onclick="closeOrgEditModal()" class="w-8 h-8 rounded-lg text-slate-300 hover:bg-white/10 flex items-center justify-center cursor-pointer">&times;</button>
            </div>
            <form id="editReportingForm" method="POST" action="" class="p-5 space-y-3.5 text-xs">
                @csrf
                <div>
                    <label for="orgReportsTo" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Anareport Kwa (Mkuu Wake)' : 'Reports To (Direct Superior)' }}</label>
                    <select id="orgReportsTo" name="reports_to_user_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="">{{ $sw ? '— Hakuna (Kiongozi wa Juu / Root) —' : '— None (Top Executive / Root) —' }}</option>
                        @foreach($allActiveStaff as $mgr)
                            <option value="{{ $mgr->id }}">{{ $mgr->name }} ({{ $mgr->roleLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="orgDeptSelect" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Idara' : 'Department' }}</label>
                    <select id="orgDeptSelect" name="department_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="">{{ $sw ? '— Chagua Idara —' : '— Select Department —' }}</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="orgPosSelect" class="block font-semibold text-slate-700 mb-1">{{ $sw ? 'Cheo / Nafasi' : 'Position & Hierarchy Level' }}</label>
                    <select id="orgPosSelect" name="position_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="">{{ $sw ? '— Chagua Cheo —' : '— Select Position —' }}</option>
                        @foreach($positions as $p)
                            <option value="{{ $p->id }}">{{ $p->title }} ({{ strtoupper(str_replace('_', ' ', $p->hierarchy_level)) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeOrgEditModal()" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold cursor-pointer">{{ $sw ? 'Ghairi' : 'Cancel' }}</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0D9488] hover:bg-[#0F766E] text-white font-bold cursor-pointer">{{ $sw ? 'Hifadhi Muundo' : 'Save Reporting Line' }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

<script>
let orgZoom = 1;

function switchOrgView(mode) {
    const isTree = mode === 'tree';
    document.getElementById('orgTreePanel').classList.toggle('hidden', !isTree);
    document.getElementById('orgListPanel').classList.toggle('hidden', isTree);
    document.getElementById('orgTreeControls').classList.toggle('hidden', !isTree);
    const tBtn = document.getElementById('orgTabTree');
    const lBtn = document.getElementById('orgTabList');
    tBtn.className = 'px-3 py-1.5 rounded-md cursor-pointer transition ' + (isTree ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900');
    lBtn.className = 'px-3 py-1.5 rounded-md cursor-pointer transition ' + (!isTree ? 'bg-[#0F172A] text-white' : 'text-slate-600 hover:text-slate-900');
}

function toggleOrgBranch(btn) {
    const li = btn.closest('li.org-branch');
    const ul = li ? li.querySelector(':scope > ul.org-children') : null;
    if (!ul) return;
    const collapsed = ul.classList.toggle('org-collapsed');
    btn.innerHTML = collapsed ? '+' : '&minus;';
    btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
}

function setAllOrgBranches(expand) {
    document.querySelectorAll('#orgZoomCanvas ul.org-children').forEach(ul => {
        ul.classList.toggle('org-collapsed', !expand);
    });
    document.querySelectorAll('#orgZoomCanvas button[aria-expanded]').forEach(btn => {
        btn.innerHTML = expand ? '&minus;' : '+';
        btn.setAttribute('aria-expanded', expand ? 'true' : 'false');
    });
}

function adjustOrgZoom(delta) {
    orgZoom = delta === 0 ? 1 : Math.min(1.4, Math.max(0.6, +(orgZoom + delta).toFixed(2)));
    const canvas = document.getElementById('orgZoomCanvas');
    if (canvas) {
        canvas.style.transform = `scale(${orgZoom})`;
    }
    const label = document.getElementById('orgZoomLabel');
    if (label) {
        label.textContent = Math.round(orgZoom * 100) + '%';
    }
}

function filterOrgNodes(raw) {
    const q = (raw || '').trim().toLowerCase();
    document.querySelectorAll('#orgZoomCanvas [data-org-node]').forEach(li => {
        const card = li.querySelector(':scope > .org-card');
        if (!card) return;
        const match = q !== '' && (li.dataset.orgSearch || '').includes(q);
        card.classList.toggle('org-card-highlight', match);
        card.style.opacity = (q === '' || match) ? '' : '0.35';
    });
    document.querySelectorAll('#orgDirectoryBody tr[data-org-row]').forEach(tr => {
        tr.classList.toggle('hidden', q !== '' && !(tr.dataset.orgRow || '').includes(q));
    });
}

function openOrgEditModal(btn) {
    const modal = document.getElementById('editReportingModal');
    if (!modal) return;
    const userId = btn.dataset.userId || '';
    document.getElementById('editReportingForm').action = btn.dataset.action || '';
    document.getElementById('editReportingSubtitle').textContent = btn.dataset.userName || '';
    const mgrSel = document.getElementById('orgReportsTo');
    Array.from(mgrSel.options).forEach(opt => {
        opt.disabled = opt.value !== '' && opt.value === userId;
    });
    mgrSel.value = btn.dataset.managerId || '';
    document.getElementById('orgDeptSelect').value = btn.dataset.departmentId || '';
    document.getElementById('orgPosSelect').value = btn.dataset.positionId || '';
    modal.classList.remove('hidden');
}

function closeOrgEditModal() {
    const modal = document.getElementById('editReportingModal');
    if (modal) modal.classList.add('hidden');
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeOrgEditModal();
});
</script>
@endsection
