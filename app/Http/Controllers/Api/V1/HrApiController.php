<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\HrAttendance;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollRun;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrApiController extends Controller
{
    public function overview(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $centreIds = $user->accessibleCentreIds();
        $canManageHr = $authz->hasAnyPermission($user, ['hr.manage', 'hr.approve', 'settings.manage']);

        $todayAtt = HrAttendance::where('user_id', $user->id)
            ->whereDate('work_date', today())
            ->latest('id')
            ->first();

        $attendance = HrAttendance::with(['user:id,name', 'centre:id,code,name'])
            ->when(! $canManageHr, fn ($q) => $q->where('user_id', $user->id))
            ->when($canManageHr && ! empty($centreIds), fn ($q) => $q->where(function ($sub) use ($centreIds, $user) {
                $sub->whereIn('centre_id', $centreIds)->orWhere('user_id', $user->id);
            }))
            ->latest('work_date')
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (HrAttendance $a) => [
                'id' => (int) $a->id,
                'staff_name' => (string) ($a->user?->name ?? 'Staff'),
                'centre_code' => (string) ($a->centre?->code ?? 'HQ'),
                'work_date' => $a->work_date?->format('d M Y') ?? '',
                'shift_name' => (string) ($a->shift_name ?? 'Day'),
                'check_in_time' => (string) ($a->check_in_time ?? ''),
                'check_out_time' => (string) ($a->check_out_time ?? ''),
                'status' => (string) ($a->status ?? 'present'),
            ])->values();

        $leaves = HrLeaveRequest::with(['user:id,name', 'centre:id,code,name'])
            ->when(! $canManageHr, fn ($q) => $q->where('user_id', $user->id))
            ->when($canManageHr && ! empty($centreIds), fn ($q) => $q->where(function ($sub) use ($centreIds, $user) {
                $sub->whereIn('centre_id', $centreIds)->orWhere('user_id', $user->id);
            }))
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (HrLeaveRequest $l) => [
                'id' => (int) $l->id,
                'staff_name' => (string) ($l->user?->name ?? 'Staff'),
                'leave_type' => ucfirst((string) $l->leave_type),
                'start_date' => $l->start_date?->format('d M Y') ?? '',
                'end_date' => $l->end_date?->format('d M Y') ?? '',
                'days_count' => (int) $l->days_count,
                'reason' => (string) ($l->reason ?? ''),
                'status' => (string) $l->status,
            ])->values();

        $payrolls = $canManageHr
            ? HrPayrollRun::with('centre:id,code,name')
                ->when(! empty($centreIds), fn ($q) => $q->whereIn('centre_id', $centreIds))
                ->latest('id')
                ->limit(15)
                ->get()
                ->map(fn (HrPayrollRun $p) => [
                    'id' => (int) $p->id,
                    'run_code' => (string) $p->run_code,
                    'centre_code' => (string) ($p->centre?->code ?? 'ALL'),
                    'payroll_month' => (string) $p->payroll_month,
                    'status' => (string) $p->status,
                    'total_gross' => round((float) $p->total_gross, 2),
                    'total_net' => round((float) $p->total_net, 2),
                    'web_url' => url("/hr/payroll/{$p->id}"),
                ])->values()
            : collect();

        return response()->json([
            'ok' => true,
            'can_manage_hr' => $canManageHr,
            'today_attendance' => $todayAtt ? [
                'id' => (int) $todayAtt->id,
                'checked_in' => ! empty($todayAtt->check_in_time),
                'checked_out' => ! empty($todayAtt->check_out_time),
                'check_in_time' => (string) ($todayAtt->check_in_time ?? ''),
                'check_out_time' => (string) ($todayAtt->check_out_time ?? ''),
            ] : [
                'id' => null,
                'checked_in' => false,
                'checked_out' => false,
                'check_in_time' => '',
                'check_out_time' => '',
            ],
            'attendance' => $attendance,
            'leave_requests' => $leaves,
            'payroll_runs' => $payrolls,
        ]);
    }

    public function clock(Request $request, CentreScopeService $scope): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'action' => ['required', 'in:clock_in,clock_out'],
            'shift_name' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $centreIds = $user->accessibleCentreIds();
        $centreId = ! empty($centreIds) ? $scope->activeFormCentreId($user, $centreIds[0]) : null;
        $nowTime = now()->format('H:i');

        $record = HrAttendance::where('user_id', $user->id)
            ->whereDate('work_date', today())
            ->latest('id')
            ->first();

        if ($data['action'] === 'clock_in') {
            if (! $record) {
                $record = HrAttendance::create([
                    'centre_id' => $centreId,
                    'user_id' => $user->id,
                    'department_id' => $user->department_id,
                    'work_date' => today(),
                    'shift_name' => $data['shift_name'] ?? 'Day Shift',
                    'check_in_time' => $nowTime,
                    'status' => 'present',
                    'notes' => $data['notes'] ?? null,
                    'recorded_by' => $user->id,
                ]);
            } elseif (empty($record->check_in_time)) {
                $record->update(['check_in_time' => $nowTime, 'status' => 'present']);
            }
            AuditLogger::record('api.hr.clock_in', $record, $centreId);

            return response()->json([
                'ok' => true,
                'message' => "Clocked in at {$nowTime}.",
                'check_in_time' => $record->check_in_time,
            ]);
        }

        if (! $record) {
            return response()->json([
                'ok' => false,
                'message' => 'Please clock in first before clocking out.',
            ], 422);
        }

        $record->update([
            'check_out_time' => $nowTime,
            'notes' => $data['notes'] ?? $record->notes,
        ]);
        AuditLogger::record('api.hr.clock_out', $record, $centreId);

        return response()->json([
            'ok' => true,
            'message' => "Clocked out at {$nowTime}.",
            'check_out_time' => $record->check_out_time,
        ]);
    }

    public function storeLeave(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'leave_type' => ['required', 'in:annual,sick,emergency,compassionate,maternity,unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $days = max(1, (int) $start->diffInDays($end) + 1);
        $centreIds = $user->accessibleCentreIds();
        $centreId = ! empty($centreIds) ? $centreIds[0] : null;

        $leave = HrLeaveRequest::create([
            'user_id' => $user->id,
            'centre_id' => $centreId,
            'leave_type' => $data['leave_type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $days,
            'reason' => trim($data['reason']),
            'status' => 'pending',
        ]);

        AuditLogger::record('api.hr.leave_requested', $leave, $centreId);

        if ($centreId !== null) {
            AlertService::notifyLeadershipAndCentreHead(
                (int) $centreId,
                'info',
                'approval',
                'New Leave Request',
                "{$user->name} ({$user->roleLabel('en')}) requested {$days} day(s) of {$data['leave_type']} leave."
            );
        }

        return response()->json([
            'ok' => true,
            'id' => (int) $leave->id,
            'message' => "Leave request ({$days} day(s)) submitted for approval.",
        ], 201);
    }
}
