<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResidentVisitPass extends Model
{
    protected $table = 'resident_visits_passes';

    protected $fillable = [
        'centre_id',
        'admission_id',
        'client_id',
        'entry_type',
        'visitor_or_escort_name',
        'relationship',
        'phone',
        'items_brought',
        'contraband_cleared',
        'is_overnight',
        'probation_override_approved',
        'override_reason',
        'started_at',
        'expected_return_at',
        'ended_at',
        'status',
        'notes',
        'logged_by',
    ];

    protected function casts(): array
    {
        return [
            'contraband_cleared' => 'boolean',
            'is_overnight' => 'boolean',
            'probation_override_approved' => 'boolean',
            'started_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function logger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by');
    }
}
