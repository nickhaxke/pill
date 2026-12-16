<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NursingVital extends Model
{
    protected $fillable = [
        'centre_id',
        'admission_id',
        'opd_consultation_id',
        'client_id',
        'nurse_id',
        'recorded_at',
        'bp_systolic',
        'bp_diastolic',
        'pulse',
        'temp_c',
        'weight_kg',
        'withdrawal_score',
        'nursing_note',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'temp_c' => 'decimal:1',
            'weight_kg' => 'decimal:1',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function opdConsultation(): BelongsTo
    {
        return $this->belongsTo(OpdConsultation::class, 'opd_consultation_id');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }
}
