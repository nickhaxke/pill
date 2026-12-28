<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientBillingAgreement extends Model
{
    protected $fillable = [
        'admission_id',
        'opd_consultation_id',
        'admission_intake_id',
        'client_id',
        'payer_mode',
        'sponsor_name',
        'monthly_agreed_fee',
        'sponsor_monthly_share',
        'family_monthly_share',
        'billing_cycle_day',
        'financial_clearance_status',
        'credit_approved_by',
        'credit_due_date',
        'sponsor_verified_by',
        'sponsor_verified_at',
        'sponsor_document_path',
        'agreement_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'monthly_agreed_fee' => 'decimal:2',
            'sponsor_monthly_share' => 'decimal:2',
            'family_monthly_share' => 'decimal:2',
            'credit_due_date' => 'date',
            'sponsor_verified_at' => 'datetime',
        ];
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(AdmissionIntake::class, 'admission_intake_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(ClientInvoice::class, 'agreement_id');
    }
}
