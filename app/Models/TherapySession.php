<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TherapySession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'centre_id',
        'admission_id',
        'client_id',
        'psychologist_id',
        'session_date',
        'mode',
        'mood_state',
        'relapse_risk',
        'progress_score',
        'triggers_noted',
        'confidential_clinical_notes',
        'parent_safe_summary',
        'next_goal',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'progress_score' => 'integer',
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

    public function psychologist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'psychologist_id');
    }
}
