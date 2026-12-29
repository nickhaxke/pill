<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExpenseRequisition;
use App\Models\HrLeaveRequest;
use App\Models\PaymentRefund;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalsApiController extends Controller
{
    public function index(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $canFinanceApprove = $authz->hasPermission($user, 'finance.approve');
        $canHrManage = $authz->hasPermission($user, 'hr.manage');
        $canApprove = $canFinanceApprove || $canHrManage;

        $centreIds = $user->accessibleCentreIds();
        $items = [];

        if ($canFinanceApprove && ! empty($centreIds)) {
            $reqs = ExpenseRequisition::with(['centre', 'requester'])
                ->whereIn('centre_id', $centreIds)
                ->whereIn('status', ['submitted', 'endorsed'])
                ->latest('id')
                ->limit(30)
                ->get();

            foreach ($reqs as $r) {
                $items[] = [
                    'id' => (int) $r->id,
                    'type' => 'requisition',
                    'code' => (string) $r->req_no,
                    'category' => ucfirst(str_replace('_', ' ', (string) $r->category)),
                    'title' => (string) $r->title,
                    'subtitle' => (string) ($r->justification ?? ''),
                    'amount' => (float) $r->estimated_total,
                    'amount_label' => 'TZS '.number_format((float) $r->estimated_total, 0),
                    'requester' => (string) ($r->requester?->name ?? 'Staff'),
                    'requester_role' => $r->requester ? $r->requester->roleLabel('en') : 'Staff',
                    'pending_with' => 'Manager / Director',
                    'centre' => (string) ($r->centre?->code ?? 'HQ'),
                    'created_at' => $r->created_at?->diffForHumans() ?? '',
                ];
            }

            $refunds = PaymentRefund::with(['centre', 'client', 'requester'])
                ->whereIn('centre_id', $centreIds)
                ->where('status', 'pending')
                ->latest('id')
                ->limit(20)
                ->get();

            foreach ($refunds as $rf) {
                $items[] = [
                    'id' => (int) $rf->id,
                    'type' => 'refund',
                    'code' => (string) $rf->refund_ref,
                    'category' => 'Payment Refund',
                    'title' => 'Refund — '.($rf->client?->full_name ?? 'Client'),
                    'subtitle' => (string) ($rf->reason ?? ''),
                    'amount' => (float) $rf->amount,
                    'amount_label' => 'TZS '.number_format((float) $rf->amount, 0),
                    'requester' => (string) ($rf->requester?->name ?? 'Cashier'),
                    'requester_role' => $rf->requester ? $rf->requester->roleLabel('en') : 'Cashier',
                    'pending_with' => 'Manager / Director',
                    'centre' => (string) ($rf->centre?->code ?? 'HQ'),
                    'created_at' => $rf->created_at?->diffForHumans() ?? '',
                ];
            }
        }

        if ($canHrManage) {
            $leaves = HrLeaveRequest::with(['user', 'centre'])
                ->where('status', 'pending')
                ->latest('id')
                ->limit(20)
                ->get();

            foreach ($leaves as $lv) {
                $items[] = [
                    'id' => (int) $lv->id,
                    'type' => 'leave',
                    'code' => 'LV-'.$lv->id,
                    'category' => ucfirst((string) $lv->leave_type).' Leave',
                    'title' => ($lv->user?->name ?? 'Staff').' — '.$lv->days_count.' day(s)',
                    'subtitle' => (string) ($lv->reason ?? ''),
                    'amount' => (float) $lv->days_count,
                    'amount_label' => $lv->days_count.' Days',
                    'requester' => (string) ($lv->user?->name ?? 'Staff'),
                    'requester_role' => $lv->user ? $lv->user->roleLabel('en') : 'Staff',
                    'pending_with' => 'HR / Management',
                    'centre' => (string) ($lv->centre?->code ?? 'HQ'),
                    'created_at' => $lv->created_at?->diffForHumans() ?? '',
                ];
            }
        }

        $myRequests = [];
        $ownReqs = ExpenseRequisition::with(['centre:id,code', 'approver:id,name'])
            ->where('requested_by', $user->id)
            ->latest('id')
            ->limit(20)
            ->get();
        foreach ($ownReqs as $r) {
            $myRequests[] = [
                'code' => (string) $r->req_no,
                'category' => ucfirst(str_replace('_', ' ', (string) $r->category)),
                'title' => (string) $r->title,
                'amount_label' => 'TZS '.number_format((float) $r->estimated_total, 0),
                'status' => (string) $r->status,
                'tracker_note' => match ((string) $r->status) {
                    'approved', 'disbursed' => 'Approved by '.($r->approver?->name ?? 'Management'),
                    'rejected' => 'Rejected'.($r->rejection_reason ? ': '.$r->rejection_reason : ''),
                    default => 'Waiting for Manager / Director Approval',
                },
                'created_at' => $r->created_at?->diffForHumans() ?? '',
            ];
        }

        $ownLeaves = HrLeaveRequest::with('approver:id,name')
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(15)
            ->get();
        foreach ($ownLeaves as $lv) {
            $myRequests[] = [
                'code' => 'LV-'.$lv->id,
                'category' => ucfirst((string) $lv->leave_type).' Leave',
                'title' => $lv->days_count.' day(s) — '.($lv->start_date?->format('d M') ?? ''),
                'amount_label' => $lv->days_count.' Days',
                'status' => (string) $lv->status,
                'tracker_note' => match ((string) $lv->status) {
                    'approved' => 'Approved by '.($lv->approver?->name ?? 'Management'),
                    'rejected' => 'Rejected'.($lv->decision_notes ? ': '.$lv->decision_notes : ''),
                    default => 'Waiting for HR / Management Approval',
                },
                'created_at' => $lv->created_at?->diffForHumans() ?? '',
            ];
        }

        return response()->json([
            'ok' => true,
            'can_approve' => $canApprove,
            'count' => count($items),
            'items' => $items,
            'my_requests' => $myRequests,
        ]);
    }

    public function decide(
        Request $request,
        string $type,
        int $id,
        AuthorizationService $authz
    ): JsonResponse {
        $user = $request->user();
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'reason' => ['nullable', 'string', 'max:400'],
        ]);

        $approve = $data['decision'] === 'approve';
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($type === 'requisition') {
            abort_unless($authz->hasPermission($user, 'finance.approve'), 403);
            $req = ExpenseRequisition::findOrFail($id);
            abort_if((int) $req->requested_by === (int) $user->id, 403, 'Separation of duties: you cannot approve your own requisition.');
            abort_unless(in_array($req->status, ['submitted', 'endorsed'], true), 422, 'Requisition is already processed.');

            $req->update([
                'status' => $approve ? 'approved' : 'rejected',
                'approved_by' => $user->id,
                'approved_at' => now(),
                'approved_total' => $approve ? $req->estimated_total : 0,
                'rejection_reason' => $approve ? null : ($reason !== '' ? $reason : 'Rejected via SHMS Mobile'),
            ]);

            AuditLogger::record('api.approval.requisition_'.$data['decision'], $req, $req->centre_id);

            return response()->json(['ok' => true, 'status' => $req->status]);
        }

        if ($type === 'leave') {
            abort_unless($authz->hasPermission($user, 'hr.manage'), 403);
            $leave = HrLeaveRequest::findOrFail($id);
            abort_if((int) $leave->user_id === (int) $user->id, 403, 'Separation of duties: you cannot approve your own leave request.');
            abort_unless($leave->status === 'pending', 422, 'Leave request is already processed.');

            $leave->update([
                'status' => $approve ? 'approved' : 'rejected',
                'approved_by' => $user->id,
                'approved_at' => now(),
                'decision_notes' => $reason !== '' ? $reason : ($approve ? 'Approved via SHMS Mobile' : 'Rejected via SHMS Mobile'),
            ]);

            AuditLogger::record('api.approval.leave_'.$data['decision'], $leave, $leave->centre_id);

            return response()->json(['ok' => true, 'status' => $leave->status]);
        }

        abort_unless($authz->hasPermission($user, 'finance.approve'), 403);
        $refund = PaymentRefund::findOrFail($id);
        abort_if((int) $refund->requested_by === (int) $user->id, 403, 'Separation of duties: you cannot approve your own refund.');
        abort_unless($refund->status === 'pending', 422, 'Refund is already processed.');

        $refund->update([
            'status' => $approve ? 'approved' : 'rejected',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'decision_reason' => $reason !== '' ? $reason : ($approve ? 'Approved via SHMS Mobile' : 'Rejected via SHMS Mobile'),
        ]);

        AuditLogger::record('api.approval.refund_'.$data['decision'], $refund, $refund->centre_id);

        return response()->json(['ok' => true, 'status' => $refund->status]);
    }
}
