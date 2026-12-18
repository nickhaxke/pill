{{-- Role-Adaptive Primary Navigation (Max 4-9 Items Per Role) --}}
@php
    $isCounsellorRole = $role === \App\Enums\UserRole::Counsellor || $role === \App\Enums\UserRole::ProgramManager;
@endphp

<a href="{{ route('dashboard') }}" class="{{ $navLink(request()->routeIs('dashboard')) }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
    <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
    <span>{{ __('shms.nav_dashboard') }}</span>
</a>

@if($role === \App\Enums\UserRole::Cook)
    {{-- Cook Workspace: 4 Focused Items Only --}}
    <a href="{{ route('kitchen.meals') }}" class="{{ $navLink(request()->routeIs('kitchen.*')) }}" @if(request()->routeIs('kitchen.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h18M5 7h14l-1 13H6L5 7z"/></svg>
        <span>{{ __('shms.nav_meals') }}</span>
    </a>
    <a href="{{ route('inventory.index', ['category' => 'kitchen_food']) }}" class="{{ $navLink(request()->routeIs('inventory.*')) }}" @if(request()->routeIs('inventory.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        <span>{{ __('shms.nav_inventory') }}</span>
    </a>
    <a href="{{ route('requisitions.index') }}" class="{{ $navLink(request()->routeIs('requisitions.*') || request()->routeIs('maintenance.*')) }}" @if(request()->routeIs('requisitions.*') || request()->routeIs('maintenance.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1m9-5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ __('shms.nav_requisitions') }}</span>
    </a>
@elseif($role === \App\Enums\UserRole::Accountant)
    {{-- Accountant Workspace: Pure Finance & Billing (Zero Clinical Clutter) --}}
    <a href="{{ route('clients.index') }}" class="{{ $navLink(request()->routeIs('clients.*')) }}" @if(request()->routeIs('clients.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        <span>{{ __('shms.nav_clients') }}</span>
    </a>
    <a href="{{ route('billing.index') }}" class="{{ $navLink(request()->routeIs('billing.index') || request()->routeIs('billing.receipt')) }}" @if(request()->routeIs('billing.index') || request()->routeIs('billing.receipt')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        <span>{{ __('shms.nav_billing') }}</span>
    </a>
    <a href="{{ route('billing.tariffs') }}" class="{{ $navLink(request()->routeIs('billing.tariffs*')) }}" @if(request()->routeIs('billing.tariffs*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
        <span>{{ __('shms.nav_tariffs') }}</span>
    </a>
    <a href="{{ route('requisitions.index') }}" class="{{ $navLink(request()->routeIs('requisitions.*')) }}" @if(request()->routeIs('requisitions.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1m9-5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ __('shms.nav_requisitions') }}</span>
    </a>
    <a href="{{ route('reports.hub') }}" class="{{ $navLink(request()->routeIs('reports.*')) }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span>{{ __('shms.nav_reports') }}</span>
    </a>
@elseif($role->isClinical() || $role === \App\Enums\UserRole::ProgramManager)
    {{-- Clinical & Recovery Specialists: Focused Clinical & Client Menu --}}
    <a href="{{ route('clients.index') }}" class="{{ $navLink(request()->routeIs('clients.*')) }}" @if(request()->routeIs('clients.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        <span>{{ __('shms.nav_clients') }}</span>
    </a>

    @if($role->canAccessDoctorWorkspace())
        <a href="{{ route('clinical.doctor') }}" class="{{ $navLink(request()->routeIs('clinical.doctor*')) }}" @if(request()->routeIs('clinical.doctor*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-3-3v6m-7 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <span>{{ __('shms.nav_doctor') }}</span>
        </a>
    @endif

    @if($role->canAccessNurseWorkspace())
        <a href="{{ route('clinical.nurse') }}" class="{{ $navLink(request()->routeIs('clinical.nurse*')) }}" @if(request()->routeIs('clinical.nurse*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            <span>{{ __('shms.nav_nurse') }}</span>
        </a>
    @endif

    @if($role->canAccessPsychologistWorkspace())
        <a href="{{ route('clinical.psychologist') }}" class="{{ $navLink(request()->routeIs('clinical.psychologist*')) }}" @if(request()->routeIs('clinical.psychologist*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            <span>{{ $isCounsellorRole ? __('shms.nav_counsellor') : __('shms.nav_psychologist') }}</span>
        </a>
    @endif

    @if($role->canWriteDailyOps())
        <a href="{{ route('operations.sessions') }}" class="{{ $navLink(request()->routeIs('operations.*')) }}" @if(request()->routeIs('operations.*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
            <span>{{ $role === \App\Enums\UserRole::ProgramManager ? __('shms.nav_house_ops') : __('shms.nav_sessions') }}</span>
        </a>
    @endif

    @if($role === \App\Enums\UserRole::Nurse)
        <a href="{{ route('inventory.index', ['category' => 'pharmacy_medical']) }}" class="{{ $navLink(request()->routeIs('inventory.*')) }}" @if(request()->routeIs('inventory.*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            <span>{{ __('shms.nav_inventory') }}</span>
        </a>
    @endif

    <a href="{{ route('reports.hub') }}" class="{{ $navLink(request()->routeIs('reports.*')) }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span>{{ __('shms.nav_reports') }}</span>
    </a>
@else
    {{-- HQ Management & Centre Supervisors: Consolidated Software Modules --}}
    @if($role->canManageAdmissions())
        <a href="{{ route('reception.index') }}" class="{{ $navLink(request()->routeIs('reception.*') || request()->routeIs('admissions.*')) }}" @if(request()->routeIs('reception.*') || request()->routeIs('admissions.*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            <span>{{ __('shms.nav_reception') }}</span>
        </a>
    @endif

    <a href="{{ route('clients.index') }}" class="{{ $navLink(request()->routeIs('clients.*')) }}" @if(request()->routeIs('clients.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        <span>{{ __('shms.nav_clients') }}</span>
    </a>

    @if($role->canAccessDoctorWorkspace() || $role->canAccessNurseWorkspace() || $role->canAccessPsychologistWorkspace())
        <a href="{{ route('clinical.doctor') }}" class="{{ $navLink(request()->routeIs('clinical.*')) }}" @if(request()->routeIs('clinical.*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            <span>{{ __('shms.nav_clinical') }}</span>
        </a>
    @endif

    @if($role->canWriteDailyOps())
        <a href="{{ route('operations.roll-call') }}" class="{{ $navLink(request()->routeIs('operations.*')) }}" @if(request()->routeIs('operations.*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ __('shms.nav_house_ops') }}</span>
        </a>
    @endif

    @if($role->canManageBilling())
        <a href="{{ route('billing.index') }}" class="{{ $navLink(request()->routeIs('billing.*') || request()->routeIs('requisitions.*')) }}" @if(request()->routeIs('billing.*') || request()->routeIs('requisitions.*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            <span>{{ __('shms.nav_finance') }}</span>
        </a>
    @endif

    <a href="{{ route('inventory.index') }}" class="{{ $navLink(request()->routeIs('inventory.*') || request()->routeIs('kitchen.*') || request()->routeIs('maintenance.*') || (!$role->canManageBilling() && request()->routeIs('requisitions.*'))) }}" @if(request()->routeIs('inventory.*') || request()->routeIs('kitchen.*') || request()->routeIs('maintenance.*') || (!$role->canManageBilling() && request()->routeIs('requisitions.*'))) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        <span>{{ __('shms.nav_supply') }}</span>
    </a>

    <a href="{{ route('reports.hub') }}" class="{{ $navLink(request()->routeIs('reports.*')) }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
        <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span>{{ __('shms.nav_reports') }}</span>
    </a>

    @if($role->canManageGovernance())
        <a href="{{ route('admin.users') }}" class="{{ $navLink(request()->routeIs('admin.*') || request()->routeIs('settings.*')) }}" @if(request()->routeIs('admin.*') || request()->routeIs('settings.*')) aria-current="page" @endif>
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>
            <span>{{ __('shms.nav_admin') }}</span>
        </a>
    @endif
@endif
