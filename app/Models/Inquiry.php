<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ref_code',
        'centre_id',
        'caller_name',
        'caller_phone',
        'relationship',
        'channel',
        'client_alias',
        'substance_concern',
        'referral_source',
        'status',
        'follow_up_at',
        'handled_by',
        'notes',
        'closed_reason',
        'converted_intake_id',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_at' => 'date',
        ];
    }

    public function convertedIntake(): BelongsTo
    {
        return $this->belongsTo(AdmissionIntake::class, 'converted_intake_id');
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
