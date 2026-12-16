<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceTicket extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ticket_no',
        'centre_id',
        'asset_id',
        'title',
        'description',
        'urgency',
        'before_photo_path',
        'after_photo_path',
        'status',
        'reported_by',
        'verified_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(FacilityAsset::class, 'asset_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function requisitions(): HasMany
    {
        return $this->hasMany(ExpenseRequisition::class, 'maintenance_ticket_id');
    }
}
