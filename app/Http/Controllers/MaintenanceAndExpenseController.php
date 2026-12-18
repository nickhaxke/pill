<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\ExpenseDisbursement;
use App\Models\ExpenseRequisition;
use App\Models\ExpenseRequisitionItem;
use App\Models\ExpenseRetirement;
use App\Models\FacilityAsset;
use App\Models\MaintenanceTicket;
use App\Services\AccountabilityService;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\CentreScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MaintenanceAndExpenseController extends Controller
{
    public function maintenance(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        $scopedIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);

        $assetSearch = trim((string) $request->input('asset_q', ''));
        $assetCondition = in_array($request->input('asset_condition'), ['good', 'needs_repair', 'out_of_service'], true)
            ? $request->input('asset_condition')
            : '';
        $assetCentre = $request->filled('asset_centre') ? (int) $request->input('asset_centre') : null;

        $allAssets = FacilityAsset::whereIn('centre_id', $scopedIds)->with('centre')->orderBy('name')->get();

        $assets = FacilityAsset::query()
            ->with('centre')
            ->whereIn('centre_id', $scopedIds)
            ->when($assetSearch !== '', function ($q) use ($assetSearch) {
                $q->where(function ($sq) use ($assetSearch) {
                    $sq->where('name', 'like', "%{$assetSearch}%")
                        ->orWhere('asset_code', 'like', "%{$assetSearch}%");
                });
            })
            ->when($assetCondition !== '', fn ($q) => $q->where('condition_status', $assetCondition))
            ->when($assetCentre, fn ($q) => $q->where('centre_id', $assetCentre))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $tickets = MaintenanceTicket::query()
            ->with(['centre', 'asset', 'reporter', 'requisitions'])
            ->whereIn('centre_id', $scopedIds)
            ->latest('id')
            ->get();

        $openTicketCount = $tickets->where('status', '!=', 'verified_closed')->count();
        $criticalTicketCount = $tickets->where('urgency', 'critical')->where('status', '!=', 'verified_closed')->count();

        return view('maintenance.index', compact(
            'accessibleCentres',
            'assets',
            'allAssets',
            'tickets',
            'assetSearch',
            'assetCondition',
            'assetCentre',
            'openTicketCount',
            'criticalTicketCount',
        ));
    }

    public function storeAsset(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canManageAdmissions(), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'name' => ['required', 'string', 'max:191'],
            'category' => ['required', 'in:gate_security,plumbing,electrical,furniture,kitchen_equip,medical,vehicle'],
            'condition_status' => ['required', 'in:good,needs_repair,out_of_service'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $asset = FacilityAsset::create([
            'centre_id' => $centreId,
            'asset_code' => 'AST-'.strtoupper(Str::random(5)),
            'name' => $data['name'],
            'category' => $data['category'],
            'condition_status' => $data['condition_status'],
        ]);

        AuditLogger::record('maintenance.asset_created', $asset, $centreId);

        return back()->with('success', "Facility asset '{$asset->name}' registered.");
    }

    public function resolveTicket(Request $request, MaintenanceTicket $ticket, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canOverrideDailyLock(), 403);
        $scope->assertCanAccessCentre($user, (int) $ticket->centre_id);

        $request->validate([
            'after_photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $afterPath = $request->hasFile('after_photo')
            ? $request->file('after_photo')->store('maintenance', 'public')
            : $ticket->after_photo_path;

        $ticket->update([
            'after_photo_path' => $afterPath,
            'status' => 'verified_closed',
            'verified_by' => $user->id,
            'resolved_at' => now(),
        ]);

        if ($ticket->asset) {
            $ticket->asset->update(['condition_status' => 'good']);
        }

        AuditLogger::record('maintenance.ticket_resolved', $ticket, (int) $ticket->centre_id);

        return back()->with('success', "Ticket {$ticket->ticket_no} verified & closed.");
    }

    public function storeTicket(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'asset_id' => ['nullable', 'integer', 'exists:facility_assets,id'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string'],
            'urgency' => ['required', 'in:low,medium,critical'],
            'before_photo' => ['nullable', 'image', 'max:4096'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $photoPath = $request->hasFile('before_photo')
            ? $request->file('before_photo')->store('maintenance', 'public')
            : null;

        $ticket = DB::transaction(function () use ($data, $centreId, $user, $photoPath) {
            $ticket = MaintenanceTicket::create([
                'ticket_no' => 'MNT-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
                'centre_id' => $centreId,
                'asset_id' => $data['asset_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'],
                'urgency' => $data['urgency'],
                'before_photo_path' => $photoPath,
                'status' => 'reported',
                'reported_by' => $user->id,
            ]);

            if (! empty($data['asset_id'])) {
                FacilityAsset::where('id', (int) $data['asset_id'])->update(['condition_status' => 'needs_repair']);
            }

            if (! empty($data['estimated_cost']) && (float) $data['estimated_cost'] > 0) {
                $req = ExpenseRequisition::create([
                    'req_no' => 'REQ-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
                    'centre_id' => $centreId,
                    'category' => 'maintenance',
                    'maintenance_ticket_id' => $ticket->id,
                    'title' => "Repair: {$ticket->title}",
                    'justification' => $ticket->description,
                    'estimated_total' => (float) $data['estimated_cost'],
                    'status' => 'submitted',
                    'requested_by' => $user->id,
                ]);
                ExpenseRequisitionItem::create([
                    'requisition_id' => $req->id,
                    'item_name' => $ticket->title,
                    'quantity' => 1,
                    'unit_price' => (float) $data['estimated_cost'],
                    'line_total' => (float) $data['estimated_cost'],
                ]);
            }

            return $ticket;
        });

        if ($ticket->urgency === 'critical') {
            AlertService::notifyLeadershipAndCentreHead(
                $centreId,
                'critical',
                'maintenance_urgent',
                "URGENT Facility Issue: {$ticket->title}",
                "{$ticket->ticket_no} — {$ticket->description}",
                route('maintenance.index')
            );
        }

        AuditLogger::record('maintenance.ticket_created', $ticket, $centreId);

        return back()->with('success', "Maintenance ticket {$ticket->ticket_no} created.");
    }

    public function requisitions(Request $request, CentreScopeService $scope, AccountabilityService $acc): View
    {
        $user = $request->user();
        $scopedIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);

        $requisitions = ExpenseRequisition::query()
            ->with(['centre', 'maintenanceTicket', 'items', 'requester', 'endorser', 'approver', 'disbursement.custodian', 'disbursement.retirement'])
            ->whereIn('centre_id', $scopedIds)
            ->latest('id')
            ->get();

        $overdueAdvances = $acc->overdueUnretiredDisbursements();
        $userHasOverdueLock = $acc->hasOverdueAdvances($user);
        $openTickets = MaintenanceTicket::whereIn('centre_id', $scopedIds)->whereNotIn('status', ['verified_closed'])->get();
        $managerLimit = AppSetting::intVal('manager_requisition_limit_tzs', 300000);
        $prefill = [
            'centre_id' => $request->input('centre_id'),
            'category' => $request->input('category', 'maintenance'),
            'maintenance_ticket_id' => $request->input('maintenance_ticket_id'),
            'title' => $request->input('title', ''),
            'item_name' => $request->input('item_name', ''),
        ];

        return view('requisitions.index', compact(
            'accessibleCentres',
            'requisitions',
            'overdueAdvances',
            'userHasOverdueLock',
            'openTickets',
            'managerLimit',
            'prefill',
        ));
    }

    public function storeRequisition(Request $request, CentreScopeService $scope, AccountabilityService $acc): RedirectResponse
    {
        $user = $request->user();

        // Rule 7.3: Block custodian with overdue unretired petty cash > deadline hours
        if (AppSetting::boolVal('block_overdue_requisitions', true) && $acc->hasOverdueAdvances($user) && ! $user->isGlobalRole()) {
            return back()->withErrors([
                'requisition' => 'ADVANCE LOCK (Rule 7.3): You have overdue unretired cash (>72h). Submit your Marejesho (receipts & change) before requesting new funds.',
            ]);
        }

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'category' => ['required', 'in:maintenance,kitchen_food,medical_pharmacy,utilities,operations'],
            'maintenance_ticket_id' => ['nullable', 'integer', 'exists:maintenance_tickets,id'],
            'title' => ['required', 'string', 'max:191'],
            'justification' => ['required', 'string'],
            'item_name' => ['required_without:items', 'nullable', 'string', 'max:191'],
            'quantity' => ['required_without:items', 'nullable', 'numeric', 'min:0.1'],
            'unit_price' => ['required_without:items', 'nullable', 'numeric', 'min:1'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:191'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.1'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:1'],
            'quote_photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        // Rule 7.1: Evidence before cash for maintenance
        if ($data['category'] === 'maintenance' && empty($data['maintenance_ticket_id'])) {
            return back()->withInput()->withErrors(['maintenance_ticket_id' => 'Maintenance requisitions must link to a Maintenance Ticket with damage evidence (Rule 7.1).']);
        }

        $quotePath = $request->hasFile('quote_photo') ? $request->file('quote_photo')->store('quotes', 'public') : null;
        $lineItems = [];
        if (! empty($data['items'])) {
            foreach ($data['items'] as $row) {
                $qty = (float) $row['quantity'];
                $price = (float) $row['unit_price'];
                $lineItems[] = [
                    'item_name' => $row['item_name'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'line_total' => round($qty * $price, 2),
                ];
            }
        } else {
            $qty = (float) $data['quantity'];
            $price = (float) $data['unit_price'];
            $lineItems[] = [
                'item_name' => $data['item_name'],
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => round($qty * $price, 2),
            ];
        }
        $total = round(collect($lineItems)->sum('line_total'), 2);

        $req = DB::transaction(function () use ($data, $centreId, $user, $quotePath, $total, $lineItems) {
            $req = ExpenseRequisition::create([
                'req_no' => 'REQ-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
                'centre_id' => $centreId,
                'category' => $data['category'],
                'maintenance_ticket_id' => $data['maintenance_ticket_id'] ?? null,
                'title' => $data['title'],
                'justification' => $data['justification'],
                'estimated_total' => $total,
                'quote_photo_path' => $quotePath,
                'status' => 'submitted',
                'requested_by' => $user->id,
            ]);

            foreach ($lineItems as $li) {
                ExpenseRequisitionItem::create(array_merge(['requisition_id' => $req->id], $li));
            }

            return $req;
        });

        AuditLogger::record('requisition.submitted', $req, $centreId, null, ['total' => $total]);

        return back()->with('success', "Requisition {$req->req_no} submitted for endorsement & HQ approval.");
    }

    public function endorse(ExpenseRequisition $requisition, CentreScopeService $scope): RedirectResponse
    {
        $user = request()->user();
        abort_unless($user->roleEnum()->canEndorseRequisition(), 403);
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);

        $requisition->update([
            'status' => 'endorsed_centre',
            'endorsed_by' => $user->id,
            'endorsed_at' => now(),
        ]);

        AuditLogger::record('requisition.endorsed', $requisition, (int) $requisition->centre_id);

        return back()->with('success', "{$requisition->req_no} endorsed cleanly.");
    }

    public function approveAndDisburse(Request $request, ExpenseRequisition $requisition): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->roleEnum()->canApproveRequisition(), 403, 'Only Manager or Top Director can approve & disburse funds.');

        // Separation of duties: requester cannot solely self-approve
        abort_if($requisition->requested_by === $user->id && ! $user->roleEnum()->canEditStaffAndRoles(), 403, 'You cannot approve your own requisition.');

        $data = $request->validate([
            'decision' => ['required', 'in:approve_disburse,reject'],
            'approved_total' => ['nullable', 'numeric', 'min:1'],
            'channel' => ['nullable', 'in:cash,mpesa,bank'],
            'transaction_ref' => ['nullable', 'string', 'max:80'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['decision'] === 'reject') {
            $requisition->update([
                'status' => 'rejected',
                'approved_by' => $user->id,
                'approved_at' => now(),
                'rejection_reason' => $data['rejection_reason'] ?? 'Rejected by HQ Management',
            ]);
            AuditLogger::record('requisition.rejected', $requisition, (int) $requisition->centre_id, null, null, $requisition->rejection_reason);

            return back()->with('success', "{$requisition->req_no} rejected.");
        }

        $amount = (float) ($data['approved_total'] ?? $requisition->estimated_total);
        $managerLimit = AppSetting::intVal('manager_requisition_limit_tzs', 300000);
        if ($amount > $managerLimit && ! $user->roleEnum()->canEditStaffAndRoles()) {
            abort(403, 'Amount exceeds Manager approval limit (TZS '.number_format($managerLimit).'). Top Director approval is required.');
        }

        $deadlineHours = AppSetting::intVal('marejesho_deadline_hours', 72);

        DB::transaction(function () use ($requisition, $user, $amount, $data, $deadlineHours) {
            $requisition->update([
                'approved_total' => $amount,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'status' => 'disbursed',
            ]);

            ExpenseDisbursement::create([
                'requisition_id' => $requisition->id,
                'custodian_user_id' => $requisition->requested_by,
                'disbursed_amount' => $amount,
                'channel' => $data['channel'] ?? 'mpesa',
                'transaction_ref' => $data['transaction_ref'] ?? ('DISB-'.strtoupper(Str::random(5))),
                'disbursed_at' => now(),
                'retirement_due_at' => now()->addHours($deadlineHours),
                'disbursed_by' => $user->id,
            ]);

            if ($requisition->maintenance_ticket_id) {
                MaintenanceTicket::where('id', $requisition->maintenance_ticket_id)->update(['status' => 'in_progress']);
            }
        });

        AuditLogger::record('requisition.disbursed', $requisition, (int) $requisition->centre_id, null, ['disbursed_amount' => $amount]);

        return back()->with('success', "{$requisition->req_no} approved & disbursed (72h Marejesho clock started).");
    }

    public function submitRetirement(Request $request, ExpenseRequisition $requisition, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);

        $disb = $requisition->disbursement;
        abort_unless($disb !== null, 422, 'Funds have not been disbursed yet.');

        $data = $request->validate([
            'actual_spent' => ['required', 'numeric', 'min:0'],
            'receipt_photo' => ['nullable', 'image', 'max:4096'],
            'after_work_photo' => ['nullable', 'image', 'max:4096'],
            'notes' => ['nullable', 'string'],
        ]);

        $spent = (float) $data['actual_spent'];
        $disbursed = (float) $disb->disbursed_amount;
        $changeReturned = max(0.0, round($disbursed - $spent, 2));
        $excess = max(0.0, round($spent - $disbursed, 2));

        $receiptPaths = [];
        if ($request->hasFile('receipt_photo')) {
            $receiptPaths[] = $request->file('receipt_photo')->store('receipts', 'public');
        }
        $afterPath = $request->hasFile('after_work_photo')
            ? $request->file('after_work_photo')->store('maintenance', 'public')
            : null;

        $ret = ExpenseRetirement::updateOrCreate(
            ['disbursement_id' => $disb->id],
            [
                'actual_spent' => $spent,
                'change_returned' => $changeReturned,
                'excess_reimbursed' => $excess,
                'receipt_photo_paths' => $receiptPaths,
                'after_work_photo_path' => $afterPath,
                'notes' => $data['notes'] ?? null,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
                'status' => 'submitted',
            ]
        );

        $requisition->update(['status' => 'retired_pending_verify']);

        if ($requisition->maintenanceTicket && $afterPath) {
            $requisition->maintenanceTicket->update([
                'after_photo_path' => $afterPath,
                'status' => 'fixed',
            ]);
        }

        AuditLogger::record('requisition.retired', $ret, (int) $requisition->centre_id, null, [
            'actual_spent' => $spent,
            'change_returned' => $changeReturned,
        ]);

        return back()->with('success', 'Marejesho submitted! Change returned: TZS '.number_format($changeReturned));
    }

    public function verifyRetirement(ExpenseRequisition $requisition): RedirectResponse
    {
        $user = request()->user();
        abort_unless($user->roleEnum()->canApproveRequisition(), 403);

        $ret = $requisition->disbursement?->retirement;
        abort_unless($ret !== null, 422, 'No retirement submitted yet.');

        DB::transaction(function () use ($requisition, $ret, $user) {
            $ret->update([
                'status' => 'verified',
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);
            $requisition->update(['status' => 'closed']);

            if ($requisition->maintenanceTicket) {
                $requisition->maintenanceTicket->update([
                    'status' => 'verified_closed',
                    'verified_by' => $user->id,
                    'resolved_at' => now(),
                ]);
                if ($requisition->maintenanceTicket->asset) {
                    $requisition->maintenanceTicket->asset->update(['condition_status' => 'good']);
                }
            }
        });

        AuditLogger::record('requisition.verified_closed', $requisition, (int) $requisition->centre_id);

        return back()->with('success', "{$requisition->req_no} verified balanced & closed!");
    }
}
