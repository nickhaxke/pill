<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientPayment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'receipt_no',
        'invoice_id',
        'client_id',
        'centre_id',
        'cashier_shift_id',
        'amount',
        'payment_method',
        'reference_no',
        'payer_name',
        'payer_relationship',
        'notes',
        'paid_at',
        'received_by',
        'verified_by',
        'verification_status',
        'reprint_count',
        'last_reprinted_at',
        'last_reprinted_by',
        'reversed_payment_id',
        'reversal_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'last_reprinted_at' => 'datetime',
            'reprint_count' => 'integer',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class, 'original_payment_id');
    }

    public function refundableBalance(): string
    {
        $paidCents = (int) round(((float) $this->amount) * 100);
        $refundedCents = (int) round(((float) $this->refunds()->whereIn('status', ['pending', 'approved', 'executed'])->sum('amount')) * 100);

        return number_format(max(0, $paidCents - $refundedCents) / 100, 2, '.', '');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(ClientInvoice::class, 'invoice_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
