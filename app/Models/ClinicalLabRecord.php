<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalLabRecord extends Model
{
    protected $fillable = [
        'centre_id',
        'admission_id',
        'admission_intake_id',
        'client_id',
        'consultation_id',
        'ordered_by',
        'ordered_at',
        'test_type',
        'clinical_indication',
        'collection_status',
        'result_status',
        'facility_name',
        'tested_at',
        'result_summary',
        'attachment_path',
        'is_confidential',
        'uploaded_by',
        'reviewed_by',
        'reviewed_at',
        'review_interpretation',
        'follow_up_action',
    ];

    protected function casts(): array
    {
        return [
            'tested_at' => 'date',
            'ordered_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'is_confidential' => 'boolean',
        ];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(AdmissionIntake::class, 'admission_intake_id');
    }

    public function orderer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ordered_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
