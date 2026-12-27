<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HouseRoomInspection extends Model
{
    protected $fillable = [
        'centre_id',
        'room_label',
        'inspection_date',
        'cleanliness_status',
        'contraband_status',
        'safety_status',
        'notes',
        'incident_id',
        'maintenance_ticket_id',
        'inspected_by',
    ];

    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(BehaviorIncident::class, 'incident_id');
    }

    public function maintenanceTicket(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTicket::class, 'maintenance_ticket_id');
    }
}
