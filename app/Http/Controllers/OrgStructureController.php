<?php

namespace App\Http\Controllers;

use App\Models\Centre;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\OrgStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrgStructureController extends Controller
{
    public function index(Request $request, OrgStructureService $orgService, AuthorizationService $authz): View
    {
        $user = $request->user();
        $canManageOrg = $authz->hasAnyPermission($user, ['settings.organization', 'settings.users']);

        $departmentId = $request->filled('department_id') ? (int) $request->input('department_id') : null;
        $centreId = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;
        $includeInactive = $request->boolean('show_inactive');

        $orgData = $orgService->buildTree($departmentId, $centreId, $includeInactive);

        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $positions = Position::with('department')->where('is_active', true)->orderBy('title')->get();
        $centres = Centre::where('is_active', true)->orderBy('name')->get();
        $allActiveStaff = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'role_key', 'position_id']);

        return view('organization.structure', [
            'orgRoots' => $orgData['roots'],
            'orgFlat' => $orgData['flat'],
            'orgSummary' => $orgData['summary'],
            'departments' => $departments,
            'positions' => $positions,
            'centres' => $centres,
            'allActiveStaff' => $allActiveStaff,
            'canManageOrg' => $canManageOrg,
            'selectedDepartmentId' => $departmentId,
            'selectedCentreId' => $centreId,
            'includeInactive' => $includeInactive,
        ]);
    }

    public function updateReporting(
        Request $request,
        User $staffMember,
        OrgStructureService $orgService,
        AuthorizationService $authz
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless(
            $authz->hasAnyPermission($actor, ['settings.organization', 'settings.users']),
            403,
            'Only authorized administrators can update organizational reporting lines.'
        );

        $data = $request->validate([
            'reports_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
        ]);

        $reportsTo = ! empty($data['reports_to_user_id']) ? (int) $data['reports_to_user_id'] : null;

        if ($orgService->wouldCreateCycle($staffMember->id, $reportsTo)) {
            return back()->withErrors([
                'reports_to_user_id' => 'Circular reporting chain detected: a staff member cannot report to themselves or one of their own subordinates.',
            ]);
        }

        $old = [
            'reports_to_user_id' => $staffMember->reports_to_user_id,
            'department_id' => $staffMember->department_id,
            'position_id' => $staffMember->position_id,
        ];

        $newDepartmentId = array_key_exists('department_id', $data)
            ? ($data['department_id'] ? (int) $data['department_id'] : null)
            : $staffMember->department_id;
        $newPositionId = array_key_exists('position_id', $data)
            ? ($data['position_id'] ? (int) $data['position_id'] : null)
            : $staffMember->position_id;

        $staffMember->update([
            'reports_to_user_id' => $reportsTo,
            'department_id' => $newDepartmentId,
            'position_id' => $newPositionId,
        ]);

        DB::table('user_org_assignments')
            ->where('user_id', $staffMember->id)
            ->update([
                'reports_to_user_id' => $reportsTo,
                'department_id' => $newDepartmentId,
                'position_id' => $newPositionId,
                'updated_at' => now(),
            ]);

        AuditLogger::record('organization.reporting_updated', $staffMember, null, $old, [
            'reports_to_user_id' => $reportsTo,
            'department_id' => $newDepartmentId,
            'position_id' => $newPositionId,
        ]);

        $redirectTo = $request->input('_redirect_to') === 'settings_organization'
            ? route('settings.center.show', 'organization')
            : route('organization.structure');

        return redirect($redirectTo)->with('success', "Updated reporting line for {$staffMember->name}.");
    }
}
