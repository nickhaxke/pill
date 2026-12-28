<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GovernanceController extends Controller
{
    /** @var array<int, string> */
    private const CLINICAL_AUDIT_PHI_KEYS = [
        'diagnosis',
        'suicide_risk',
        'suicide_risk_level',
        'clearance',
        'medical_clearance_decision',
        'drug',
        'drug_name',
        'test_type',
        'allergies',
        'chronic_conditions',
        'primary_substance',
        'secondary_substances',
        'relapse_risk',
        'progress_score',
        'score',
        'tool',
        'confidential_clinical_notes',
        'clinical_recommendation',
        'doctor_clearance_status',
        'treatment_plan',
        'chief_complaint',
        'result_summary',
        'outcome',
    ];

    public function users(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings.users'), 403);

        $staff = User::query()
            ->with('centres')
            ->orderBy('id')
            ->get();

        $centres = Centre::query()->where('is_active', true)->orderBy('id')->get();
        $roles = UserRole::cases();

        return view('admin.users', compact('staff', 'centres', 'roles'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasPermission('settings.users'), 403, 'Only authorized administrators can create staff accounts.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role_key' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'preferred_lang' => ['required', 'in:sw,en'],
            'centre_ids' => ['nullable', 'array'],
            'centre_ids.*' => ['integer', 'exists:centres,id'],
        ]);

        $role = UserRole::from($data['role_key']);
        $centreIds = array_map('intval', $data['centre_ids'] ?? []);

        if ($role->scopeMode() === 'single' && count($centreIds) !== 1) {
            return back()->withInput()->withErrors(['centre_ids' => 'Single-centre roles must be assigned to exactly 1 centre.']);
        }

        if ($role->scopeMode() === 'multi' && count($centreIds) < 1) {
            return back()->withInput()->withErrors(['centre_ids' => 'Clinical specialists must be assigned to at least 1 centre.']);
        }

        $newUser = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role_key' => $role->value,
            'scope_mode' => $role->scopeMode(),
            'preferred_lang' => $data['preferred_lang'],
            'is_active' => true,
        ]);

        if (! $role->isGlobal()) {
            $pivot = [];
            foreach ($centreIds as $idx => $cid) {
                $pivot[$cid] = ['is_primary' => $idx === 0];
            }
            $newUser->centres()->sync($pivot);
        }

        $dbRole = Role::where('slug', $role->value)->where('is_active', true)->first();
        if ($dbRole) {
            $newUser->roles()->syncWithoutDetaching([
                $dbRole->id => [
                    'centre_id' => $newUser->primaryCentreId(),
                    'is_primary' => true,
                    'assigned_by' => $actor->id,
                ],
            ]);
        }

        AuditLogger::record('user.created', $newUser, null, null, [
            'role' => $role->value,
            'centres' => $centreIds,
        ]);

        return back()->with('success', "Staff account '{$newUser->name}' created cleanly.");
    }

    public function updateUserCentres(Request $request, User $staffMember, AuthorizationService $authz): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasPermission('settings.users'), 403, 'Only authorized administrators can update centre assignments.');

        $data = $request->validate([
            'centre_ids' => ['nullable', 'array'],
            'centre_ids.*' => ['integer', 'exists:centres,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $role = $staffMember->roleEnum();
        $centreIds = array_values(array_unique(array_map('intval', $data['centre_ids'] ?? [])));
        $hasClinicalRole = $authz->canViewClinicalChart($staffMember);
        $hasActiveCentres = Centre::where('is_active', true)->exists();

        if ($hasActiveCentres && $role->scopeMode() === 'single' && count($centreIds) !== 1) {
            return back()->withErrors(['centre_ids' => "{$staffMember->name} has a single-centre role and requires exactly 1 centre."]);
        }

        if ($hasActiveCentres && $role->scopeMode() === 'multi' && count($centreIds) < 1) {
            return back()->withErrors(['centre_ids' => "{$staffMember->name} requires at least 1 assigned centre."]);
        }

        $oldCentres = $staffMember->centres()->pluck('centres.id')->all();
        $oldActive = (bool) $staffMember->is_active;

        if (! $role->isGlobal() || $hasClinicalRole) {
            $pivot = [];
            foreach ($centreIds as $idx => $cid) {
                $pivot[$cid] = ['is_primary' => $idx === 0];
            }
            $staffMember->centres()->sync($pivot);

            DB::table('user_org_assignments')
                ->where('user_id', $staffMember->id)
                ->update(['centre_id' => $centreIds[0] ?? null, 'updated_at' => now()]);

            // Keep clinical user_role.centre_id aligned when centres are removed from a user with clinical roles
            if ($hasClinicalRole) {
                $clinicalRoleIds = $staffMember->roles()
                    ->whereHas('permissions', fn ($q) => $q->whereIn('slug', AuthorizationService::CLINICAL_CHART_PERMISSIONS))
                    ->pluck('roles.id')
                    ->all();
                if (! empty($clinicalRoleIds)) {
                    $fallbackCentreId = $centreIds[0] ?? null;
                    DB::table('user_role')
                        ->where('user_id', $staffMember->id)
                        ->whereIn('role_id', $clinicalRoleIds)
                        ->when(
                            ! empty($centreIds),
                            fn ($q) => $q->where(function ($inner) use ($centreIds) {
                                $inner->whereNotNull('centre_id')->whereNotIn('centre_id', $centreIds);
                            }),
                            fn ($q) => $q->whereNotNull('centre_id')
                        )
                        ->update(['centre_id' => $fallbackCentreId]);
                }
            }
        }

        if ($request->has('is_active') && $staffMember->id !== $actor->id) {
            $newActive = $request->boolean('is_active');
            $staffMember->update(['is_active' => $newActive]);
            if (! $newActive) {
                DB::table('sessions')->where('user_id', $staffMember->id)->delete();
            }
        }

        AuditLogger::record(
            'user.centres_updated',
            $staffMember,
            null,
            ['centres' => $oldCentres, 'is_active' => $oldActive],
            ['centres' => $centreIds, 'is_active' => (bool) $staffMember->fresh()->is_active]
        );

        return back()->with('success', "Updated centre assignments for {$staffMember->name}.");
    }

    public function updateUser(Request $request, User $staffMember, AuthorizationService $authz): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasPermission('settings.users'), 403, 'Only authorized administrators can update staff profiles.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_key' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'preferred_lang' => ['required', 'in:sw,en'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $newRole = UserRole::from($data['role_key']);
        $oldRole = $staffMember->roleEnum()->value;
        $newDbRole = Role::where('slug', $newRole->value)->where('is_active', true)->first();

        if ($newRole === UserRole::TopDirector) {
            $oldDbRoleId = Role::where('slug', $oldRole)->value('id');
            $retainsClinicalRole = $staffMember->roles()
                ->when($oldDbRoleId !== null, fn ($q) => $q->where('roles.id', '!=', $oldDbRoleId))
                ->whereHas('permissions', fn ($q) => $q->where('slug', 'like', 'clinical.%'))
                ->exists();
            abort_if($retainsClinicalRole, 403, 'Option A governance policy prohibits promoting an account with active clinical roles to Top Director.');
        }

        if ($staffMember->id === $actor->id) {
            $newRoleHasSettingsUsers = $newDbRole
                && $newDbRole->permissions()->where('slug', 'settings.users')->exists();
            if (! $newRoleHasSettingsUsers) {
                return back()->withErrors(['role_key' => 'You cannot demote your own administrative account.']);
            }
        }

        $updatePayload = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'role_key' => $newRole->value,
            'scope_mode' => $newRole->scopeMode(),
            'preferred_lang' => $data['preferred_lang'],
        ];

        if (! empty($data['password'])) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        $staffMember->update($updatePayload);

        if (! empty($data['password']) && $staffMember->id !== $actor->id) {
            DB::table('sessions')->where('user_id', $staffMember->id)->delete();
        }

        if ($oldRole !== $newRole->value) {
            $oldDbRole = Role::where('slug', $oldRole)->first();
            if ($oldDbRole) {
                $staffMember->roles()->detach($oldDbRole->id);
            }
            if ($newDbRole) {
                DB::table('user_role')
                    ->where('user_id', $staffMember->id)
                    ->update(['is_primary' => false]);

                $existingPivot = DB::table('user_role')
                    ->where('user_id', $staffMember->id)
                    ->where('role_id', $newDbRole->id)
                    ->first();

                $assignedCentreId = $staffMember->centres()->orderByPivot('is_primary', 'desc')->value('centres.id');

                if ($existingPivot) {
                    DB::table('user_role')
                        ->where('user_id', $staffMember->id)
                        ->where('role_id', $newDbRole->id)
                        ->update([
                            'is_primary' => true,
                            'assigned_by' => $actor->id,
                            'updated_at' => now(),
                        ]);
                } else {
                    $staffMember->roles()->attach($newDbRole->id, [
                        'centre_id' => $newRole->isGlobal() ? null : $assignedCentreId,
                        'is_primary' => true,
                        'assigned_by' => $actor->id,
                    ]);
                }
            }
        }

        $hasSecondaryClinicalRole = $authz->canViewClinicalChart($staffMember->fresh());

        if ($newRole->isGlobal()) {
            // Preserve explicit centre assignments if this global user holds an authorized secondary clinical role
            if (! $hasSecondaryClinicalRole) {
                $staffMember->centres()->sync([]);
            }
        } elseif ($newRole->scopeMode() === 'single') {
            $firstCentreId = $staffMember->centres()->orderByPivot('is_primary', 'desc')->value('centres.id')
                ?? Centre::where('is_active', true)->orderBy('id')->value('id');
            if ($firstCentreId) {
                $staffMember->centres()->sync([$firstCentreId => ['is_primary' => true]]);
            }
        } elseif ($staffMember->centres()->count() === 0) {
            $firstCentreId = Centre::where('is_active', true)->orderBy('id')->value('id');
            if ($firstCentreId) {
                $staffMember->centres()->sync([$firstCentreId => ['is_primary' => true]]);
            }
        }

        AuditLogger::record('user.updated', $staffMember, null, ['role_key' => $oldRole], [
            'name' => $staffMember->name,
            'role_key' => $newRole->value,
            'password_reset' => ! empty($data['password']),
        ]);

        return back()->with('success', "Updated staff account '{$staffMember->name}'.");
    }

    public function auditLogs(Request $request, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings.security'), 403);
        $canViewClinicalAuditPhi = $authz->canViewClinicalChart($user);
        $clinicalCentreIds = $canViewClinicalAuditPhi ? $authz->accessibleClinicalCentreIds($user) : [];

        $q = trim((string) $request->input('q', ''));
        $actionFilter = trim((string) $request->input('action', ''));
        $centreFilter = $request->input('centre_id');
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));
        $perPage = (int) $request->input('per_page', 30);
        if (! in_array($perPage, [30, 50, 100], true)) {
            $perPage = 30;
        }

        $logs = $this->auditLogQuery($q, $actionFilter, $centreFilter, $dateFrom, $dateTo, $canViewClinicalAuditPhi)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $logs->getCollection()->transform(function (AuditLog $log) use ($canViewClinicalAuditPhi, $clinicalCentreIds) {
            if (! $canViewClinicalAuditPhi || $log->centre_id === null || ! in_array((int) $log->centre_id, $clinicalCentreIds, true)) {
                return $this->redactClinicalPhiForViewer($log);
            }

            return $log;
        });

        $centres = Centre::query()->where('is_active', true)->orderBy('id')->get();
        $actionPrefixes = ['user', 'inquiry', 'opd', 'admission', 'client', 'guardian', 'belonging', 'pimifo', 'roll_call', 'session', 'incident', 'handover', 'visitor', 'clinical', 'billing', 'kitchen', 'inventory', 'maintenance', 'requisition', 'report', 'settings', 'hr', 'aftercare'];

        return view('admin.audit-logs', compact(
            'logs', 'centres', 'actionPrefixes', 'q', 'actionFilter', 'centreFilter', 'dateFrom', 'dateTo', 'perPage'
        ));
    }

    public function exportAuditLogs(Request $request, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings.security'), 403);
        $canViewClinicalAuditPhi = $authz->canViewClinicalChart($user);
        $clinicalCentreIds = $canViewClinicalAuditPhi ? $authz->accessibleClinicalCentreIds($user) : [];

        $q = trim((string) $request->input('q', ''));
        $actionFilter = trim((string) $request->input('action', ''));
        $centreFilter = $request->input('centre_id');
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));

        $logs = $this->auditLogQuery($q, $actionFilter, $centreFilter, $dateFrom, $dateTo, $canViewClinicalAuditPhi)
            ->latest('id')
            ->limit(5000)
            ->get();

        $logs = $logs->map(function (AuditLog $log) use ($canViewClinicalAuditPhi, $clinicalCentreIds) {
            if (! $canViewClinicalAuditPhi || $log->centre_id === null || ! in_array((int) $log->centre_id, $clinicalCentreIds, true)) {
                return $this->redactClinicalPhiForViewer($log);
            }

            return $log;
        });

        AuditLogger::record('report.audit_logs_exported', AuditLog::class, null, null, ['rows' => $logs->count()]);

        $safeCsv = static function (mixed $v): string {
            $str = (string) ($v ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$str;
            }

            return $str;
        };

        $filename = 'shms-audit-logs-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($logs, $safeCsv) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Timestamp', 'User', 'Role', 'Centre', 'Action', 'Reason', 'Old Values', 'New Values']);
            foreach ($logs as $log) {
                fputcsv($out, [
                    $safeCsv($log->created_at?->format('Y-m-d H:i:s')),
                    $safeCsv($log->user?->name ?? 'System'),
                    $safeCsv($log->role_key),
                    $safeCsv($log->centre?->code ?? 'GLOBAL'),
                    $safeCsv($log->action),
                    $safeCsv($log->reason),
                    $safeCsv($log->old_values ? json_encode($log->old_values) : ''),
                    $safeCsv($log->new_values ? json_encode($log->new_values) : ''),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function auditLogQuery(string $q, string $actionFilter, mixed $centreFilter, string $dateFrom, string $dateTo, bool $canViewClinicalAuditPhi = false): Builder
    {
        return AuditLog::query()
            ->with(['user', 'centre'])
            ->when($q !== '', function ($query) use ($q, $canViewClinicalAuditPhi) {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like, $canViewClinicalAuditPhi) {
                    $inner->where('action', 'like', $like)
                        ->orWhere('role_key', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like));

                    if ($canViewClinicalAuditPhi) {
                        $inner->orWhere('reason', 'like', $like);
                    } else {
                        // Never allow search-side-channel inference on clinical/PIMIFO reason text
                        $inner->orWhere(function ($reasonQ) use ($like) {
                            $reasonQ->where('reason', 'like', $like)
                                ->where('action', 'not like', 'clinical.%')
                                ->where('action', 'not like', 'pimifo.%');
                        });
                    }
                });
            })
            ->when($actionFilter !== '', fn ($query) => $query->where('action', 'like', $actionFilter.'%'))
            ->when($centreFilter === 'global', fn ($query) => $query->whereNull('centre_id'))
            ->when(is_numeric($centreFilter), fn ($query) => $query->where('centre_id', (int) $centreFilter))
            ->when($dateFrom !== '' && strtotime($dateFrom) !== false, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '' && strtotime($dateTo) !== false, fn ($query) => $query->whereDate('created_at', '<=', $dateTo));
    }

    /**
     * In-memory redaction of historical & live clinical PHI fields for non-clinical security auditors.
     * Preserves forensic database records intact without exposing diagnosis, drugs, screenings, or suicide risk.
     */
    private function redactClinicalPhiForViewer(AuditLog $log): AuditLog
    {
        $sanitized = clone $log;
        $action = (string) $sanitized->action;
        $isClinicalAction = str_starts_with($action, 'clinical.') || str_starts_with($action, 'pimifo.');

        if ($isClinicalAction && filled($sanitized->reason)) {
            $sanitized->reason = '[REDACTED_CLINICAL_PHI]';
        }

        if (is_array($sanitized->old_values)) {
            $sanitized->old_values = $this->redactPhiArray($sanitized->old_values);
        }

        if (is_array($sanitized->new_values)) {
            $sanitized->new_values = $this->redactPhiArray($sanitized->new_values);
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function redactPhiArray(array $values): array
    {
        $result = [];
        foreach ($values as $key => $val) {
            if (is_string($key) && in_array(strtolower($key), self::CLINICAL_AUDIT_PHI_KEYS, true)) {
                $result[$key] = '[REDACTED_CLINICAL_PHI]';
            } elseif (is_array($val)) {
                $result[$key] = $this->redactPhiArray($val);
            } else {
                $result[$key] = $val;
            }
        }

        return $result;
    }
}
