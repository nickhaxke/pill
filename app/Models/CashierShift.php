<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashierShift extends Model
{
    protected $fillable = [
        'shift_no',
        'centre_id',
        'cashier_user_id',
        'opened_at',
        'closed_at',
        'opening_cash',
        'cash_collected',
        'mobile_collected',
        'bank_collected',
        'counted_cash',
        'variance_amount',
        'status',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'verified_at' => 'datetime',
            'opening_cash' => 'decimal:2',
            'cash_collected' => 'decimal:2',
            'mobile_collected' => 'decimal:2',
            'bank_collected' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'variance_amount' => 'decimal:2',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
