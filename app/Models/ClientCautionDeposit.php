<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientCautionDeposit extends Model
{
    protected $fillable = [
        'deposit_ref',
        'centre_id',
        'client_id',
        'admission_intake_id',
        'admission_id',
        'required_amount',
        'held_amount',
        'refunded_amount',
        'forfeited_amount',
        'status',
        'receipt_no',
        'payment_method',
        'reference_no',
        'payer_name',
        'received_by',
        'received_at',
        'cashier_shift_id',
        'action_reason',
        'requested_action_amount',
        'action_requested_by',
        'action_requested_at',
        'action_approved_by',
        'action_approved_at',
        'action_decision_reason',
        'action_executed_by',
        'action_executed_at',
    ];

    protected function casts(): array
    {
        return [
            'required_amount' => 'decimal:2',
            'held_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'forfeited_amount' => 'decimal:2',
            'requested_action_amount' => 'decimal:2',
            'received_at' => 'datetime',
            'action_requested_at' => 'datetime',
            'action_approved_at' => 'datetime',
            'action_executed_at' => 'datetime',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(AdmissionIntake::class, 'admission_intake_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_approved_by');
    }

    public function currentHeldBalance(): string
    {
        $heldCents = (int) round(((float) $this->held_amount) * 100);
        $refundedCents = (int) round(((float) $this->refunded_amount) * 100);
        $forfeitedCents = (int) round(((float) $this->forfeited_amount) * 100);
        $net = max(0, $heldCents - $refundedCents - $forfeitedCents);

        return number_format($net / 100, 2, '.', '');
    }
}
