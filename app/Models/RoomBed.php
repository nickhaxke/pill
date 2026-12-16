<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RoomBed extends Model
{
    protected $table = 'rooms_beds';

    protected $fillable = [
        'centre_id',
        'room_name',
        'bed_label',
        'status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function activeAdmission(): HasOne
    {
        return $this->hasOne(Admission::class, 'bed_id')->where('admission_status', 'active');
    }

    public function displayLabel(): string
    {
        return "{$this->room_name} • {$this->bed_label}";
    }
}
