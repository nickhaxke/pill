<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\ExpenseDisbursement;
use App\Models\ExpenseRequisition;
use App\Models\ExpenseRequisitionItem;
use App\Models\ExpenseRetirement;
use App\Models\FacilityAsset;
use App\Models\InventoryItem;
use App\Models\MaintenanceTicket;
use App\Models\SystemNotification;
use App\Services\AccountabilityService;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use App\Services\CompanyProfileService;
use App\Services\InventoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MaintenanceAndExpenseController extends Controller
{
    public function maintenance(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->canAccessMaintenance($user), 403, 'Maintenance and facility assets are restricted.');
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
        abort_unless($user->hasPermission('admissions.manage'), 403);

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
        abort_unless($user->hasPermission('operations.override'), 403);
        $scope->assertCanAccessCentre($user, (int) $ticket->centre_id);

        $request->validate([
            'after_photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $afterPath = $request->hasFile('after_photo')
            ? $request->file('after_photo')->store('maintenance', 'local')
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

    public function storeTicket(Request $request, CentreScopeService $scope, AccountabilityService $acc, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->canAccessMaintenance($user), 403, 'You do not have permission to log maintenance tickets.');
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

        if (! empty($data['asset_id'])) {
            $assetExists = FacilityAsset::where('id', (int) $data['asset_id'])->where('centre_id', $centreId)->exists();
            abort_unless($assetExists, 403, 'Selected asset does not belong to this centre.');
        }

        $overdueBlocked = AppSetting::boolVal('block_overdue_requisitions', true)
            && ! $user->isGlobalRole()
            && $acc->hasOverdueAdvances($user);

        $photoPath = $request->hasFile('before_photo')
            ? $request->file('before_photo')->store('maintenance', 'local')
            : null;

        $ticket = DB::transaction(function () use ($data, $centreId, $user, $photoPath, $overdueBlocked) {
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

            if (! $overdueBlocked && ! empty($data['estimated_cost']) && (float) $data['estimated_cost'] > 0) {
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

    public function requisitions(Request $request, CentreScopeService $scope, AccountabilityService $acc, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->canAccessRequisitions($user), 403, 'Expense requisitions are restricted.');
        $scopedIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $canAccessMaintenance = $authz->canAccessMaintenance($user);
        $isPureCook = $user->hasPermission('kitchen.manage')
            && ! $user->hasAnyPermission(['finance.billing', 'finance.approve', 'finance.requisitions.endorse', 'finance.requisitions.approve', 'operations.override']);

        $requisitions = ExpenseRequisition::query()
            ->with(['centre', 'maintenanceTicket', 'items.inventoryItem', 'requester', 'endorser', 'approver', 'stockReceiver', 'disbursement.custodian', 'disbursement.retirement'])
            ->whereIn('centre_id', $scopedIds)
            ->when($isPureCook, function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('category', 'kitchen_food')
                        ->orWhere('requested_by', $user->id);
                });
            })
            ->latest('id')
            ->get();

        $overdueAdvances = $acc->overdueUnretiredDisbursements()
            ->filter(function ($d) use ($scopedIds, $isPureCook, $user) {
                $inCentre = $d->requisition === null || in_array((int) $d->requisition->centre_id, $scopedIds, true);
                if (! $inCentre) {
                    return false;
                }
                if ($isPureCook) {
                    return (int) $d->custodian_user_id === (int) $user->id;
                }

                return true;
            })
            ->values();
        $userHasOverdueLock = $acc->hasOverdueAdvances($user);
        $openTickets = $canAccessMaintenance
            ? MaintenanceTicket::whereIn('centre_id', $scopedIds)->whereNotIn('status', ['verified_closed'])->get()
            : collect();
        $managerLimit = AppSetting::intVal('manager_requisition_limit_tzs', 300000);
        $prefill = [
            'centre_id' => $request->input('centre_id'),
            'category' => $isPureCook ? 'kitchen_food' : $request->input('category', 'maintenance'),
            'maintenance_ticket_id' => $request->input('maintenance_ticket_id'),
            'title' => $request->input('title', ''),
            'item_name' => $request->input('item_name', ''),
        ];

        $monthStart = now()->startOfMonth();
        $disbursedThisMonth = (float) $requisitions
            ->filter(fn ($r) => $r->disbursement && $r->disbursement->disbursed_at && $r->disbursement->disbursed_at->gte($monthStart))
            ->sum(fn ($r) => (float) $r->disbursement->disbursed_amount);
        $activeCashInHand = (float) $requisitions
            ->where('status', 'disbursed')
            ->sum(fn ($r) => (float) ($r->disbursement?->disbursed_amount ?? 0));
        $pendingApprovalsCount = $requisitions->whereIn('status', ['submitted', 'endorsed_centre'])->count();
        $spendByCategory = $requisitions
            ->filter(fn ($r) => $r->disbursement !== null)
            ->groupBy('category')
            ->map(fn ($grp) => (float) $grp->sum(fn ($r) => (float) ($r->disbursement?->retirement?->actual_spent ?? $r->disbursement?->disbursed_amount ?? 0)))
            ->all();

        $fundStats = [
            'disbursed_this_month' => $disbursedThisMonth,
            'active_cash_in_hand' => $activeCashInHand,
            'pending_approvals' => $pendingApprovalsCount,
            'confirmed_in_store' => $requisitions->whereNotNull('received_into_stock_at')->count(),
            'overdue_count' => $overdueAdvances->count(),
            'spend_by_category' => $spendByCategory,
            'currency' => AppSetting::getVal('default_currency', 'TZS') ?: 'TZS',
        ];

        $kitchenStoreItems = InventoryItem::query()
            ->whereIn('centre_id', $scopedIds)
            ->where('store_category', 'kitchen_food')
            ->orderBy('item_name')
            ->get(['id', 'centre_id', 'item_name', 'unit', 'current_stock', 'unit_avg_cost']);

        return view('requisitions.index', compact(
            'accessibleCentres',
            'requisitions',
            'overdueAdvances',
            'userHasOverdueLock',
            'openTickets',
            'managerLimit',
            'prefill',
            'fundStats',
            'canAccessMaintenance',
            'isPureCook',
            'kitchenStoreItems',
        ));
    }

    public function storeRequisition(Request $request, CentreScopeService $scope, AccountabilityService $acc, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->canAccessRequisitions($user), 403, 'You do not have permission to submit expense requisitions.');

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
            'items.*.inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:191'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.1'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:1'],
            'quote_photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $isPureCook = $user->hasPermission('kitchen.manage')
            && ! $user->hasAnyPermission(['finance.billing', 'finance.approve', 'finance.requisitions.endorse', 'finance.requisitions.approve', 'operations.override']);
        if ($isPureCook && $data['category'] !== 'kitchen_food') {
            abort(403, 'Kitchen staff may only submit Kitchen & Food requisitions.');
        }

        // Rule 7.1: Evidence before cash for maintenance
        if ($data['category'] === 'maintenance' && empty($data['maintenance_ticket_id'])) {
            return back()->withInput()->withErrors(['maintenance_ticket_id' => 'Maintenance requisitions must link to a Maintenance Ticket with damage evidence (Rule 7.1).']);
        }

        $quotePath = $request->hasFile('quote_photo') ? $request->file('quote_photo')->store('quotes', 'local') : null;
        $lineItems = [];
        if (! empty($data['items'])) {
            foreach ($data['items'] as $row) {
                $qty = (float) $row['quantity'];
                $price = (float) $row['unit_price'];
                $invItemId = ! empty($row['inventory_item_id']) ? (int) $row['inventory_item_id'] : null;
                if ($invItemId !== null) {
                    $validItem = InventoryItem::where('id', $invItemId)
                        ->where(fn ($q) => $q->where('centre_id', $centreId)->orWhereNull('centre_id'))
                        ->exists();
                    abort_unless($validItem, 403, 'Selected store item does not belong to this centre.');
                }
                $lineItems[] = [
                    'inventory_item_id' => $invItemId,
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

        AlertService::notifyLeadershipAndCentreHead(
            $centreId,
            'info',
            'requisition_submitted',
            "New Requisition {$req->req_no}: {$req->title}",
            "{$user->name} submitted a ".str_replace('_', ' ', $req->category).' request for TZS '.number_format($total).'.',
            route('requisitions.index')
        );

        AuditLogger::record('requisition.submitted', $req, $centreId, null, ['total' => $total]);

        return back()->with('success', "Requisition {$req->req_no} submitted! Sent to Head Supervisor & Manager for confirmation.");
    }

    public function endorse(ExpenseRequisition $requisition, CentreScopeService $scope): RedirectResponse
    {
        $user = request()->user();
        abort_unless($user->hasPermission('finance.requisitions.endorse'), 403);
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);
        abort_unless($requisition->status === 'submitted', 422, 'Only submitted requisitions can be endorsed.');

        $requisition->update([
            'status' => 'endorsed_centre',
            'endorsed_by' => $user->id,
            'endorsed_at' => now(),
        ]);

        AuditLogger::record('requisition.endorsed', $requisition, (int) $requisition->centre_id);

        return back()->with('success', "{$requisition->req_no} endorsed cleanly.");
    }

    public function approveAndDisburse(Request $request, ExpenseRequisition $requisition, CentreScopeService $scope, InventoryService $invSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.requisitions.approve'), 403, 'Only Manager or Top Director can approve & disburse funds.');
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);
        abort_unless(in_array($requisition->status, ['submitted', 'endorsed_centre'], true) && $requisition->disbursement === null, 422, 'Requisition has already been decided or disbursed.');

        // Separation of duties: requester cannot solely self-approve
        abort_if($requisition->requested_by === $user->id && ! $user->hasPermission('settings.roles'), 403, 'You cannot approve your own requisition.');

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
            if ($requisition->requested_by) {
                SystemNotification::create([
                    'user_id' => $requisition->requested_by,
                    'centre_id' => (int) $requisition->centre_id,
                    'severity' => 'warning',
                    'category' => 'requisition_rejected',
                    'title' => "Request {$requisition->req_no} Rejected",
                    'message' => $requisition->rejection_reason,
                    'action_url' => route('requisitions.index'),
                ]);
            }
            AuditLogger::record('requisition.rejected', $requisition, (int) $requisition->centre_id, null, null, $requisition->rejection_reason);

            return back()->with('success', "{$requisition->req_no} rejected.");
        }

        $amount = (float) ($data['approved_total'] ?? $requisition->estimated_total);
        $managerLimit = AppSetting::intVal('manager_requisition_limit_tzs', 300000);
        if ($amount > $managerLimit && ! $user->hasPermission('settings.roles')) {
            abort(403, 'Amount exceeds Manager approval limit (TZS '.number_format($managerLimit).'). Top Director approval is required.');
        }

        $deadlineHours = AppSetting::intVal('marejesho_deadline_hours', 72);
        $autoStockCount = 0;

        DB::transaction(function () use ($requisition, $user, $amount, $data, $deadlineHours, $invSvc, &$autoStockCount) {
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

            // Auto-convert confirmed Kitchen Food requests directly into Kitchen Store stock
            if ($requisition->category === 'kitchen_food' && $requisition->received_into_stock_at === null) {
                $autoStockCount = $this->convertRequisitionItemsToStock($requisition, $user, $invSvc);
            }
        });

        if ($requisition->requested_by) {
            SystemNotification::create([
                'user_id' => $requisition->requested_by,
                'centre_id' => (int) $requisition->centre_id,
                'severity' => 'info',
                'category' => 'requisition_approved',
                'title' => $autoStockCount > 0
                    ? "Request {$requisition->req_no} Confirmed & Added to Kitchen Store ✓"
                    : "Requisition {$requisition->req_no} Approved & Disbursed",
                'message' => $autoStockCount > 0
                    ? "{$user->name} confirmed your request. {$autoStockCount} item(s) have been added to Kitchen Food Store automatically."
                    : "{$user->name} approved TZS ".number_format($amount).'.',
                'action_url' => $autoStockCount > 0 ? route('inventory.index', ['category' => 'kitchen_food']) : route('requisitions.index'),
            ]);
        }

        AuditLogger::record('requisition.disbursed', $requisition, (int) $requisition->centre_id, null, [
            'disbursed_amount' => $amount,
            'auto_converted_to_store' => $autoStockCount,
        ]);

        $msg = $autoStockCount > 0
            ? "{$requisition->req_no} confirmed & {$autoStockCount} kitchen item(s) automatically added to Kitchen Store!"
            : "{$requisition->req_no} approved & disbursed (72h Marejesho clock started).";

        return back()->with('success', $msg);
    }

    public function submitRetirement(Request $request, ExpenseRequisition $requisition, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);

        $disb = $requisition->disbursement;
        abort_unless($disb !== null, 422, 'Funds have not been disbursed yet.');
        abort_unless(in_array($requisition->status, ['disbursed', 'retired_pending_verify'], true), 422, 'Closed or rejected requisitions cannot be retired.');
        abort_unless(
            (int) $disb->custodian_user_id === (int) $user->id || $user->hasPermission('finance.requisitions.approve'),
            403,
            'Only the funds custodian or HQ approver may submit Marejesho retirement.'
        );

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

        $existingRetirement = $disb->retirement;
        $receiptPaths = $existingRetirement?->receipt_photo_paths ?? [];
        if ($request->hasFile('receipt_photo')) {
            $receiptPaths[] = $request->file('receipt_photo')->store('receipts', 'local');
        }
        $afterPath = $request->hasFile('after_work_photo')
            ? $request->file('after_work_photo')->store('maintenance', 'local')
            : $existingRetirement?->after_work_photo_path;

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

    public function verifyRetirement(ExpenseRequisition $requisition, CentreScopeService $scope): RedirectResponse
    {
        $user = request()->user();
        abort_unless($user->hasPermission('finance.requisitions.approve'), 403);
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);
        abort_unless($requisition->status === 'retired_pending_verify', 422, 'Requisition is not awaiting retirement verification.');

        $ret = $requisition->disbursement?->retirement;
        abort_unless($ret !== null, 422, 'No retirement submitted yet.');
        abort_if(
            (int) $ret->submitted_by === (int) $user->id && ! $user->hasPermission('settings.roles'),
            403,
            'You cannot verify your own retirement.'
        );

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

    /**
     * Download Official Payment Voucher & Marejesho Retirement Slip PDF (/requisitions/{requisition}/pdf)
     */
    public function downloadVoucherPdf(
        Request $request,
        ExpenseRequisition $requisition,
        CentreScopeService $scope,
        AuthorizationService $authz,
        CompanyProfileService $profileSvc
    ): \Illuminate\Http\Response {
        $user = $request->user();
        abort_unless($authz->canAccessRequisitions($user), 403, 'Expense requisitions are restricted.');
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);

        $requisition->load([
            'centre',
            'maintenanceTicket',
            'items',
            'requester',
            'endorser',
            'approver',
            'disbursement.custodian',
            'disbursement.retirement.submitter',
            'disbursement.retirement.verifier',
        ]);

        $companyProfile = $profileSvc->get();
        $currency = $companyProfile['currency'];

        $pdf = Pdf::loadView('requisitions.pdf-voucher', compact('requisition', 'companyProfile', 'currency'))
            ->setPaper('a4', 'portrait');

        $safeNo = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $requisition->req_no) ?: 'VOUCHER';

        return $pdf->download("Voucher-{$safeNo}.pdf");
    }

    /**
     * Convert delivered items from an approved/disbursed/retired requisition directly into Store stock (purchase_in).
     * Idempotent & locked via received_into_stock_at so a requisition can NEVER be double-received.
     */
    public function receiveIntoStock(
        Request $request,
        ExpenseRequisition $requisition,
        CentreScopeService $scope,
        InventoryService $invSvc
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user->hasPermission('inventory.manage'), 403, 'You do not have permission to receive stock into store.');
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);

        $isPureCook = $user->hasPermission('kitchen.manage')
            && ! $user->hasAnyPermission(['finance.billing', 'finance.approve', 'finance.requisitions.endorse', 'finance.requisitions.approve', 'operations.override']);
        if ($isPureCook && $requisition->category !== 'kitchen_food') {
            abort(403, 'Kitchen staff may only receive Kitchen & Food requisitions into store.');
        }

        abort_unless(
            in_array($requisition->status, ['disbursed', 'retired_pending_verify', 'verified_closed'], true),
            422,
            'Only disbursed or retired requisitions can be received into store.'
        );

        $storeCategory = match ($requisition->category) {
            'kitchen_food' => 'kitchen_food',
            'medical_pharmacy' => 'pharmacy_medical',
            'maintenance' => 'maintenance_spares',
            default => 'housekeeping_supplies',
        };

        $data = $request->validate([
            'received_qtys' => ['nullable', 'array'],
            'received_qtys.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $receivedCount = DB::transaction(fn () => $this->convertRequisitionItemsToStock(
            $requisition,
            $user,
            $invSvc,
            $data['received_qtys'] ?? []
        ));

        AuditLogger::record('requisition.received_into_stock', $requisition, (int) $requisition->centre_id, null, [
            'req_no' => $requisition->req_no,
            'items_received' => $receivedCount,
        ]);

        return back()->with('success', "{$requisition->req_no}: {$receivedCount} item(s) received into store & stock balances updated!");
    }

    /**
     * Atomically convert a requisition's line items into Store purchase_in movements.
     * Enforces lockForUpdate() + received_into_stock_at idempotency guard.
     *
     * @param  array<int|string, mixed>  $qtyOverrides
     */
    private function convertRequisitionItemsToStock(
        ExpenseRequisition $requisition,
        \App\Models\User $actor,
        InventoryService $invSvc,
        array $qtyOverrides = []
    ): int {
        /** @var ExpenseRequisition $locked */
        $locked = ExpenseRequisition::query()->with('items.inventoryItem')->lockForUpdate()->findOrFail($requisition->id);
        abort_if($locked->received_into_stock_at !== null, 422, 'This requisition has already been received into store.');

        if ($locked->items->isEmpty()) {
            return 0;
        }

        $storeCategory = match ($locked->category) {
            'kitchen_food' => 'kitchen_food',
            'medical_pharmacy' => 'pharmacy_medical',
            'maintenance' => 'maintenance_spares',
            default => 'housekeeping_supplies',
        };

        $receivedCount = 0;

        foreach ($locked->items as $line) {
            $qty = isset($qtyOverrides[$line->id])
                ? (float) $qtyOverrides[$line->id]
                : (float) $line->quantity;

            if ($qty <= 0) {
                continue;
            }

            $invItem = $line->inventoryItem;
            if (! $invItem || (int) $invItem->centre_id !== (int) $locked->centre_id) {
                $invItem = InventoryItem::query()
                    ->where('centre_id', (int) $locked->centre_id)
                    ->where('store_category', $storeCategory)
                    ->whereRaw('LOWER(item_name) = ?', [mb_strtolower(trim($line->item_name))])
                    ->first();
            }

            if (! $invItem) {
                $invItem = InventoryItem::create([
                    'sku' => strtoupper(substr($storeCategory, 0, 3)).'-'.strtoupper(Str::random(5)),
                    'centre_id' => (int) $locked->centre_id,
                    'store_category' => $storeCategory,
                    'item_name' => trim($line->item_name),
                    'unit' => 'pcs',
                    'current_stock' => 0,
                    'reorder_level' => 5,
                    'unit_avg_cost' => (float) $line->unit_price,
                    'tracks_expiry' => $storeCategory === 'pharmacy_medical',
                ]);
            }

            if ((int) $line->inventory_item_id !== (int) $invItem->id) {
                $line->update(['inventory_item_id' => $invItem->id]);
            }

            $invSvc->recordMovement(
                $invItem,
                'purchase_in',
                $qty,
                (float) $line->unit_price,
                null,
                null,
                null,
                $locked->id,
                "Received from Requisition {$locked->req_no}"
            );
            $receivedCount++;
        }

        $locked->update([
            'received_into_stock_at' => now(),
            'received_into_stock_by' => $actor->id,
        ]);

        return $receivedCount;
    }
}
