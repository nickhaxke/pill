<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GovernanceController extends Controller
{
    public function users(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageGovernance(), 403);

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
        abort_unless($actor->roleEnum()->canEditStaffAndRoles(), 403, 'Only Top Director can create staff accounts.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6'],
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

        AuditLogger::record('user.created', $newUser, null, null, [
            'role' => $role->value,
            'centres' => $centreIds,
        ]);

        return back()->with('success', "Staff account '{$newUser->name}' created cleanly.");
    }

    public function updateUserCentres(Request $request, User $staffMember): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->roleEnum()->canEditStaffAndRoles(), 403, 'Only Top Director can update centre assignments.');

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
            $staffMember->update(['is_active' => $request->boolean('is_active')]);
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
        abort_unless($actor->roleEnum()->canEditStaffAndRoles(), 403, 'Only Top Director can update staff profiles.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_key' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'preferred_lang' => ['required', 'in:sw,en'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $newRole = UserRole::from($data['role_key']);
        $oldRole = $staffMember->roleEnum()->value;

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

        if ($newRole->isGlobal()) {
            $staffMember->centres()->sync([]);
        } elseif ($newRole->scopeMode() === 'single') {
            $firstCentreId = $staffMember->centres()->orderByPivot('is_primary', 'desc')->value('centres.id');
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

    public function auditLogs(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageGovernance(), 403);

        $q = trim((string) $request->input('q', ''));
        $actionFilter = trim((string) $request->input('action', ''));
        $centreFilter = $request->input('centre_id');

        $logs = AuditLog::query()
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
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $centres = Centre::query()->where('is_active', true)->orderBy('id')->get();
        $actionPrefixes = ['auth', 'reception', 'admission', 'client', 'clinical', 'operations', 'billing', 'inventory', 'maintenance', 'expense', 'report', 'settings', 'user'];

        return view('admin.audit-logs', compact('logs', 'centres', 'actionPrefixes', 'q', 'actionFilter', 'centreFilter'));
    }
}
