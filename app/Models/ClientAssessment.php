<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Lang;

class ClientAssessment extends Model
{
    protected $fillable = [
        'client_id',
        'admission_id',
        'admission_intake_id',
        'centre_id',
        'referred_by',
        'presenting_problem',
        'insight_level',
        'accepts_treatment',
        'treatment_expectations',
        'readiness_stage',
        'behavioural_addictions',
        'behavioural_notes',
        'withdrawal_symptoms',
        'severe_withdrawal_history',
        'overdose_history',
        'withdrawal_risk_level',
        'needle_sharing_history',
        'height_cm',
        'weight_kg',
        'bmi',
        'spo2',
        'respiratory_rate',
        'medical_clearance_decision',
        'observation_status',
        'medical_officer_comments',
        'cleared_by',
        'cleared_at',
        'is_finalized',
        'finalized_by',
        'finalized_at',
        'mental_health_flags',
        'mse_profile',
        'mse_clinician_notes',
        'suicide_risk_level',
        'suicide_ideation_now',
        'suicide_plan_now',
        'past_suicide_attempt',
        'safety_plan',
        'trauma_flags',
        'family_therapy_contact',
        'family_support_level',
        'social_needs',
        'relapse_triggers',
        'coping_and_prevention_notes',
        'clinical_impression',
        'specialist_referral',
        'consent_confirmed',
        'consent_confirmed_at',
        'assessed_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'behavioural_addictions' => 'array',
            'withdrawal_symptoms' => 'array',
            'severe_withdrawal_history' => 'boolean',
            'overdose_history' => 'boolean',
            'needle_sharing_history' => 'boolean',
            'height_cm' => 'decimal:1',
            'weight_kg' => 'decimal:1',
            'bmi' => 'decimal:1',
            'cleared_at' => 'datetime',
            'is_finalized' => 'boolean',
            'finalized_at' => 'datetime',
            'mental_health_flags' => 'array',
            'mse_profile' => 'array',
            'suicide_ideation_now' => 'boolean',
            'suicide_plan_now' => 'boolean',
            'past_suicide_attempt' => 'boolean',
            'safety_plan' => 'array',
            'trauma_flags' => 'array',
            'social_needs' => 'array',
            'relapse_triggers' => 'array',
            'consent_confirmed' => 'boolean',
            'consent_confirmed_at' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(AdmissionIntake::class, 'admission_intake_id');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function clearer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleared_by');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function isHighSuicideRisk(): bool
    {
        return $this->suicide_risk_level === 'high_urgent' || $this->suicide_plan_now;
    }

    public function isHighWithdrawalRisk(): bool
    {
        return in_array($this->withdrawal_risk_level, ['high', 'severe'], true);
    }

    public function clearanceLabel(string $locale = 'en'): string
    {
        $key = match ($this->medical_clearance_decision) {
            'cleared' => 'clr_cleared',
            'detox_supervision' => 'clr_detox',
            'special_observation' => 'clr_special',
            'hospital_referral' => 'clr_hospital',
            'further_assessment' => 'clr_further',
            default => 'clr_pending',
        };

        return Lang::get('shms.'.$key, [], $locale);
    }
}
