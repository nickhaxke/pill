<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpdConsultation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'visit_no',
        'centre_id',
        'client_id',
        'inquiry_id',
        'visit_date',
        'consultation_status',
        'billing_clearance_status',
        'consultation_fee_amount',
        'recommended_program_months',
        'referral_source',
        'requires_doctor_review',
        'pushed_to_doctor_at',
        'doctor_push_reason',
        'doctor_reviewed_at',
        'doctor_reviewed_by',
        'doctor_clearance_notes',
        'triage_notes',
        'same_day_tests',
        'followup_tests_ordered',
        'attending_user_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'consultation_fee_amount' => 'decimal:2',
            'recommended_program_months' => 'integer',
            'requires_doctor_review' => 'boolean',
            'pushed_to_doctor_at' => 'datetime',
            'doctor_reviewed_at' => 'datetime',
            'same_day_tests' => 'array',
            'followup_tests_ordered' => 'array',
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

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function attendingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attending_user_id');
    }

    public function doctorReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_reviewed_by');
    }

    public function nursingVitals(): HasMany
    {
        return $this->hasMany(NursingVital::class, 'opd_consultation_id')->orderByDesc('recorded_at');
    }
}
