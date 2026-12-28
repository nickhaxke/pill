<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function recordMovement(
        InventoryItem $item,
        string $movementType,
        float $quantity,
        ?float $unitCost = null,
        ?string $batchNo = null,
        ?string $expiryDate = null,
        ?string $donorName = null,
        ?int $requisitionId = null,
        ?string $note = null,
    ): InventoryMovement {
        return DB::transaction(function () use (
            $item,
            $movementType,
            $quantity,
            $unitCost,
            $batchNo,
            $expiryDate,
            $donorName,
            $requisitionId,
            $note
        ) {
            /** @var InventoryItem $lockedItem */
            $lockedItem = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);

            $isInbound = in_array($movementType, ['purchase_in', 'donation_in', 'hq_transfer_in'], true);
            $batch = null;

            if ($isInbound) {
                $effectiveCost = $unitCost ?? (float) $lockedItem->unit_avg_cost;
                $lockedItem->update([
                    'current_stock' => round((float) $lockedItem->current_stock + $quantity, 2),
                    'unit_avg_cost' => $effectiveCost > 0 ? $effectiveCost : $lockedItem->unit_avg_cost,
                ]);

                if ($lockedItem->tracks_expiry || $batchNo || $expiryDate) {
                    $batch = InventoryBatch::create([
                        'inventory_item_id' => $lockedItem->id,
                        'centre_id' => $lockedItem->centre_id,
                        'batch_no' => $batchNo ?: 'BCH-'.now()->format('Ymd-His'),
                        'expiry_date' => $expiryDate,
                        'qty_remaining' => $quantity,
                        'unit_cost' => $effectiveCost,
                        'source_type' => $movementType === 'donation_in' ? 'donation' : ($movementType === 'hq_transfer_in' ? 'hq_transfer' : 'purchase'),
                        'is_expired_locked' => $expiryDate ? now()->startOfDay()->gt(Carbon::parse($expiryDate)) : false,
                    ]);
                }
            } else {
                // Outbound movement
                if ((float) $lockedItem->current_stock < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => "Insufficient stock for {$lockedItem->item_name}. Available: {$lockedItem->current_stock} {$lockedItem->unit}.",
                    ]);
                }

                // Rule 6.1: Multi-batch FIFO deduction & expiry lock on expiry-tracked items
                if ($lockedItem->tracks_expiry) {
                    $batches = InventoryBatch::query()
                        ->where('inventory_item_id', $lockedItem->id)
                        ->where('qty_remaining', '>', 0)
                        ->orderBy('expiry_date')
                        ->lockForUpdate()
                        ->get();

                    if ($movementType !== 'expired_writeoff') {
                        $oldest = $batches->first();
                        if ($oldest && $oldest->isExpired()) {
                            $oldest->update(['is_expired_locked' => true]);
                            throw ValidationException::withMessages([
                                'quantity' => "EXPIRY LOCK: Batch {$oldest->batch_no} expired on {$oldest->expiry_date?->format('Y-m-d')}. Run an Expired Write-Off instead of issuing.",
                            ]);
                        }
                    }

                    $remainingToDeduct = $quantity;
                    foreach ($batches as $candidate) {
                        if ($remainingToDeduct <= 0) {
                            break;
                        }
                        if ($movementType !== 'expired_writeoff' && $candidate->isExpired()) {
                            $candidate->update(['is_expired_locked' => true]);

                            continue;
                        }
                        $deduct = min((float) $candidate->qty_remaining, $remainingToDeduct);
                        if ($deduct > 0) {
                            $candidate->decrement('qty_remaining', $deduct);
                            $remainingToDeduct = round($remainingToDeduct - $deduct, 2);
                            $batch ??= $candidate;
                        }
                    }
                }

                $lockedItem->update([
                    'current_stock' => round((float) $lockedItem->current_stock - $quantity, 2),
                ]);
            }

            $movement = InventoryMovement::create([
                'inventory_item_id' => $lockedItem->id,
                'batch_id' => $batch?->id,
                'centre_id' => $lockedItem->centre_id,
                'movement_type' => $movementType,
                'quantity' => $quantity,
                'unit_cost' => $unitCost ?? (float) $lockedItem->unit_avg_cost,
                'reference_requisition_id' => $requisitionId,
                'donor_name' => $donorName,
                'note' => $note,
                'recorded_by' => Auth::id(),
                'moved_at' => now(),
            ]);

            if ($lockedItem->isLowStock() && $lockedItem->centre_id) {
                AlertService::notifyLeadershipAndCentreHead(
                    (int) $lockedItem->centre_id,
                    'warning',
                    'low_stock',
                    "Low Stock: {$lockedItem->item_name}",
                    "Remaining balance is {$lockedItem->current_stock} {$lockedItem->unit} (Reorder level: {$lockedItem->reorder_level}).",
                    route('inventory.index', ['centre_id' => $lockedItem->centre_id])
                );
            }

            return $movement;
        });
    }
}
