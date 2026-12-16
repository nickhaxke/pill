<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransfer extends Model
{
    protected $fillable = [
        'transfer_no',
        'from_centre_id',
        'to_centre_id',
        'inventory_item_id',
        'quantity',
        'status',
        'dispatched_by',
        'received_by',
        'dispatched_at',
        'received_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'dispatched_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function fromCentre(): BelongsTo
    {
        return $this->belongsTo(Centre::class, 'from_centre_id');
    }

    public function toCentre(): BelongsTo
    {
        return $this->belongsTo(Centre::class, 'to_centre_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
