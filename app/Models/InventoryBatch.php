<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryBatch extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'centre_id',
        'batch_no',
        'expiry_date',
        'qty_remaining',
        'unit_cost',
        'source_type',
        'is_expired_locked',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'qty_remaining' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'is_expired_locked' => 'boolean',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function isExpired(): bool
    {
        return $this->is_expired_locked || ($this->expiry_date !== null && $this->expiry_date->isPast());
    }
}
