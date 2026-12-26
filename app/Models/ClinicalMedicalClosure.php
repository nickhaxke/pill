<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalMedicalClosure extends Model
{
    public const TYPE_MEDICAL_DISCHARGE = 'medical_discharge';

    public const TYPE_AMA = 'ama';

    public const TYPE_ABSCONDED = 'absconded';

    /** @var array<int, string> */
    public const TYPES = [
        self::TYPE_MEDICAL_DISCHARGE,
        self::TYPE_AMA,
        self::TYPE_ABSCONDED,
    ];

    protected $fillable = [
        'centre_id',
        'client_id',
        'admission_id',
        'closure_type',
        'condition_at_closure',
        'clinical_assessment',
        'medication_instructions',
        'mar_closed_at',
        'follow_up_recommendations',
        'referral_notes',
        'guardian_notified',
        'guardian_notification_notes',
        'incident_reference',
        'financial_handover_status',
        'doctor_id',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'guardian_notified' => 'boolean',
            'mar_closed_at' => 'datetime',
            'closed_at' => 'datetime',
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

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }
}
