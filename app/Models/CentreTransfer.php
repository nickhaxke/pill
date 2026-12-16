<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentreTransfer extends Model
{
    protected $fillable = [
        'admission_id',
        'from_centre_id',
        'to_centre_id',
        'from_bed_id',
        'to_bed_id',
        'reason',
        'approved_by',
        'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'transferred_at' => 'datetime',
        ];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function fromCentre(): BelongsTo
    {
        return $this->belongsTo(Centre::class, 'from_centre_id');
    }

    public function toCentre(): BelongsTo
    {
        return $this->belongsTo(Centre::class, 'to_centre_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
