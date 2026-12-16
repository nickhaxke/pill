<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityAsset extends Model
{
    protected $fillable = [
        'centre_id',
        'asset_code',
        'name',
        'category',
        'condition_status',
    ];

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(MaintenanceTicket::class, 'asset_id');
    }
}
