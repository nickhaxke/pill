<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_no',
        'agreement_id',
        'client_id',
        'centre_id',
        'payer_type',
        'billing_period',
        'subtotal',
        'discount_total',
        'net_total',
        'amount_paid',
        'due_date',
        'status',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'net_total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(ClientBillingAgreement::class, 'agreement_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClientBillItem::class, 'invoice_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(BillAdjustment::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ClientPayment::class, 'invoice_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function balanceDue(): float
    {
        if (in_array($this->status, ['voided', 'waived'], true)) {
            return 0.0;
        }

        return max(0.0, (float) $this->net_total - (float) $this->amount_paid);
    }
}
