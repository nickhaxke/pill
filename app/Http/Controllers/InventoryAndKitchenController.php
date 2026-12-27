<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\Centre;
use App\Models\DailyMealLog;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\StockTake;
use App\Models\StockTransfer;
use App\Models\SystemLookup;
use App\Services\AuditLogger;
use App\Services\CentreScopeService;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InventoryAndKitchenController extends Controller
{
    public function meals(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('kitchen.manage'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $activeCentre = $accessibleCentres->firstWhere('id', $centreId);
        $date = $request->input('date', today()->toDateString());
        $activeTab = in_array((string) $request->input('tab', 'meals'), ['meals', 'history'], true)
            ? (string) $request->input('tab', 'meals')
            : 'meals';
        $canManageInventory = $user->hasPermission('inventory.manage');

        $activeHeadcount = Admission::where('centre_id', $centreId)->where('admission_status', 'active')->count();
        $todayMeals = DailyMealLog::where('centre_id', $centreId)->whereDate('meal_date', $date)->get()->keyBy('meal_slot');

        $foodItems = InventoryItem::where('centre_id', $centreId)->where('store_category', 'kitchen_food')->orderBy('item_name')->get();
        $mealSlots = SystemLookup::forGroup('meal_slot');

        $todayIssues = InventoryMovement::query()
            ->with(['item:id,item_name,unit,sku,current_stock,reorder_level', 'recorder:id,name'])
            ->where('centre_id', $centreId)
            ->where('movement_type', 'meal_issue_out')
            ->whereDate('moved_at', $date)
            ->orderByDesc('moved_at')
            ->limit(60)
            ->get();

        $slotNameMap = [
            'breakfast' => 'Breakfast',
            'lunch' => 'Lunch',
            'dinner' => 'Dinner',
            'fruits_special' => 'Fruits & Special Diet',
        ];
        $issuesBySlot = [];
        foreach ($slotNameMap as $sKey => $sLabel) {
            $issuesBySlot[$sKey] = $todayIssues
                ->filter(fn (InventoryMovement $m) => str_contains((string) $m->note, "Used for {$sLabel}"))
                ->values();
        }

        $todayUsageSummary = $todayIssues
            ->groupBy('inventory_item_id')
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'item_name' => $first->item?->item_name ?? 'Item',
                    'unit' => $first->item?->unit ?? '',
                    'used_qty' => round((float) $group->sum('quantity'), 2),
                    'remaining_stock' => (float) ($first->item?->current_stock ?? 0),
                    'is_low' => $first->item ? ((float) $first->item->current_stock <= (float) $first->item->reorder_level) : false,
                    'entries_count' => $group->count(),
                ];
            })
            ->sortByDesc('used_qty')
            ->values();

        $selectedDate = Carbon::parse($date);
        $historyStart = $selectedDate->copy()->subDays(6)->toDateString();
        $historyEnd = $selectedDate->toDateString();
        $weekLogs = DailyMealLog::query()
            ->where('centre_id', $centreId)
            ->whereBetween('meal_date', [$historyStart, $historyEnd])
            ->get()
            ->groupBy(fn (DailyMealLog $log) => $log->meal_date?->toDateString());

        $weekHistory = collect(range(6, 0))->map(function (int $daysAgo) use ($selectedDate, $weekLogs) {
            $day = $selectedDate->copy()->subDays($daysAgo);
            $key = $day->toDateString();
            $logs = $weekLogs->get($key, collect());

            return [
                'date' => $key,
                'label' => $day->format('d M Y'),
                'logged' => $logs->count(),
                'portions' => (int) $logs->sum('portions_served'),
            ];
        })->values();

        return view('kitchen.meals', compact(
            'accessibleCentres',
            'centreId',
            'activeCentre',
            'date',
            'activeTab',
            'canManageInventory',
            'activeHeadcount',
            'todayMeals',
            'foodItems',
            'todayIssues',
            'issuesBySlot',
            'todayUsageSummary',
            'mealSlots',
            'weekHistory',
        ));
    }

    public function storeMeal(Request $request, CentreScopeService $scope, InventoryService $invSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('kitchen.manage'), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'meal_date' => ['required', 'date'],
            'meal_slot' => ['required', 'in:breakfast,lunch,dinner,fruits_special'],
            'menu_description' => ['required', 'string', 'max:255'],
            'portions_served' => ['required', 'integer', 'min:0'],
            'special_diet_notes' => ['nullable', 'string', 'max:255'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'min:0.1'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $headcount = Admission::where('centre_id', $centreId)->where('admission_status', 'active')->count();

        // Filter out blank ingredient rows
        $validIngredients = collect($data['ingredients'] ?? [])
            ->filter(fn ($row) => ! empty($row['inventory_item_id']) && ! empty($row['quantity']) && (float) $row['quantity'] > 0)
            ->values();

        if ($validIngredients->isNotEmpty()) {
            abort_unless($user->hasPermission('inventory.manage'), 403, 'You do not have permission to deduct kitchen store stock.');
        }

        $slotLabels = [
            'breakfast' => 'Breakfast',
            'lunch' => 'Lunch',
            'dinner' => 'Dinner',
            'fruits_special' => 'Fruits & Special Diet',
        ];
        $slotLabel = $slotLabels[$data['meal_slot']] ?? ucfirst($data['meal_slot']);

        $deductedCount = 0;

        DB::transaction(function () use ($centreId, $data, $headcount, $user, $validIngredients, $invSvc, $slotLabel, &$deductedCount) {
            $existing = DailyMealLog::where('centre_id', $centreId)
                ->whereDate('meal_date', $data['meal_date'])
                ->where('meal_slot', $data['meal_slot'])
                ->first();

            if ($existing) {
                $existing->update([
                    'menu_description' => $data['menu_description'],
                    'active_headcount' => $headcount,
                    'portions_served' => (int) $data['portions_served'],
                    'special_diet_notes' => $data['special_diet_notes'] ?? null,
                    'logged_by' => $user->id,
                ]);
            } else {
                DailyMealLog::create([
                    'centre_id' => $centreId,
                    'meal_date' => $data['meal_date'],
                    'meal_slot' => $data['meal_slot'],
                    'menu_description' => $data['menu_description'],
                    'active_headcount' => $headcount,
                    'portions_served' => (int) $data['portions_served'],
                    'special_diet_notes' => $data['special_diet_notes'] ?? null,
                    'logged_by' => $user->id,
                ]);
            }

            foreach ($validIngredients as $ing) {
                $invItem = InventoryItem::findOrFail((int) $ing['inventory_item_id']);
                abort_unless(
                    (int) $invItem->centre_id === $centreId && $invItem->store_category === 'kitchen_food',
                    403,
                    'Ingredients must belong to this centre\'s Kitchen Food Store.'
                );

                $invSvc->recordMovement(
                    $invItem,
                    'meal_issue_out',
                    (float) $ing['quantity'],
                    null,
                    null,
                    null,
                    null,
                    null,
                    "Used for {$slotLabel} ({$data['meal_date']})"
                );
                $deductedCount++;
            }
        });

        AuditLogger::record('kitchen.meal_logged', DailyMealLog::class, $centreId, null, [
            'slot' => $data['meal_slot'],
            'portions' => $data['portions_served'],
            'ingredients_deducted' => $deductedCount,
        ]);

        $msg = $deductedCount > 0
            ? "Meal log saved & {$deductedCount} pantry ingredient(s) deducted from Kitchen Store."
            : 'Meal log saved cleanly.';

        return back()->with('success', $msg);
    }

    /**
     * Dedicated fast endpoint for the "Record Kitchen Usage" Pop-Up Modal on /kitchen/meals.
     * Allows Cook to add all daily ingredients used in one step and deduct them atomically from Kitchen Store.
     */
    public function storeUsage(Request $request, CentreScopeService $scope, InventoryService $invSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('kitchen.manage') && $user->hasPermission('inventory.manage'), 403, 'You do not have permission to record kitchen usage.');

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'meal_date' => ['required', 'date'],
            'meal_slot' => ['required', 'in:breakfast,lunch,dinner,fruits_special,general'],
            'note' => ['nullable', 'string', 'max:200'],
            'ingredients' => ['required', 'array', 'min:1'],
            'ingredients.*.inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'ingredients.*.quantity' => ['required', 'numeric', 'min:0.1'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $slotLabels = [
            'breakfast' => 'Breakfast',
            'lunch' => 'Lunch',
            'dinner' => 'Dinner',
            'fruits_special' => 'Fruits & Special Diet',
            'general' => 'General Kitchen',
        ];
        $slotLabel = $slotLabels[$data['meal_slot']] ?? 'Kitchen';
        $extraNote = trim((string) ($data['note'] ?? ''));
        $movementNote = "Used for {$slotLabel} ({$data['meal_date']})".($extraNote !== '' ? " — {$extraNote}" : '');

        $deductedCount = 0;

        DB::transaction(function () use ($centreId, $data, $invSvc, $movementNote, &$deductedCount) {
            foreach ($data['ingredients'] as $ing) {
                $invItem = InventoryItem::findOrFail((int) $ing['inventory_item_id']);
                abort_unless(
                    (int) $invItem->centre_id === $centreId && $invItem->store_category === 'kitchen_food',
                    403,
                    'Ingredients must belong to this centre\'s Kitchen Food Store.'
                );

                $invSvc->recordMovement(
                    $invItem,
                    'meal_issue_out',
                    (float) $ing['quantity'],
                    null,
                    null,
                    null,
                    null,
                    null,
                    $movementNote
                );
                $deductedCount++;
            }
        });

        AuditLogger::record('kitchen.usage_recorded', InventoryMovement::class, $centreId, null, [
            'slot' => $data['meal_slot'],
            'date' => $data['meal_date'],
            'items_count' => $deductedCount,
        ]);

        return back()->with('success', "{$deductedCount} kitchen usage item(s) recorded & deducted from Kitchen Store.");
    }

    /**
     * Resolve allowed store categories strictly from DB permissions (no legacy roleEnum dependency).
     *
     * @return array<int, string>
     */
    private function allowedCategoriesFor(\App\Models\User $user): array
    {
        $hasBroadStoreAccess = $user->hasAnyPermission(['operations.write', 'admissions.manage', 'settings.inventory', 'finance.approve']);
        if (! $hasBroadStoreAccess) {
            if ($user->hasPermission('kitchen.manage') && ! $user->hasPermission('clinical.nurse')) {
                return ['kitchen_food'];
            }
            if ($user->hasPermission('clinical.nurse') && ! $user->hasPermission('kitchen.manage')) {
                return ['pharmacy_medical'];
            }
        }

        return ['kitchen_food', 'pharmacy_medical', 'housekeeping_supplies', 'maintenance_spares'];
    }

    public function inventory(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('inventory.manage'), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $allowedCategories = $this->allowedCategoriesFor($user);
        $isPureCook = $allowedCategories === ['kitchen_food'];

        $category = (string) $request->input('category', count($allowedCategories) === 1 ? $allowedCategories[0] : 'all');
        if ($category !== 'all' && ! in_array($category, $allowedCategories, true)) {
            $category = count($allowedCategories) === 1 ? $allowedCategories[0] : 'all';
        }
        $lowStockOnly = $request->boolean('low_stock');
        $search = trim((string) $request->input('q', ''));
        $activeTab = in_array((string) $request->input('tab', 'stock'), ['stock', 'movements', 'audits'], true)
            ? (string) $request->input('tab', 'stock')
            : 'stock';
        $perPage = in_array((int) $request->input('per_page', 25), [25, 50, 100], true)
            ? (int) $request->input('per_page', 25)
            : 25;
        $sort = in_array($request->input('sort'), ['item_name', 'sku', 'current_stock'], true)
            ? $request->input('sort')
            : 'item_name';
        $dir = in_array(strtolower($request->input('dir', 'asc')), ['asc', 'desc'], true)
            ? strtolower($request->input('dir', 'asc'))
            : 'asc';

        $baseQuery = InventoryItem::query()
            ->where(function ($q) use ($scopedCentreIds) {
                $q->whereIn('centre_id', $scopedCentreIds)->orWhereNull('centre_id');
            })
            ->whereIn('store_category', $allowedCategories)
            ->when($category !== 'all', fn ($q) => $q->where('store_category', $category));

        $totalItemsCount = (clone $baseQuery)->count();
        $lowCount = (clone $baseQuery)->whereColumn('current_stock', '<=', 'reorder_level')->count();
        $totalStockValue = (float) (clone $baseQuery)->selectRaw('COALESCE(SUM(current_stock * unit_avg_cost), 0) as total_val')->value('total_val');

        $items = (clone $baseQuery)
            ->with(['centre', 'batches'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('item_name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($lowStockOnly, fn ($q) => $q->whereColumn('current_stock', '<=', 'reorder_level'))
            ->when($sort === 'current_stock', fn ($q) => $q->orderBy('current_stock', $dir))
            ->when($sort === 'sku', fn ($q) => $q->orderBy('sku', $dir))
            ->when($sort === 'item_name', fn ($q) => $q->orderBy('item_name', $dir))
            ->paginate($perPage)
            ->withQueryString();

        $todayMovementsCount = InventoryMovement::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereDate('moved_at', today()->toDateString())
            ->whereHas('item', function ($q) use ($allowedCategories, $category) {
                $q->whereIn('store_category', $allowedCategories);
                if ($category !== 'all') {
                    $q->where('store_category', $category);
                }
            })
            ->count();

        $expiringBatches = InventoryBatch::query()
            ->with('item.centre')
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(60)->toDateString())
            ->orderBy('expiry_date')
            ->get();
        $expiringCount = $expiringBatches->filter(function ($eb) use ($allowedCategories, $category) {
            $itemCat = $eb->item?->store_category;
            if (! $itemCat || ! in_array($itemCat, $allowedCategories, true)) {
                return false;
            }

            return $category === 'all' || $itemCat === $category;
        })->count();

        $recentMovements = InventoryMovement::query()
            ->with(['item', 'centre', 'recorder'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereHas('item', function ($q) use ($allowedCategories, $category) {
                $q->whereIn('store_category', $allowedCategories);
                if ($category !== 'all') {
                    $q->where('store_category', $category);
                }
            })
            ->orderByDesc('moved_at')
            ->limit(30)
            ->get();

        $transfers = StockTransfer::query()
            ->with(['fromCentre', 'toCentre', 'item'])
            ->where(function ($q) use ($scopedCentreIds) {
                $q->whereIn('to_centre_id', $scopedCentreIds)->orWhereIn('from_centre_id', $scopedCentreIds);
            })
            ->whereHas('item', fn ($q) => $q->whereIn('store_category', $allowedCategories))
            ->latest('id')
            ->limit(15)
            ->get();

        $stockTakes = StockTake::query()
            ->with(['centre', 'item', 'conductor'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereIn('store_category', $allowedCategories)
            ->latest('id')
            ->limit(15)
            ->get();

        $allCentres = Centre::where('is_active', true)->orderBy('id')->get();
        $units = SystemLookup::forGroup('stock_unit');

        return view('inventory.index', compact(
            'items',
            'allowedCategories',
            'isPureCook',
            'activeTab',
            'perPage',
            'category',
            'lowStockOnly',
            'search',
            'sort',
            'dir',
            'totalItemsCount',
            'lowCount',
            'totalStockValue',
            'todayMovementsCount',
            'accessibleCentres',
            'expiringBatches',
            'expiringCount',
            'recentMovements',
            'transfers',
            'stockTakes',
            'allCentres',
            'units',
        ));
    }

    public function storeItem(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('inventory.manage'), 403, 'You do not have permission to manage inventory.');

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'store_category' => ['required', 'in:kitchen_food,pharmacy_medical,housekeeping_supplies,maintenance_spares'],
            'item_name' => ['required', 'string', 'max:191'],
            'unit' => ['required', 'string', 'max:24'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'unit_avg_cost' => ['required', 'numeric', 'min:0'],
            'tracks_expiry' => ['nullable', 'boolean'],
        ]);

        $allowed = $this->allowedCategoriesFor($user);
        abort_unless(in_array($data['store_category'], $allowed, true), 403, 'You are not authorized to create items in this store category.');

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $item = InventoryItem::create([
            'sku' => strtoupper(substr($data['store_category'], 0, 3)).'-'.strtoupper(Str::random(5)),
            'centre_id' => $centreId,
            'store_category' => $data['store_category'],
            'item_name' => $data['item_name'],
            'unit' => $data['unit'],
            'current_stock' => 0,
            'reorder_level' => (float) $data['reorder_level'],
            'unit_avg_cost' => (float) $data['unit_avg_cost'],
            'tracks_expiry' => $request->boolean('tracks_expiry') || $data['store_category'] === 'pharmacy_medical',
        ]);

        AuditLogger::record('inventory.item_created', $item, $centreId);

        return back()->with('success', "Store item '{$item->item_name}' created.");
    }

    public function recordMovement(Request $request, InventoryItem $item, CentreScopeService $scope, InventoryService $invSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('inventory.manage'), 403, 'You do not have permission to record inventory movements.');

        if ($item->centre_id) {
            $scope->assertCanAccessCentre($user, (int) $item->centre_id);
        } elseif (! $user->isGlobalRole()) {
            abort(403, 'Only HQ roles may modify global inventory items.');
        }

        $allowed = $this->allowedCategoriesFor($user);
        abort_unless(in_array($item->store_category, $allowed, true), 403, 'You are not authorized to manage stock in this store category.');

        $data = $request->validate([
            'movement_type' => ['required', 'in:purchase_in,donation_in,meal_issue_out,clinical_issue_out,housekeeping_out,expired_writeoff'],
            'quantity' => ['required', 'numeric', 'min:0.1'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'batch_no' => ['nullable', 'string', 'max:64'],
            'expiry_date' => ['nullable', 'date'],
            'donor_name' => ['nullable', 'string', 'max:191'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $movement = $invSvc->recordMovement(
            $item,
            $data['movement_type'],
            (float) $data['quantity'],
            isset($data['unit_cost']) ? (float) $data['unit_cost'] : null,
            $data['batch_no'] ?? null,
            $data['expiry_date'] ?? null,
            $data['donor_name'] ?? null,
            null,
            $data['note'] ?? null
        );

        AuditLogger::record("inventory.{$data['movement_type']}", $movement, $item->centre_id, null, [
            'item' => $item->item_name,
            'qty' => $data['quantity'],
        ]);

        return back()->with('success', "Stock movement recorded for {$item->item_name}.");
    }

    public function storeStockTake(Request $request, InventoryItem $item, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('inventory.manage'), 403, 'You do not have permission to submit stock-takes.');

        if ($item->centre_id) {
            $scope->assertCanAccessCentre($user, (int) $item->centre_id);
        } elseif (! $user->isGlobalRole()) {
            abort(403, 'Only HQ roles may audit global inventory items.');
        }

        $allowed = $this->allowedCategoriesFor($user);
        abort_unless(in_array($item->store_category, $allowed, true), 403, 'You are not authorized to audit stock in this store category.');

        $data = $request->validate([
            'physical_qty' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $systemQty = (float) $item->current_stock;
        $physicalQty = (float) $data['physical_qty'];
        $varianceQty = round($physicalQty - $systemQty, 2);
        $canAutoApprove = $user->hasPermission('finance.requisitions.approve');

        $take = StockTake::create([
            'audit_no' => 'AUD-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'centre_id' => $item->centre_id ?? $scope->activeFormCentreId($user),
            'store_category' => $item->store_category,
            'audit_date' => today()->toDateString(),
            'inventory_item_id' => $item->id,
            'system_qty' => $systemQty,
            'physical_qty' => $physicalQty,
            'variance_qty' => $varianceQty,
            'variance_value' => round($varianceQty * (float) $item->unit_avg_cost, 2),
            'reason' => $data['reason'],
            'status' => $canAutoApprove ? 'approved_hq' : 'submitted',
            'conducted_by' => $user->id,
            'approved_by' => $canAutoApprove ? $user->id : null,
        ]);

        if ($take->status === 'approved_hq' && $varianceQty != 0.0) {
            $item->update(['current_stock' => $physicalQty]);
            InventoryMovement::create([
                'inventory_item_id' => $item->id,
                'centre_id' => $item->centre_id,
                'movement_type' => 'stock_take_adjustment',
                'quantity' => abs($varianceQty),
                'unit_cost' => $item->unit_avg_cost,
                'note' => "Audit {$take->audit_no}: {$data['reason']}",
                'recorded_by' => $user->id,
                'approved_by' => $user->id,
                'moved_at' => now(),
            ]);
        }

        AuditLogger::record('inventory.stock_take', $take, $item->centre_id, ['system_qty' => $systemQty], ['physical_qty' => $physicalQty], $data['reason']);

        return back()->with('success', "Physical Stock-Take {$take->audit_no} recorded.");
    }

    public function approveStockTake(Request $request, StockTake $stockTake, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.requisitions.approve'), 403, 'Only Manager or Top Director can approve stock-take adjustments.');
        $scope->assertCanAccessCentre($user, (int) $stockTake->centre_id);
        abort_unless($stockTake->status === 'submitted', 422, 'Stock-Take has already been approved.');

        DB::transaction(function () use ($stockTake, $user) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($stockTake->inventory_item_id);
            $oldQty = (float) $item->current_stock;
            $newQty = (float) $stockTake->physical_qty;
            $diff = round($newQty - $oldQty, 2);

            if ($diff != 0.0) {
                $item->update(['current_stock' => $newQty]);
                InventoryMovement::create([
                    'inventory_item_id' => $item->id,
                    'centre_id' => $item->centre_id,
                    'movement_type' => 'stock_take_adjustment',
                    'quantity' => abs($diff),
                    'unit_cost' => $item->unit_avg_cost,
                    'note' => "HQ Approved Audit {$stockTake->audit_no}: {$stockTake->reason}",
                    'recorded_by' => $stockTake->conducted_by,
                    'approved_by' => $user->id,
                    'moved_at' => now(),
                ]);
            }

            $stockTake->update([
                'status' => 'approved_hq',
                'approved_by' => $user->id,
            ]);
        });

        AuditLogger::record('inventory.stock_take_approved', $stockTake, (int) $stockTake->centre_id);

        return back()->with('success', "Stock-Take {$stockTake->audit_no} approved and inventory reconciled.");
    }

    public function dispatchTransfer(Request $request, CentreScopeService $scope, InventoryService $invSvc): RedirectResponse
    {
        $user = $request->user();
        $role = $user->roleEnum();
        abort_unless(
            ($user->hasPermission('inventory.manage') && ! in_array($role, [UserRole::Cook, UserRole::Nurse], true))
            || $user->hasPermission('inventory.manage'),
            403,
            'Only authorized inventory/HQ staff can dispatch inter-centre transfers.'
        );
        abort_if($role === UserRole::Accountant && ! $user->hasPermission('inventory.manage'), 403, 'Accountant cannot dispatch inventory transfers.');

        $data = $request->validate([
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'to_centre_id' => ['required', 'integer', 'exists:centres,id'],
            'quantity' => ['required', 'numeric', 'min:0.1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $source = InventoryItem::findOrFail((int) $data['inventory_item_id']);
        if ($source->centre_id) {
            $scope->assertCanAccessCentre($user, (int) $source->centre_id);
        }
        abort_if((int) $source->centre_id === (int) $data['to_centre_id'], 422, 'Destination centre must differ from source centre.');

        $transfer = DB::transaction(function () use ($source, $data, $user, $invSvc) {
            $invSvc->recordMovement(
                $source,
                'hq_transfer_out',
                (float) $data['quantity'],
                null,
                null,
                null,
                null,
                null,
                $data['notes'] ?? "Transfer to centre #{$data['to_centre_id']}"
            );

            return StockTransfer::create([
                'transfer_no' => 'TRF-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'from_centre_id' => $source->centre_id,
                'to_centre_id' => (int) $data['to_centre_id'],
                'inventory_item_id' => $source->id,
                'quantity' => (float) $data['quantity'],
                'status' => 'dispatched',
                'dispatched_by' => $user->id,
                'dispatched_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);
        });

        AuditLogger::record('inventory.transfer_dispatched', $transfer, (int) $data['to_centre_id'], null, ['qty' => $data['quantity']]);

        return back()->with('success', "Transfer {$transfer->transfer_no} dispatched.");
    }

    public function receiveTransfer(Request $request, StockTransfer $transfer, CentreScopeService $scope, InventoryService $invSvc): RedirectResponse
    {
        $user = $request->user();
        $role = $user->roleEnum();
        abort_unless($user->hasPermission('inventory.manage'), 403, 'You do not have permission to receive inventory transfers.');
        $scope->assertCanAccessCentre($user, (int) $transfer->to_centre_id);
        abort_unless($transfer->status === 'dispatched', 422, 'Transfer is already processed.');

        $sourceCategory = $transfer->item?->store_category;
        if ($role === UserRole::Cook && $sourceCategory !== 'kitchen_food') {
            abort(403, 'Cook may only receive Kitchen Food transfers.');
        }
        if ($role === UserRole::Nurse && $sourceCategory !== 'pharmacy_medical') {
            abort(403, 'Nurse may only receive Pharmacy/Medical transfers.');
        }

        DB::transaction(function () use ($transfer, $user, $invSvc) {
            $source = $transfer->item;
            $destItem = InventoryItem::query()
                ->where('centre_id', $transfer->to_centre_id)
                ->where('store_category', $source->store_category)
                ->where('item_name', $source->item_name)
                ->first();

            if (! $destItem) {
                $destItem = InventoryItem::create([
                    'sku' => strtoupper(substr($source->store_category, 0, 3)).'-'.strtoupper(Str::random(5)),
                    'centre_id' => $transfer->to_centre_id,
                    'store_category' => $source->store_category,
                    'item_name' => $source->item_name,
                    'unit' => $source->unit,
                    'current_stock' => 0,
                    'reorder_level' => $source->reorder_level,
                    'unit_avg_cost' => $source->unit_avg_cost,
                    'tracks_expiry' => $source->tracks_expiry,
                ]);
            }

            $invSvc->recordMovement(
                $destItem,
                'hq_transfer_in',
                (float) $transfer->quantity,
                (float) $source->unit_avg_cost,
                null,
                null,
                null,
                null,
                "Received transfer {$transfer->transfer_no}"
            );

            $transfer->update([
                'status' => 'received_verified',
                'received_by' => $user->id,
                'received_at' => now(),
            ]);
        });

        AuditLogger::record('inventory.transfer_received', $transfer, (int) $transfer->to_centre_id);

        return back()->with('success', "Transfer {$transfer->transfer_no} verified and added to stock.");
    }
}
