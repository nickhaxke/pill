<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdmissionIntake extends Model
{
    use SoftDeletes;

    public const STAGE_DRAFT = 'draft';

    public const STAGE_AWAITING_CLINICAL = 'awaiting_clinical';

    public const STAGE_EMERGENCY_HOLD = 'emergency_hold';

    public const STAGE_CLINICAL_COMPLETED = 'clinical_completed';

    public const STAGE_AWAITING_RECOMMENDATION = 'awaiting_recommendation';

    public const STAGE_AWAITING_GM_DECISION = 'awaiting_gm_decision';

    public const STAGE_PENDING_ASSESSMENT = 'pending_assessment';

    public const STAGE_PENDING_DOCUMENTATION = 'pending_documentation';

    public const STAGE_APPROVED_AWAITING_FINANCE = 'approved_awaiting_finance';

    public const STAGE_READY_FOR_BED = 'ready_for_bed';

    public const STAGE_ADMITTED = 'admitted';

    public const STAGE_EXTERNAL_REFERRAL = 'external_medical_referral';

    public const STAGE_NOT_APPROVED = 'not_approved';

    public const STAGE_WITHDRAWN = 'withdrawn';

    /** @var array<int, string> */
    public const CLEARED_FINANCIAL_STATUSES = [
        'fully_paid',
        'approved_payment_plan',
        'fully_sponsored',
        'formally_waived',
    ];

    /** @var array<int, string> */
    public const TERMINAL_STAGES = [
        self::STAGE_ADMITTED,
        self::STAGE_EXTERNAL_REFERRAL,
        self::STAGE_NOT_APPROVED,
        self::STAGE_WITHDRAWN,
    ];

    protected $fillable = [
        'intake_ref',
        'centre_id',
        'client_id',
        'inquiry_id',
        'arrival_at',
        'arrival_mode',
        'referring_institution',
        'reason_for_rehab',
        'intake_stage',
        'administrative_notes',
        'supporting_documents',
        'emergency_flag',
        'emergency_notes',
        'emergency_triggered_by',
        'emergency_triggered_at',
        'emergency_acknowledged_by',
        'emergency_acknowledged_at',
        'emergency_responder_id',
        'emergency_action_status',
        'emergency_doctor_confirmed_by',
        'emergency_doctor_confirmed_at',
        'emergency_bypass_approved',
        'emergency_bypass_reason',
        'emergency_bypass_by',
        'emergency_bypass_at',
        'handed_over_by',
        'handed_over_at',
        'client_assessment_id',
        'clinical_recommendation',
        'clinical_assessed_by',
        'clinical_assessed_at',
        'doctor_clearance_status',
        'doctor_clearance_summary',
        'doctor_cleared_by',
        'doctor_cleared_at',
        'recommended_by',
        'recommended_at',
        'recommendation_notes',
        'decision_status',
        'decision_reason',
        'decided_by',
        'decided_at',
        'billing_agreement_id',
        'financial_clearance_status',
        'admission_id',
        'withdrawn_reason',
        'withdrawn_by',
        'withdrawn_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'arrival_at' => 'datetime',
            'supporting_documents' => 'array',
            'emergency_flag' => 'boolean',
            'emergency_triggered_at' => 'datetime',
            'emergency_acknowledged_at' => 'datetime',
            'emergency_doctor_confirmed_at' => 'datetime',
            'emergency_bypass_approved' => 'boolean',
            'emergency_bypass_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'clinical_assessed_at' => 'datetime',
            'doctor_cleared_at' => 'datetime',
            'recommended_at' => 'datetime',
            'decided_at' => 'datetime',
            'withdrawn_at' => 'datetime',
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

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(ClientAssessment::class, 'client_assessment_id');
    }

    public function billingAgreement(): BelongsTo
    {
        return $this->belongsTo(ClientBillingAgreement::class, 'billing_agreement_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function cautionDeposit(): HasOne
    {
        return $this->hasOne(ClientCautionDeposit::class, 'admission_intake_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function handedOverBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function doctorClearer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_cleared_by');
    }

    public function recommender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function emergencyTriggerer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emergency_triggered_by');
    }

    public function emergencyResponder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emergency_responder_id');
    }

    public function emergencyDoctorConfirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emergency_doctor_confirmed_by');
    }

    public function emergencyBypassApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emergency_bypass_by');
    }

    public function isEditableByReception(): bool
    {
        return in_array($this->intake_stage, [self::STAGE_DRAFT, self::STAGE_PENDING_DOCUMENTATION], true);
    }

    public function hasValidDoctorClearance(): bool
    {
        $admittable = ['cleared', 'detox_supervision'];
        // DEC-02 policy gate: Special Observation does NOT auto-authorize bed allocation unless explicitly enabled
        if (AppSetting::getVal('clinical_special_observation_allows_bed', '0') === '1') {
            $admittable[] = 'special_observation';
        }

        return in_array($this->doctor_clearance_status, $admittable, true)
            && $this->doctor_cleared_by !== null
            && $this->doctor_cleared_at !== null;
    }

    public function hasValidGmApproval(): bool
    {
        return $this->hasValidAdmissionApproval();
    }

    public function hasValidAdmissionApproval(): bool
    {
        return $this->decision_status === 'approved'
            && $this->decided_by !== null
            && $this->decided_at !== null;
    }

    public function hasValidFinancialClearance(): bool
    {
        return in_array($this->financial_clearance_status, self::CLEARED_FINANCIAL_STATUSES, true);
    }

    public function hasValidEmergencyBypass(): bool
    {
        return (bool) $this->emergency_flag
            && $this->emergency_doctor_confirmed_by !== null
            && (bool) $this->emergency_bypass_approved
            && $this->emergency_bypass_by !== null
            && $this->emergency_bypass_at !== null;
    }

    public function nextResponsibleDepartment(): string
    {
        return match ($this->intake_stage) {
            self::STAGE_DRAFT, self::STAGE_PENDING_DOCUMENTATION => 'Reception',
            self::STAGE_AWAITING_CLINICAL, self::STAGE_EMERGENCY_HOLD, self::STAGE_PENDING_ASSESSMENT => 'Clinical Team',
            self::STAGE_CLINICAL_COMPLETED => 'Doctor (Section R)',
            self::STAGE_APPROVED_AWAITING_FINANCE => 'Cashier / Finance',
            self::STAGE_AWAITING_RECOMMENDATION, self::STAGE_AWAITING_GM_DECISION => 'Admission Authorization',
            self::STAGE_READY_FOR_BED => 'Room / Bed Allocation',
            self::STAGE_ADMITTED => 'Admission Complete',
            default => 'Closed',
        };
    }

    public function stageLabel(): string
    {
        return match ($this->intake_stage) {
            self::STAGE_DRAFT => __('shms.intake_stage_draft'),
            self::STAGE_AWAITING_CLINICAL => __('shms.intake_stage_awaiting_clinical'),
            self::STAGE_EMERGENCY_HOLD => __('shms.intake_stage_emergency_hold'),
            self::STAGE_CLINICAL_COMPLETED => __('shms.intake_stage_awaiting_doctor'),
            self::STAGE_AWAITING_RECOMMENDATION => __('shms.intake_stage_awaiting_centre'),
            self::STAGE_AWAITING_GM_DECISION => __('shms.intake_stage_awaiting_gm'),
            self::STAGE_PENDING_ASSESSMENT => __('shms.intake_stage_pending_assessment'),
            self::STAGE_PENDING_DOCUMENTATION => __('shms.intake_stage_pending_docs'),
            self::STAGE_APPROVED_AWAITING_FINANCE => __('shms.intake_stage_awaiting_finance'),
            self::STAGE_READY_FOR_BED => __('shms.intake_stage_ready_for_bed'),
            self::STAGE_ADMITTED => __('shms.intake_stage_admitted'),
            self::STAGE_EXTERNAL_REFERRAL => __('shms.intake_stage_external_referral'),
            self::STAGE_NOT_APPROVED => __('shms.intake_stage_not_approved'),
            self::STAGE_WITHDRAWN => __('shms.intake_stage_withdrawn'),
            default => ucfirst(str_replace('_', ' ', (string) $this->intake_stage)),
        };
    }
}
