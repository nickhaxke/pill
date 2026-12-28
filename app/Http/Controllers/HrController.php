<?php

namespace App\Http\Controllers;

use App\Models\HrAttendance;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollItem;
use App\Models\HrPayrollRun;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use App\Services\CompanyProfileService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HrController extends Controller
{
    public function index(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['hr.view', 'hr.manage']), 403, 'HR workspace is restricted.');

        $tab = in_array($request->query('tab'), ['employees', 'attendance', 'leave', 'payroll'], true)
            ? (string) $request->query('tab')
            : 'employees';
        $workDate = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : today()->toDateString();

        $scopedIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $canManageHr = $authz->hasPermission($user, 'hr.manage');

        $employees = User::query()
            ->with(['department', 'position', 'manager', 'roles', 'centres'])
            ->where('is_active', true)
            ->when(! $user->isGlobalRole(), fn ($q) => $q->whereHas('centres', fn ($cq) => $cq->whereIn('centres.id', $scopedIds)))
            ->orderBy('name')
            ->get();

        $empIds = $employees->pluck('id')->all();

        $attendances = HrAttendance::query()
            ->whereDate('work_date', $workDate)
            ->whereIn('user_id', $empIds)
            ->get()
            ->keyBy('user_id');

        $leaveRequests = HrLeaveRequest::query()
            ->with(['user', 'centre', 'approver'])
            ->whereIn('user_id', $empIds)
            ->latest('id')
            ->limit(60)
            ->get();

        $payrollRuns = HrPayrollRun::query()
            ->with(['centre', 'items', 'creator', 'approver'])
            ->when(! $user->isGlobalRole(), fn ($q) => $q->whereIn('centre_id', $scopedIds))
            ->latest('id')
            ->limit(30)
            ->get();

        // 4 KPI metrics & Chart #8 Staff Attendance Split
        $totalStaff = $employees->count();
        $presentCount = $attendances->where('status', 'present')->count();
        $lateCount = $attendances->where('status', 'late')->count();
        $onLeaveCount = $attendances->where('status', 'on_leave')->count();
        $absentCount = $attendances->where('status', 'absent')->count();
        $offDutyCount = $attendances->where('status', 'off_duty')->count();
        $unmarkedCount = max(0, $totalStaff - $attendances->count());

        $pendingLeaveCount = $leaveRequests->where('status', 'pending')->count();
        $latestRun = $payrollRuns->first();
        $monthlyPayrollTotal = $latestRun
            ? (float) $latestRun->total_net
            : (float) $employees->sum(fn (User $e) => round((float) ($e->base_salary ?: 750000) * 0.90, 2));

        $attendanceSplit = [
            ['label' => 'Present', 'value' => $presentCount, 'max' => max(1, $totalStaff), 'meta' => $presentCount.'/'.$totalStaff, 'tone' => 'teal'],
            ['label' => 'Late', 'value' => $lateCount, 'max' => max(1, $totalStaff), 'meta' => (string) $lateCount, 'tone' => 'amber'],
            ['label' => 'On Leave', 'value' => $onLeaveCount, 'max' => max(1, $totalStaff), 'meta' => (string) $onLeaveCount, 'tone' => 'sky'],
            ['label' => 'Absent', 'value' => $absentCount, 'max' => max(1, $totalStaff), 'meta' => (string) $absentCount, 'tone' => 'red'],
        ];
        if ($unmarkedCount > 0) {
            $attendanceSplit[] = ['label' => 'Unmarked', 'value' => $unmarkedCount, 'max' => max(1, $totalStaff), 'meta' => (string) $unmarkedCount, 'tone' => 'slate'];
        }

        return view('hr.index', compact(
            'tab',
            'workDate',
            'accessibleCentres',
            'canManageHr',
            'employees',
            'attendances',
            'leaveRequests',
            'payrollRuns',
            'totalStaff',
            'presentCount',
            'pendingLeaveCount',
            'monthlyPayrollTotal',
            'attendanceSplit',
        ));
    }

    public function storeAttendance(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'hr.manage'), 403, 'Only HR managers can record staff attendance.');

        $data = $request->validate([
            'work_date' => ['required', 'date'],
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', 'in:present,late,absent,on_leave,off_duty'],
            'shifts' => ['nullable', 'array'],
            'notes' => ['nullable', 'array'],
        ]);

        $centreId = ! empty($data['centre_id'])
            ? $scope->activeFormCentreId($user, (int) $data['centre_id'])
            : ($user->isGlobalRole() ? null : $scope->activeFormCentreId($user));

        $workDate = Carbon::parse($data['work_date'])->toDateString();
        $staffMap = User::query()->whereIn('id', array_keys($data['statuses']))->get()->keyBy('id');

        DB::transaction(function () use ($data, $workDate, $centreId, $staffMap, $user): void {
            foreach ($data['statuses'] as $empId => $status) {
                $emp = $staffMap->get((int) $empId);
                if (! $emp) {
                    continue;
                }
                HrAttendance::updateOrCreate(
                    ['user_id' => $emp->id, 'work_date' => $workDate],
                    [
                        'centre_id' => $centreId ?? $emp->centres()->value('centres.id'),
                        'department_id' => $emp->department_id,
                        'shift_name' => (string) ($data['shifts'][$empId] ?? 'Day Shift'),
                        'status' => $status,
                        'notes' => isset($data['notes'][$empId]) ? trim((string) $data['notes'][$empId]) : null,
                        'recorded_by' => $user->id,
                    ]
                );
            }
        });

        AuditLogger::record('hr.attendance_saved', HrAttendance::class, $centreId, null, [
            'work_date' => $workDate,
            'count' => count($data['statuses']),
        ]);

        return redirect()->route('hr.index', ['tab' => 'attendance', 'date' => $workDate])
            ->with('success', 'Staff attendance saved for '.$workDate.'.');
    }

    public function storeLeave(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['hr.view', 'hr.manage']), 403);

        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'leave_type' => ['required', 'in:annual,sick,compassionate,maternity,paternity,unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $targetUserId = ($authz->hasPermission($user, 'hr.manage') && ! empty($data['user_id']))
            ? (int) $data['user_id']
            : (int) $user->id;

        $targetUser = User::findOrFail($targetUserId);
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $days = max(1, (int) $start->diffInDays($end) + 1);
        $centreId = $targetUser->centres()->value('centres.id')
            ?? ($user->isGlobalRole() ? null : $scope->activeFormCentreId($user));

        $leave = HrLeaveRequest::create([
            'user_id' => $targetUser->id,
            'centre_id' => $centreId,
            'leave_type' => $data['leave_type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days_count' => $days,
            'reason' => trim($data['reason']),
            'status' => 'pending',
        ]);

        AuditLogger::record('hr.leave_requested', $leave, $centreId);

        return redirect()->route('hr.index', ['tab' => 'leave'])
            ->with('success', 'Leave request submitted.');
    }

    public function decideLeave(Request $request, HrLeaveRequest $leaveRequest, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'hr.manage'), 403, 'Only HR managers can decide leave requests.');
        abort_if((int) $leaveRequest->user_id === (int) $user->id, 403, 'Separation of duties: you cannot approve your own leave request.');
        if ($leaveRequest->centre_id !== null) {
            $scope->assertCanAccessCentre($user, (int) $leaveRequest->centre_id);
        } elseif (! $user->isGlobalRole()) {
            abort(403, 'Global scope required to decide HQ leave requests.');
        }

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_notes' => ['nullable', 'string', 'max:300'],
        ]);

        $leaveRequest->update([
            'status' => $data['decision'],
            'approved_by' => $user->id,
            'approved_at' => now(),
            'decision_notes' => $data['decision_notes'] ?? null,
        ]);

        AuditLogger::record('hr.leave_decided', $leaveRequest, $leaveRequest->centre_id, null, [
            'decision' => $data['decision'],
        ]);

        return redirect()->route('hr.index', ['tab' => 'leave'])
            ->with('success', 'Leave request '.ucfirst($data['decision']).'.');
    }

    public function generatePayroll(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'hr.manage'), 403, 'Only HR managers can generate payroll runs.');

        $data = $request->validate([
            'payroll_month' => ['required', 'date_format:Y-m'],
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
        ]);

        $centreId = ! empty($data['centre_id'])
            ? $scope->activeFormCentreId($user, (int) $data['centre_id'])
            : ($user->isGlobalRole() ? null : $scope->activeFormCentreId($user));

        $staff = User::query()
            ->where('is_active', true)
            ->when($centreId !== null, fn ($q) => $q->whereHas('centres', fn ($cq) => $cq->where('centres.id', $centreId)))
            ->orderBy('name')
            ->get();

        $run = DB::transaction(function () use ($staff, $data, $centreId, $user): HrPayrollRun {
            $run = HrPayrollRun::create([
                'run_code' => 'PR-'.str_replace('-', '', $data['payroll_month']).'-'.strtoupper(Str::random(4)),
                'centre_id' => $centreId,
                'payroll_month' => $data['payroll_month'],
                'status' => 'draft',
                'total_gross' => 0,
                'total_deductions' => 0,
                'total_net' => 0,
                'created_by' => $user->id,
            ]);

            $gross = 0.0;
            $deductionsTotal = 0.0;
            $netTotal = 0.0;

            foreach ($staff as $member) {
                $basic = (float) ($member->base_salary ?: 750000);
                $allowances = 0.0;
                $deductions = round($basic * 0.10, 2);
                $net = round($basic + $allowances - $deductions, 2);

                HrPayrollItem::create([
                    'payroll_run_id' => $run->id,
                    'user_id' => $member->id,
                    'basic_salary' => $basic,
                    'allowances' => $allowances,
                    'deductions' => $deductions,
                    'net_pay' => $net,
                    'payment_status' => 'pending',
                ]);

                $gross += $basic + $allowances;
                $deductionsTotal += $deductions;
                $netTotal += $net;
            }

            $run->update([
                'total_gross' => $gross,
                'total_deductions' => $deductionsTotal,
                'total_net' => $netTotal,
            ]);

            return $run;
        });

        AuditLogger::record('hr.payroll_generated', $run, $centreId);

        return redirect()->route('hr.index', ['tab' => 'payroll'])
            ->with('success', "Payroll run {$run->run_code} generated.");
    }

    public function approvePayroll(Request $request, HrPayrollRun $payrollRun, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'hr.manage'), 403, 'Only HR managers can approve payroll runs.');
        abort_if((int) $payrollRun->created_by === (int) $user->id, 403, 'Separation of duties: payroll creator cannot self-approve.');
        if ($payrollRun->centre_id !== null) {
            $scope->assertCanAccessCentre($user, (int) $payrollRun->centre_id);
        } elseif (! $user->isGlobalRole()) {
            abort(403, 'Global scope required to approve consolidated HQ payroll runs.');
        }

        $payrollRun->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        $payrollRun->items()->update(['payment_status' => 'paid']);

        AuditLogger::record('hr.payroll_approved', $payrollRun, $payrollRun->centre_id);

        return redirect()->route('hr.index', ['tab' => 'payroll'])
            ->with('success', "Payroll run {$payrollRun->run_code} approved.");
    }

    public function exportPayrollPdf(Request $request, CentreScopeService $scope, AuthorizationService $authz, CompanyProfileService $profileSvc): Response
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['hr.view', 'hr.manage']), 403, 'Only authorized HR staff can export payroll PDF.');

        $runId = $request->query('run_id');
        $payrollMonth = (string) $request->query('payroll_month', now()->format('Y-m'));
        $centreLabel = 'All Active Centres';
        $runCode = 'SUMMARY-'.str_replace('-', '', $payrollMonth);
        $rows = [];
        $gross = 0.0;
        $deductionsTotal = 0.0;
        $netTotal = 0.0;

        if ($runId) {
            $run = HrPayrollRun::with(['centre', 'items.user.position', 'items.user.department'])->findOrFail((int) $runId);
            if ($run->centre_id) {
                $scope->assertCanAccessCentre($user, (int) $run->centre_id);
                $centreLabel = $run->centre?->name ?? 'Centre #'.$run->centre_id;
            }
            $runCode = $run->run_code;
            $payrollMonth = $run->payroll_month;
            foreach ($run->items as $item) {
                $rows[] = [
                    'name' => $item->user?->name ?? 'Staff',
                    'position' => $item->user?->position?->title ?? $item->user?->roleLabel() ?? '—',
                    'department' => $item->user?->department?->name ?? '—',
                    'basic' => (float) $item->basic_salary,
                    'allowances' => (float) $item->allowances,
                    'deductions' => (float) $item->deductions,
                    'net' => (float) $item->net_pay,
                ];
            }
            $gross = (float) $run->total_gross;
            $deductionsTotal = (float) $run->total_deductions;
            $netTotal = (float) $run->total_net;
        } else {
            $scopedIds = $scope->activeScopeCentreIds($user);
            $staff = User::query()
                ->with(['position', 'department'])
                ->where('is_active', true)
                ->when(! $user->isGlobalRole(), fn ($q) => $q->whereHas('centres', fn ($cq) => $cq->whereIn('centres.id', $scopedIds)))
                ->orderBy('name')
                ->get();

            foreach ($staff as $member) {
                $basic = (float) ($member->base_salary ?: 750000);
                $allowances = 0.0;
                $deductions = round($basic * 0.10, 2);
                $net = round($basic + $allowances - $deductions, 2);
                $rows[] = [
                    'name' => $member->name,
                    'position' => $member->position?->title ?? $member->roleLabel(),
                    'department' => $member->department?->name ?? '—',
                    'basic' => $basic,
                    'allowances' => $allowances,
                    'deductions' => $deductions,
                    'net' => $net,
                ];
                $gross += $basic + $allowances;
                $deductionsTotal += $deductions;
                $netTotal += $net;
            }
        }

        $profile = $profileSvc->get();
        $currency = $profile['currency'] ?? 'TZS';
        $generatedAt = now()->format('d M Y H:i');
        $generatedBy = $user->name;

        $pdf = Pdf::loadView('hr.pdf-payroll', compact(
            'rows',
            'gross',
            'deductionsTotal',
            'netTotal',
            'profile',
            'currency',
            'payrollMonth',
            'runCode',
            'centreLabel',
            'generatedAt',
            'generatedBy',
        ))->setPaper('a4', 'portrait');

        return $pdf->download("Payroll-{$runCode}.pdf");
    }
}
