<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExpenseRequisition;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceTicket;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryMaintenanceApiController extends Controller
{
    public function inventoryOverview(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $isCook = $user->roleEnum()->value === 'cook';
        abort_unless(
            $isCook || $authz->hasAnyPermission($user, ['inventory.manage', 'inventory.view', 'operations.write', 'kitchen.meals', 'reports.executive']),
            403
        );

        $centreIds = $user->accessibleCentreIds();
        $store = $isCook ? 'kitchen' : trim((string) $request->query('store', 'all'));

        $items = empty($centreIds)
            ? collect()
            : InventoryItem::with('centre:id,code,name')
                ->whereIn('centre_id', $centreIds)
                ->where('is_active', true)
                ->when($store !== '' && $store !== 'all', fn ($q) => $q->where('store_category', $store))
                ->orderBy('item_name')
                ->limit(80)
                ->get();

        $lowCount = $items->filter(fn (InventoryItem $i) => $i->isLowStock())->count();
        $totalVal = round((float) $items->sum(fn (InventoryItem $i) => $i->stockValue()), 2);

        $serialized = $items->map(fn (InventoryItem $i) => [
            'id' => (int) $i->id,
            'sku' => (string) $i->sku,
            'centre_code' => (string) ($i->centre?->code ?? '—'),
            'store_category' => (string) $i->store_category,
            'item_name' => (string) $i->item_name,
            'unit' => (string) $i->unit,
            'current_stock' => (float) $i->current_stock,
            'reorder_level' => (float) $i->reorder_level,
            'unit_avg_cost' => (float) $i->unit_avg_cost,
            'is_low_stock' => $i->isLowStock(),
        ])->values();

        $requisitions = empty($centreIds)
            ? collect()
            : ExpenseRequisition::with(['centre:id,code,name', 'requester:id,name'])
                ->whereIn('centre_id', $centreIds)
                ->when($isCook, fn ($q) => $q->where('category', 'kitchen'))
                ->latest('id')
                ->limit(25)
                ->get()
                ->map(fn (ExpenseRequisition $r) => [
                    'id' => (int) $r->id,
                    'req_no' => (string) $r->req_no,
                    'centre_code' => (string) ($r->centre?->code ?? '—'),
                    'category' => (string) ($r->category ?? 'kitchen'),
                    'title' => (string) $r->title,
                    'estimated_total' => round((float) $r->estimated_total, 2),
                    'status' => (string) $r->status,
                    'requester' => (string) ($r->requester?->name ?? 'Staff'),
                    'created_at' => $r->created_at?->format('d M Y') ?? '',
                ])->values();

        return response()->json([
            'ok' => true,
            'is_cook' => $isCook,
            'can_manage' => $isCook || $authz->hasAnyPermission($user, ['inventory.manage', 'operations.write']),
            'kpis' => [
                'total_items' => $items->count(),
                'low_stock_count' => $lowCount,
                'total_value' => $totalVal,
            ],
            'items' => $serialized,
            'requisitions' => $requisitions,
        ]);
    }

    public function storeMovement(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $isCook = $user->roleEnum()->value === 'cook';
        abort_unless($isCook || $authz->hasAnyPermission($user, ['inventory.manage', 'operations.write']), 403, 'Unauthorized to update inventory stock.');

        $data = $request->validate([
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'movement_type' => ['required', 'in:stock_in,stock_out'],
            'quantity' => ['required', 'numeric', 'min:0.1'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $item = InventoryItem::findOrFail((int) $data['inventory_item_id']);
        $scope->assertCanAccessCentre($user, (int) $item->centre_id);

        $qty = (float) $data['quantity'];
        if ($data['movement_type'] === 'stock_out' && (float) $item->current_stock < $qty) {
            return response()->json([
                'ok' => false,
                'message' => "Insufficient stock. Available: {$item->current_stock} {$item->unit}.",
            ], 422);
        }

        $movement = DB::transaction(function () use ($item, $data, $qty, $user) {
            $mov = InventoryMovement::create([
                'inventory_item_id' => $item->id,
                'centre_id' => $item->centre_id,
                'movement_type' => $data['movement_type'] === 'stock_in' ? 'in' : 'out',
                'quantity' => $qty,
                'unit_cost' => $item->unit_avg_cost,
                'note' => $data['note'] ?? null,
                'recorded_by' => $user->id,
                'moved_at' => now(),
            ]);

            if ($data['movement_type'] === 'stock_in') {
                $item->increment('current_stock', $qty);
            } else {
                $item->decrement('current_stock', $qty);
            }

            return $mov;
        });

        AuditLogger::record('api.inventory.movement', $movement, (int) $item->centre_id);

        return response()->json([
            'ok' => true,
            'id' => (int) $movement->id,
            'new_stock' => (float) $item->fresh()->current_stock,
            'message' => "Stock updated for {$item->item_name}.",
        ], 201);
    }

    public function maintenanceOverview(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['maintenance.manage', 'operations.write', 'finance.approve', 'reports.executive']), 403);

        $centres = $scope->accessibleCentres($user);
        $centreIds = $centres->pluck('id')->map(fn ($id) => (int) $id)->all();

        $tickets = empty($centreIds)
            ? collect()
            : MaintenanceTicket::with(['centre:id,code,name', 'reporter:id,name'])
                ->whereIn('centre_id', $centreIds)
                ->latest('id')
                ->limit(40)
                ->get()
                ->map(fn (MaintenanceTicket $t) => [
                    'id' => (int) $t->id,
                    'ticket_no' => (string) $t->ticket_no,
                    'centre_code' => (string) ($t->centre?->code ?? '—'),
                    'title' => (string) $t->title,
                    'description' => (string) ($t->description ?? ''),
                    'urgency' => (string) $t->urgency,
                    'status' => (string) $t->status,
                    'has_photo' => ! empty($t->before_photo_path),
                    'reporter' => (string) ($t->reporter?->name ?? 'Staff'),
                    'created_at' => $t->created_at?->format('d M Y, H:i') ?? '',
                ])->values();

        $requisitions = empty($centreIds)
            ? collect()
            : ExpenseRequisition::with(['centre:id,code,name', 'requester:id,name'])
                ->whereIn('centre_id', $centreIds)
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(fn (ExpenseRequisition $r) => [
                    'id' => (int) $r->id,
                    'req_no' => (string) $r->req_no,
                    'centre_code' => (string) ($r->centre?->code ?? '—'),
                    'category' => (string) ($r->category ?? 'general'),
                    'title' => (string) $r->title,
                    'estimated_total' => round((float) $r->estimated_total, 2),
                    'status' => (string) $r->status,
                    'requester' => (string) ($r->requester?->name ?? 'Staff'),
                    'created_at' => $r->created_at?->format('d M Y') ?? '',
                ])->values();

        return response()->json([
            'ok' => true,
            'centres' => $centres->map(fn ($c) => ['id' => (int) $c->id, 'code' => (string) $c->code, 'name' => (string) $c->name])->values(),
            'tickets' => $tickets,
            'requisitions' => $requisitions,
        ]);
    }

    public function storeTicket(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['maintenance.manage', 'operations.write']), 403);

        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:2000'],
            'urgency' => ['required', 'in:low,medium,high,critical'],
            'before_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $centreId = $scope->activeFormCentreId($user, isset($data['centre_id']) ? (int) $data['centre_id'] : null);
        $photoPath = $request->hasFile('before_photo')
            ? $request->file('before_photo')->store('maintenance', 'local')
            : null;

        $ticket = MaintenanceTicket::create([
            'ticket_no' => 'MNT-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
            'centre_id' => $centreId,
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'urgency' => $data['urgency'],
            'before_photo_path' => $photoPath,
            'status' => 'open',
            'reported_by' => $user->id,
        ]);

        AuditLogger::record('api.maintenance.ticket_created', $ticket, $centreId);

        return response()->json([
            'ok' => true,
            'id' => (int) $ticket->id,
            'ticket_no' => (string) $ticket->ticket_no,
            'message' => "Maintenance ticket {$ticket->ticket_no} logged.",
        ], 201);
    }

    public function resolveTicket(Request $request, MaintenanceTicket $ticket, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['maintenance.manage', 'operations.write']), 403);
        $scope->assertCanAccessCentre($user, (int) $ticket->centre_id);

        $ticket->update([
            'status' => 'resolved',
            'verified_by' => $user->id,
            'resolved_at' => now(),
        ]);

        AuditLogger::record('api.maintenance.ticket_resolved', $ticket, (int) $ticket->centre_id);

        return response()->json([
            'ok' => true,
            'message' => "Ticket {$ticket->ticket_no} marked as resolved.",
        ]);
    }

    public function storeRequisition(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $isCook = $user->roleEnum()->value === 'cook';
        abort_unless(
            $isCook || $authz->hasAnyPermission($user, ['maintenance.manage', 'operations.write', 'inventory.manage', 'kitchen.meals', 'finance.billing', 'finance.approve']),
            403
        );

        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:191'],
            'justification' => ['required', 'string', 'max:1500'],
            'estimated_total' => ['required', 'numeric', 'min:100'],
        ]);

        $centreId = $scope->activeFormCentreId($user, isset($data['centre_id']) ? (int) $data['centre_id'] : null);

        $req = ExpenseRequisition::create([
            'req_no' => 'REQ-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
            'centre_id' => $centreId,
            'category' => $data['category'],
            'title' => trim($data['title']),
            'justification' => trim($data['justification']),
            'estimated_total' => round((float) $data['estimated_total'], 2),
            'status' => 'submitted',
            'requested_by' => $user->id,
        ]);

        AuditLogger::record('api.requisition.created', $req, $centreId);

        AlertService::notifyLeadershipAndCentreHead(
            $centreId,
            'info',
            'approval',
            'New '.ucfirst($data['category']).' Request',
            "{$user->name} ({$user->roleLabel('en')}) requested TZS ".number_format((float) $req->estimated_total, 0)." — {$req->title}."
        );

        return response()->json([
            'ok' => true,
            'id' => (int) $req->id,
            'req_no' => (string) $req->req_no,
            'message' => "Requisition {$req->req_no} submitted for approval.",
        ], 201);
    }
}
