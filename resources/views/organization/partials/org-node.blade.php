@php
    $sw = app()->getLocale() === 'sw';
    $accentMap = [
        'executive' => ['bar' => 'bg-[#0F172A]', 'badge' => 'bg-[#0F172A] text-white', 'ring' => 'border-[#0F172A]/30'],
        'general_management' => ['bar' => 'bg-[#0D9488]', 'badge' => 'bg-teal-50 text-[#0F766E] border border-teal-200', 'ring' => 'border-teal-300/80'],
        'department_management' => ['bar' => 'bg-sky-600', 'badge' => 'bg-sky-50 text-sky-700 border border-sky-200', 'ring' => 'border-sky-200'],
        'centre_management' => ['bar' => 'bg-indigo-600', 'badge' => 'bg-indigo-50 text-indigo-700 border border-indigo-200', 'ring' => 'border-indigo-200'],
        'supervision' => ['bar' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-800 border border-amber-200', 'ring' => 'border-amber-200'],
        'staff' => ['bar' => 'bg-slate-400', 'badge' => 'bg-slate-100 text-slate-700 border border-slate-200', 'ring' => 'border-slate-200'],
    ];
    $tone = $accentMap[$node['hierarchy_level']] ?? $accentMap['staff'];
    $hasChildren = ! empty($node['children']);
    $initials = collect(explode(' ', trim($node['name'])))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $searchText = strtolower($node['name'].' '.$node['position_title'].' '.$node['department_name'].' '.$node['role_label'].' '.$node['email']);
@endphp

<li class="org-branch" data-org-node data-org-search="{{ $searchText }}">
    <div class="org-card group inline-flex flex-col text-left w-[224px] rounded-xl bg-white border {{ $tone['ring'] }} shadow-xs hover:shadow-md transition overflow-hidden {{ ! $node['is_active'] ? 'opacity-65' : '' }}">
        <div class="h-1.5 w-full {{ $tone['bar'] }}"></div>
        <div class="p-3 space-y-2">
            <div class="flex items-start gap-2.5">
                <div class="w-8 h-8 rounded-lg {{ $tone['bar'] }} text-white font-extrabold text-[11px] flex items-center justify-center shrink-0">
                    {{ $initials ?: 'U' }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-extrabold text-[#0F172A] leading-snug truncate" title="{{ $node['name'] }}">{{ $node['name'] }}</div>
                    <div class="text-[11px] font-semibold text-[#0F766E] leading-tight truncate" title="{{ $node['position_title'] }}">{{ $node['position_title'] }}</div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1">
                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-bold uppercase tracking-wide {{ $tone['badge'] }}">{{ $node['level_label'] }}</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9.5px] font-semibold truncate max-w-[125px]" title="{{ $node['department_name'] }}">{{ $node['department_name'] }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-1 text-[9.5px] font-mono">
                @if($node['is_global'])
                    <span class="px-1.5 py-0.5 rounded bg-[#0F172A]/8 text-[#0F172A] font-bold">HQ ALL</span>
                @elseif(!empty($node['centres']))
                    @foreach($node['centres'] as $c)
                        <span class="px-1.5 py-0.5 rounded bg-teal-50 text-[#0F766E] border border-teal-200 font-bold" title="{{ $c['name'] }}">{{ $c['code'] }}</span>
                    @endforeach
                @else
                    <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200">{{ $sw ? 'Hana kituo' : 'No centre' }}</span>
                @endif
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-1.5 text-[10px]">
                <span class="font-mono font-semibold text-slate-500">
                    @if($hasChildren)
                        {{ $node['direct_reports_count'] }} {{ $sw ? 'chini yake' : ($node['direct_reports_count'] === 1 ? 'report' : 'reports') }}
                        @if($node['total_subordinates_count'] > $node['direct_reports_count'])
                            <span class="text-slate-400">({{ $node['total_subordinates_count'] }})</span>
                        @endif
                    @else
                        {{ $sw ? 'Ngazi ya mwisho' : 'Individual' }}
                    @endif
                </span>
                <div class="flex items-center gap-1 no-print">
                    @if($canManageOrg)
                        <button type="button"
                                onclick="openOrgEditModal(this)"
                                data-action="{{ route('organization.structure.reporting', $node['id']) }}"
                                data-user-id="{{ $node['id'] }}"
                                data-user-name="{{ $node['name'] }}"
                                data-manager-id="{{ $node['reports_to_user_id'] ?? '' }}"
                                data-department-id="{{ $node['department_id'] ?? '' }}"
                                data-position-id="{{ $node['position_id'] ?? '' }}"
                                class="px-1.5 py-0.5 rounded border border-slate-200 hover:border-[#0D9488] hover:text-[#0F766E] text-slate-600 font-semibold cursor-pointer"
                                title="{{ $sw ? 'Badilisha anayereport kwake' : 'Edit reporting line' }}">
                            {{ $sw ? 'Hariri' : 'Edit' }}
                        </button>
                    @endif
                    @if($hasChildren)
                        <button type="button"
                                onclick="toggleOrgBranch(this)"
                                aria-expanded="true"
                                class="w-5 h-5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold flex items-center justify-center cursor-pointer"
                                title="{{ $sw ? 'Funga/Fungua tawi' : 'Collapse/Expand branch' }}">
                            &minus;
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($hasChildren)
        <ul class="org-children">
            @foreach($node['children'] as $child)
                @include('organization.partials.org-node', ['node' => $child, 'canManageOrg' => $canManageOrg])
            @endforeach
        </ul>
    @endif
</li>
