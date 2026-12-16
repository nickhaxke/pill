<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTake extends Model
{
    protected $fillable = [
        'audit_no',
        'centre_id',
        'store_category',
        'audit_date',
        'inventory_item_id',
        'system_qty',
        'physical_qty',
        'variance_qty',
        'variance_value',
        'reason',
        'status',
        'conducted_by',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'audit_date' => 'date',
            'system_qty' => 'decimal:2',
            'physical_qty' => 'decimal:2',
            'variance_qty' => 'decimal:2',
            'variance_value' => 'decimal:2',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conducted_by');
    }
}
