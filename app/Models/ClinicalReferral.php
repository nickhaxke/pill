<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalReferral extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_APPROVED_ARRANGED = 'approved_arranged';

    public const STATUS_SENT_TO_HOSPITAL = 'sent_to_hospital';

    public const STATUS_ADMITTED_ELSEWHERE = 'admitted_elsewhere';

    public const STATUS_RETURNED_TO_CENTRE = 'returned_to_centre';

    public const STATUS_REASSESSED = 'reassessed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_CLOSED = 'closed';

    /** @var array<int, string> */
    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_APPROVED_ARRANGED,
        self::STATUS_SENT_TO_HOSPITAL,
        self::STATUS_ADMITTED_ELSEWHERE,
        self::STATUS_RETURNED_TO_CENTRE,
        self::STATUS_REASSESSED,
        self::STATUS_CANCELLED,
        self::STATUS_CLOSED,
    ];

    /** @var array<int, string> */
    public const OPEN_STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_APPROVED_ARRANGED,
        self::STATUS_SENT_TO_HOSPITAL,
        self::STATUS_ADMITTED_ELSEWHERE,
        self::STATUS_RETURNED_TO_CENTRE,
        self::STATUS_REASSESSED,
    ];

    protected $fillable = [
        'referral_no',
        'centre_id',
        'client_id',
        'admission_id',
        'admission_intake_id',
        'referred_by',
        'destination_hospital',
        'referral_reason',
        'clinical_indication',
        'referral_date',
        'accompanying_staff',
        'status',
        'return_date',
        'return_status',
        'return_assessment',
        'reassessed_by',
        'reassessed_at',
        'closed_by',
        'closed_at',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'referral_date' => 'date',
            'return_date' => 'date',
            'reassessed_at' => 'datetime',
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

    public function intake(): BelongsTo
    {
        return $this->belongsTo(AdmissionIntake::class, 'admission_intake_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function reassessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reassessed_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
