@php
    $subItems = [];

    if ((request()->routeIs('reception.*') || request()->routeIs('admissions.*')) && $role->canManageAdmissions()) {
        $subItems = [
            ['label' => __('shms.nav_reception'), 'url' => route('reception.index'), 'active' => request()->routeIs('reception.*')],
            ['label' => __('shms.nav_admissions'), 'url' => route('admissions.create'), 'active' => request()->routeIs('admissions.*')],
        ];
    } elseif (request()->routeIs('operations.*') && $role->canWriteDailyOps()) {
        $subItems = [
            ['label' => __('shms.nav_roll_call'), 'url' => route('operations.roll-call'), 'active' => request()->routeIs('operations.roll-call*')],
            ['label' => __('shms.nav_sessions'), 'url' => route('operations.sessions'), 'active' => request()->routeIs('operations.sessions*')],
            ['label' => __('shms.nav_incidents'), 'url' => route('operations.incidents'), 'active' => request()->routeIs('operations.incidents*')],
            ['label' => __('shms.nav_visitors'), 'url' => route('operations.visitors'), 'active' => request()->routeIs('operations.visitors*')],
            ['label' => __('shms.nav_handover'), 'url' => route('operations.handover'), 'active' => request()->routeIs('operations.handover*')],
        ];
    } elseif (request()->routeIs('clinical.*')) {
        // Clinical-specialist roles already have each workspace in their sidebar; only consolidated
        // roles (e.g. Top Director) need the sub-tab strip to switch between clinical workspaces.
        if (! $role->isClinical()) {
            if ($role->canAccessDoctorWorkspace()) {
                $subItems[] = ['label' => __('shms.nav_doctor'), 'url' => route('clinical.doctor'), 'active' => request()->routeIs('clinical.doctor*')];
            }
            if ($role->canAccessNurseWorkspace()) {
                $subItems[] = ['label' => __('shms.nav_nurse'), 'url' => route('clinical.nurse'), 'active' => request()->routeIs('clinical.nurse*')];
            }
            if ($role->canAccessPsychologistWorkspace()) {
                $psychLabel = ($role === \App\Enums\UserRole::Counsellor || $role === \App\Enums\UserRole::ProgramManager)
                    ? __('shms.nav_counsellor')
                    : __('shms.nav_psychologist');
                $subItems[] = ['label' => $psychLabel, 'url' => route('clinical.psychologist'), 'active' => request()->routeIs('clinical.psychologist*')];
            }
        }
    } elseif ((request()->routeIs('billing.*') || (request()->routeIs('requisitions.*') && $role->canManageBilling())) && $role->canManageBilling()) {
        $subItems = [
            ['label' => __('shms.nav_billing'), 'url' => route('billing.index'), 'active' => request()->routeIs('billing.index') || request()->routeIs('billing.receipt')],
            ['label' => __('shms.nav_tariffs'), 'url' => route('billing.tariffs'), 'active' => request()->routeIs('billing.tariffs*')],
            ['label' => __('shms.nav_requisitions'), 'url' => route('requisitions.index'), 'active' => request()->routeIs('requisitions.*')],
        ];
    } elseif (request()->routeIs('kitchen.*') || request()->routeIs('inventory.*') || request()->routeIs('maintenance.*') || (request()->routeIs('requisitions.*') && !$role->canManageBilling())) {
        if ($role->canManageKitchen()) {
            $subItems[] = ['label' => __('shms.nav_meals'), 'url' => route('kitchen.meals'), 'active' => request()->routeIs('kitchen.*')];
        }
        if ($role->canAccessInventory()) {
            $subItems[] = ['label' => __('shms.nav_inventory'), 'url' => route('inventory.index'), 'active' => request()->routeIs('inventory.*')];
        }
        if ($role !== \App\Enums\UserRole::Cook) {
            $subItems[] = ['label' => __('shms.nav_maintenance'), 'url' => route('maintenance.index'), 'active' => request()->routeIs('maintenance.*')];
        }
        if (!$role->canManageBilling() && $role !== \App\Enums\UserRole::Cook) {
            $subItems[] = ['label' => __('shms.nav_requisitions'), 'url' => route('requisitions.index'), 'active' => request()->routeIs('requisitions.*')];
        }
    } elseif ((request()->routeIs('admin.*') || request()->routeIs('settings.*')) && $role->canManageGovernance()) {
        $subItems = [
            ['label' => __('shms.nav_users'), 'url' => route('admin.users'), 'active' => request()->routeIs('admin.users*')],
            ['label' => __('shms.nav_settings'), 'url' => route('settings.index'), 'active' => request()->routeIs('settings.*')],
            ['label' => __('shms.nav_audit'), 'url' => route('admin.audit'), 'active' => request()->routeIs('admin.audit*')],
        ];
    }
@endphp

@if(count($subItems) > 1)
    <div class="bg-white border-b border-slate-200/80 px-4 lg:px-6 flex items-center gap-1 overflow-x-auto shrink-0 no-print">
        @foreach($subItems as $item)
            <a href="{{ $item['url'] }}"
               class="px-3 py-2 text-xs font-semibold border-b-2 whitespace-nowrap transition {{ $item['active'] ? 'border-[#0D9488] text-[#0F766E]' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}">
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
@endif
