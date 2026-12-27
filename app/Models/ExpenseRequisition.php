<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseRequisition extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'req_no',
        'centre_id',
        'category',
        'maintenance_ticket_id',
        'title',
        'justification',
        'estimated_total',
        'approved_total',
        'quote_photo_path',
        'status',
        'requested_by',
        'endorsed_by',
        'approved_by',
        'endorsed_at',
        'approved_at',
        'received_into_stock_at',
        'received_into_stock_by',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'estimated_total' => 'decimal:2',
            'approved_total' => 'decimal:2',
            'endorsed_at' => 'datetime',
            'approved_at' => 'datetime',
            'received_into_stock_at' => 'datetime',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function maintenanceTicket(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTicket::class, 'maintenance_ticket_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExpenseRequisitionItem::class, 'requisition_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function endorser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'endorsed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function disbursement(): HasOne
    {
        return $this->hasOne(ExpenseDisbursement::class, 'requisition_id');
    }

    public function stockReceiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_into_stock_by');
    }
}
