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
        'opening_notes',
        'cash_collected',
        'mobile_collected',
        'bank_collected',
        'cash_refunds',
        'counted_cash',
        'variance_amount',
        'closing_notes',
        'handover_notes',
        'status',
        'verified_by',
        'verified_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'opening_cash' => 'decimal:2',
            'cash_collected' => 'decimal:2',
            'mobile_collected' => 'decimal:2',
            'bank_collected' => 'decimal:2',
            'cash_refunds' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'variance_amount' => 'decimal:2',
        ];
    }

    public function expectedCashBalance(): string
    {
        $cents = (int) round(((float) $this->opening_cash) * 100)
            + (int) round(((float) $this->cash_collected) * 100)
            - (int) round(((float) $this->cash_refunds) * 100);

        return number_format($cents / 100, 2, '.', '');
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
