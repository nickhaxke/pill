<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCentreHandover extends Model
{
    protected $fillable = [
        'centre_id',
        'log_date',
        'shift_type',
        'summary_notes',
        'urgent_flags',
        'submitted_by',
        'verified_by',
        'acknowledged_by',
        'submitted_at',
        'verified_at',
        'acknowledged_at',
        'acknowledgment_notes',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
