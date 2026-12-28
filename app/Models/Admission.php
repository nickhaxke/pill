<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Admission extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'admission_code',
        'client_id',
        'centre_id',
        'bed_id',
        'inquiry_id',
        'opd_consultation_id',
        'admission_intake_id',
        'admitted_at',
        'probation_ends_at',
        'planned_months',
        'expected_discharge_at',
        'caution_money_amount',
        'caution_money_status',
        'actual_discharge_at',
        'discharge_type',
        'admission_status',
        'intake_notes',
        'screening_hiv',
        'screening_hep_b',
        'screening_tb_general',
        'screening_tests',
        'medical_certificate_submitted',
        'contract_signed_at',
        'contract_signatures',
        'admitted_by',
        'onboarded_at',
        'onboarded_by',
    ];

    protected function casts(): array
    {
        return [
            'admitted_at' => 'date',
            'probation_ends_at' => 'date',
            'expected_discharge_at' => 'date',
            'actual_discharge_at' => 'date',
            'contract_signed_at' => 'date',
            'onboarded_at' => 'datetime',
            'planned_months' => 'integer',
            'caution_money_amount' => 'decimal:2',
            'medical_certificate_submitted' => 'boolean',
            'screening_tests' => 'array',
            'contract_signatures' => 'array',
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

    public function bed(): BelongsTo
    {
        return $this->belongsTo(RoomBed::class, 'bed_id');
    }

    public function admittedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admitted_by');
    }

    public function belongings(): HasMany
    {
        return $this->hasMany(ClientBelonging::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(CentreTransfer::class)->orderByDesc('transferred_at');
    }

    public function rollCalls(): HasMany
    {
        return $this->hasMany(DailyRollCall::class);
    }

    public function sessionAttendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function behaviorIncidents(): HasMany
    {
        return $this->hasMany(BehaviorIncident::class)->orderByDesc('occurred_at');
    }

    public function billingAgreement(): HasOne
    {
        return $this->hasOne(ClientBillingAgreement::class)->latestOfMany('id');
    }

    public function stayDayCount(): int
    {
        $end = $this->actual_discharge_at ?? now();

        return max(1, (int) $this->admitted_at->diffInDays($end) + 1);
    }

    public function isInProbation(): bool
    {
        return $this->admission_status === 'active' && $this->stayDayCount() <= 90;
    }

    public function isDetoxWindow(): bool
    {
        return $this->admission_status === 'active' && $this->stayDayCount() <= 14;
    }

    public function probationDayCount(): int
    {
        return min(90, $this->stayDayCount());
    }

    public function aaNaAttendedCount(): int
    {
        return (int) $this->sessionAttendances()->where('attended', true)->count();
    }
}
