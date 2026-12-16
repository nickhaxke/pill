<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExpenseDisbursement extends Model
{
    protected $fillable = [
        'requisition_id',
        'custodian_user_id',
        'disbursed_amount',
        'channel',
        'transaction_ref',
        'disbursed_at',
        'retirement_due_at',
        'disbursed_by',
    ];

    protected function casts(): array
    {
        return [
            'disbursed_amount' => 'decimal:2',
            'disbursed_at' => 'datetime',
            'retirement_due_at' => 'datetime',
        ];
    }

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(ExpenseRequisition::class, 'requisition_id');
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_user_id');
    }

    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function retirement(): HasOne
    {
        return $this->hasOne(ExpenseRetirement::class, 'disbursement_id');
    }

    public function isOverdueUnretired(): bool
    {
        if ($this->retirement && $this->retirement->status === 'verified') {
            return false;
        }

        return $this->retirement_due_at->isPast() && ! $this->retirement;
    }
}
