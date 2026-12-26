<?php

namespace App\Services;

use App\Models\User;

class AuthorizationService
{
    /** @var array<int, string> */
    public const CLINICAL_CHART_PERMISSIONS = [
        'clinical.doctor',
        'clinical.nurse',
        'clinical.psychology',
        'clinical.counselling',
    ];

    /**
     * Check whether a user has a granular permission slug across their explicitly
     * assigned active roles in `user_role -> role_permission`.
     *
     * Legacy enum fallback is permanently removed (deny-by-default).
     */
    public function hasPermission(User $user, string $permissionSlug): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($permissionSlug === 'clinical.lab_tab') {
            return $this->canViewClinicalChart($user);
        }

        return $user->roles()
            ->where('roles.is_active', true)
            ->whereHas('permissions', fn ($q) => $q->where('slug', $permissionSlug))
            ->exists();
    }

    /**
     * Check if the user has at least one of the given permission slugs.
     *
     * @param  array<int, string>  $permissionSlugs
     */
    public function hasAnyPermission(User $user, array $permissionSlugs): bool
    {
        if (! $user->is_active || empty($permissionSlugs)) {
            return false;
        }

        $expanded = [];
        foreach ($permissionSlugs as $slug) {
            if ($slug === 'clinical.lab_tab') {
                $expanded = array_merge($expanded, self::CLINICAL_CHART_PERMISSIONS);
            } else {
                $expanded[] = $slug;
            }
        }

        return $user->roles()
            ->where('roles.is_active', true)
            ->whereHas('permissions', fn ($q) => $q->whereIn('slug', array_values(array_unique($expanded))))
            ->exists();
    }

    /**
     * Resolve all effective permission slugs for a user strictly from the union
     * of explicitly assigned active DB roles (`user_role -> role_permission`).
     *
     * @return array<string, true>
     */
    public function effectivePermissions(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }

        $dbSlugs = $user->roles()
            ->where('roles.is_active', true)
            ->join('role_permission', 'roles.id', '=', 'role_permission.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
            ->distinct()
            ->pluck('permissions.slug')
            ->all();

        $granted = [];
        foreach ($dbSlugs as $slug) {
            $granted[(string) $slug] = true;
        }

        // Derive legacy virtual clinical.lab_tab ONLY when an explicit clinical chart permission is granted
        if ($this->canViewClinicalChart($user, $granted)) {
            $granted['clinical.lab_tab'] = true;
        }

        return $granted;
    }

    /**
     * House Operations visibility (daily roll call, classes/sessions, behavior incidents).
     * Strictly separated from Clinical PHI.
     */
    public function canViewHouseOps(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        return isset($p['operations.write']) || isset($p['operations.override']);
    }

    /**
     * Clinical PHI chart visibility (medical consultations, labs, vitals, MAR, PIMIFO assessment, therapy).
     * NEVER granted by operations.write, aftercare.view, or executive/management status.
     */
    public function canViewClinicalChart(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        foreach (self::CLINICAL_CHART_PERMISSIONS as $slug) {
            if (isset($p[$slug])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Non-confidential ITP oversight visibility (Program Manager, House Manager, or Clinical Team).
     * Does NOT grant clinical PHI access to non-clinical managers.
     */
    public function canViewProgramItp(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        return isset($p['program.itp.view']) || $this->canViewClinicalChart($user, $p);
    }

    /**
     * Section W multi-disciplinary ITP sign-off authority.
     */
    public function canSignProgramItp(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        return isset($p['program.itp.sign']);
    }

    /**
     * Access to Psychology or Addiction Counselling workspace/sessions.
     */
    public function canAccessPsychologyOrCounselling(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        return isset($p['clinical.psychology']) || isset($p['clinical.counselling']);
    }

    /**
     * Confidential psychotherapy notes access.
     * Strictly requires explicit `clinical.confidential`.
     * `clinical.confidential.break_glass` alone NEVER grants read access in Phase 2A.
     */
    public function canViewConfidentialPsychNotes(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        return isset($p['clinical.confidential']);
    }

    /**
     * @deprecated Use canViewClinicalChart() or canViewHouseOps().
     * Preserved strictly as an alias to canViewClinicalChart() so no caller can leak PHI.
     */
    public function canViewClinicalRecords(User $user, ?array $perms = null): bool
    {
        return $this->canViewClinicalChart($user, $perms);
    }

    /**
     * Resolve centre IDs where this user is authorized for clinical PHI access.
     * Global roles NEVER bypass clinical centre scope: clinical access is restricted
     * strictly to explicitly assigned centres in `centre_user` or clinical `user_role.centre_id`.
     *
     * @return array<int, int>
     */
    public function accessibleClinicalCentreIds(User $user): array
    {
        if (! $user->is_active || ! $this->canViewClinicalChart($user)) {
            return [];
        }

        // 1. Centres explicitly bound on active clinical role assignments in `user_role`
        $roleCentres = $user->roles()
            ->where('roles.is_active', true)
            ->whereHas('permissions', fn ($q) => $q->whereIn('slug', self::CLINICAL_CHART_PERMISSIONS))
            ->whereNotNull('user_role.centre_id')
            ->pluck('user_role.centre_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // 2. Centres explicitly assigned to this user in `centre_user` (active centres only)
        $assignedCentres = $user->centres()
            ->where('centres.is_active', true)
            ->pluck('centres.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // If the user's primary role is global (e.g., manager/program_manager given a secondary clinical role),
        // NEVER expand clinical access to all centres — restrict strictly to explicitly assigned centres.
        $combined = array_values(array_unique(array_merge($assignedCentres, $roleCentres)));

        return $combined;
    }

    /**
     * Enforce strict centre isolation on clinical PHI endpoints.
     * Global roles CANNOT bypass clinical centre scope.
     */
    public function assertClinicalCentreScope(User $user, ?int $centreId): void
    {
        abort_unless($this->canViewClinicalChart($user), 403, 'Clinical records are restricted.');
        abort_if($centreId === null, 403, 'Clinical record is missing centre scope.');

        $allowed = $this->accessibleClinicalCentreIds($user);
        abort_unless(in_array($centreId, $allowed, true), 403, 'You are not authorized for clinical access in this centre.');
    }

    public function canAccessMaintenance(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        if (isset($p['operations.override']) || isset($p['admissions.manage']) || isset($p['settings.centres'])) {
            return true;
        }

        // Pure clinical Psychologist/Counsellor hold operations.write for therapy sessions only, not facility maintenance
        $isPurePsychOrCounsellor = (isset($p['clinical.psychology']) || isset($p['clinical.counselling']))
            && ! isset($p['inventory.manage']);

        if (isset($p['operations.write']) && ! $isPurePsychOrCounsellor) {
            return true;
        }

        // Storekeeper / non-Cook, non-Nurse inventory managers can view facility maintenance
        return isset($p['inventory.manage']) && ! isset($p['kitchen.manage']) && ! isset($p['clinical.nurse']);
    }

    public function canAccessRequisitions(User $user, ?array $perms = null): bool
    {
        $p = $perms ?? $this->effectivePermissions($user);

        foreach ([
            'finance.billing',
            'finance.requisitions.endorse',
            'finance.requisitions.approve',
            'inventory.manage',
            'kitchen.manage',
            'operations.write',
            'admissions.manage',
        ] as $slug) {
            if (isset($p[$slug])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Enforce separation of duties even when a user holds multiple roles
     * (e.g. Centre Manager + Cashier + Approver).
     */
    public function violatesSeparationOfDuties(User $actor, ?int $originatorUserId): bool
    {
        if ($originatorUserId === null) {
            return false;
        }

        if ($actor->roles()->where('roles.is_active', true)->where('roles.slug', 'top_director')->exists()) {
            return false;
        }

        return (int) $actor->id === (int) $originatorUserId;
    }
}
