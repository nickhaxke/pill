<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\User;
use App\Services\AuditLogger;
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
    public function users(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings.users') || $user->roleEnum()->canManageGovernance(), 403);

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

        $dbRole = \App\Models\Role::where('slug', $role->value)->where('is_active', true)->first();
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

    public function updateUserCentres(Request $request, User $staffMember): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->hasPermission('settings.users'), 403, 'Only authorized administrators can update centre assignments.');

        $data = $request->validate([
            'centre_ids' => ['nullable', 'array'],
            'centre_ids.*' => ['integer', 'exists:centres,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $role = $staffMember->roleEnum();
        $centreIds = array_map('intval', $data['centre_ids'] ?? []);

        if ($role->scopeMode() === 'single' && count($centreIds) !== 1) {
            return back()->withErrors(['centre_ids' => "{$staffMember->name} has a single-centre role and requires exactly 1 centre."]);
        }

        if ($role->scopeMode() === 'multi' && count($centreIds) < 1) {
            return back()->withErrors(['centre_ids' => "{$staffMember->name} requires at least 1 assigned centre."]);
        }

        $oldCentres = $staffMember->centres()->pluck('centres.id')->all();
        $oldActive = (bool) $staffMember->is_active;

        if (! $role->isGlobal()) {
            $pivot = [];
            foreach ($centreIds as $idx => $cid) {
                $pivot[$cid] = ['is_primary' => $idx === 0];
            }
            $staffMember->centres()->sync($pivot);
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

    public function updateUser(Request $request, User $staffMember): RedirectResponse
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

        if ($staffMember->id === $actor->id && ! $newRole->canEditStaffAndRoles()) {
            return back()->withErrors(['role_key' => 'You cannot demote your own Top Director account.']);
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

        if ($newRole->isGlobal()) {
            $staffMember->centres()->sync([]);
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

        if ($oldRole !== $newRole->value) {
            $newDbRole = \App\Models\Role::where('slug', $newRole->value)->where('is_active', true)->first();
            $oldDbRole = \App\Models\Role::where('slug', $oldRole)->first();
            if ($oldDbRole) {
                $staffMember->roles()->wherePivot('is_primary', true)->detach($oldDbRole->id);
            }
            if ($newDbRole) {
                $staffMember->roles()->syncWithoutDetaching([
                    $newDbRole->id => [
                        'centre_id' => $staffMember->primaryCentreId(),
                        'is_primary' => true,
                        'assigned_by' => $actor->id,
                    ],
                ]);
            }
        }

        AuditLogger::record('user.updated', $staffMember, null, ['role_key' => $oldRole], [
            'name' => $staffMember->name,
            'role_key' => $newRole->value,
            'password_reset' => ! empty($data['password']),
        ]);

        return back()->with('success', "Updated staff account '{$staffMember->name}'.");
    }

    public function auditLogs(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings.security'), 403);

        $q = trim((string) $request->input('q', ''));
        $actionFilter = trim((string) $request->input('action', ''));
        $centreFilter = $request->input('centre_id');
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));
        $perPage = (int) $request->input('per_page', 30);
        if (! in_array($perPage, [30, 50, 100], true)) {
            $perPage = 30;
        }

        $logs = $this->auditLogQuery($q, $actionFilter, $centreFilter, $dateFrom, $dateTo)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $centres = Centre::query()->where('is_active', true)->orderBy('id')->get();
        $actionPrefixes = ['user', 'inquiry', 'opd', 'admission', 'client', 'guardian', 'belonging', 'pimifo', 'roll_call', 'session', 'incident', 'handover', 'visitor', 'clinical', 'billing', 'kitchen', 'inventory', 'maintenance', 'requisition', 'report', 'settings', 'hr', 'aftercare'];

        return view('admin.audit-logs', compact(
            'logs', 'centres', 'actionPrefixes', 'q', 'actionFilter', 'centreFilter', 'dateFrom', 'dateTo', 'perPage'
        ));
    }

    public function exportAuditLogs(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('settings.security'), 403);

        $q = trim((string) $request->input('q', ''));
        $actionFilter = trim((string) $request->input('action', ''));
        $centreFilter = $request->input('centre_id');
        $dateFrom = trim((string) $request->input('date_from', ''));
        $dateTo = trim((string) $request->input('date_to', ''));

        $logs = $this->auditLogQuery($q, $actionFilter, $centreFilter, $dateFrom, $dateTo)
            ->latest('id')
            ->limit(5000)
            ->get();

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

    private function auditLogQuery(string $q, string $actionFilter, mixed $centreFilter, string $dateFrom, string $dateTo): Builder
    {
        return AuditLog::query()
            ->with(['user', 'centre'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('action', 'like', $like)
                        ->orWhere('reason', 'like', $like)
                        ->orWhere('role_key', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like));
                });
            })
            ->when($actionFilter !== '', fn ($query) => $query->where('action', 'like', $actionFilter.'%'))
            ->when($centreFilter === 'global', fn ($query) => $query->whereNull('centre_id'))
            ->when(is_numeric($centreFilter), fn ($query) => $query->where('centre_id', (int) $centreFilter))
            ->when($dateFrom !== '' && strtotime($dateFrom) !== false, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '' && strtotime($dateTo) !== false, fn ($query) => $query->whereDate('created_at', '<=', $dateTo));
    }
}
