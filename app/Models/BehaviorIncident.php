<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BehaviorIncident extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'centre_id',
        'admission_id',
        'client_id',
        'occurred_at',
        'category',
        'severity',
        'title',
        'description',
        'action_taken',
        'maintenance_ticket_id',
        'damage_fee_amount',
        'share_with_parent',
        'photo_path',
        'reported_by',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'share_with_parent' => 'boolean',
            'reviewed_at' => 'datetime',
            'damage_fee_amount' => 'decimal:2',
        ];
    }

    public function maintenanceTicket(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTicket::class, 'maintenance_ticket_id');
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

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
