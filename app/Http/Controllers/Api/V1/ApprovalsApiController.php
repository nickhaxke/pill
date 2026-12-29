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
        abort_unless($canFinanceApprove || $canHrManage, 403, 'Unauthorized to access Approvals Inbox.');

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
                    'centre' => (string) ($lv->centre?->code ?? 'HQ'),
                    'created_at' => $lv->created_at?->diffForHumans() ?? '',
                ];
            }
        }

        return response()->json([
            'ok' => true,
            'count' => count($items),
            'items' => $items,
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
