<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected static function booted(): void
    {
        static::deleting(function (InventoryItem $item): bool {
            if ($item->movements()->exists()) {
                throw new \RuntimeException('Cannot delete an inventory item with movement history. Deactivate it instead.');
            }

            return true;
        });
    }

    protected $fillable = [
        'sku',
        'centre_id',
        'store_category',
        'item_name',
        'unit',
        'current_stock',
        'reorder_level',
        'unit_avg_cost',
        'tracks_expiry',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:2',
            'reorder_level' => 'decimal:2',
            'unit_avg_cost' => 'decimal:2',
            'tracks_expiry' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->orderByDesc('moved_at');
    }

    public function isLowStock(): bool
    {
        return (float) $this->current_stock <= (float) $this->reorder_level;
    }

    public function stockValue(): float
    {
        return (float) $this->current_stock * (float) $this->unit_avg_cost;
    }
}
