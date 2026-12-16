<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalConsultation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'centre_id',
        'admission_id',
        'opd_consultation_id',
        'client_id',
        'doctor_id',
        'consulted_at',
        'chief_complaint',
        'clinical_findings',
        'diagnosis',
        'treatment_plan',
        'hospital_referral_name',
        'parent_safe_note',
    ];

    protected function casts(): array
    {
        return ['consulted_at' => 'datetime'];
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

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'consultation_id');
    }
}
