<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicationAdministration extends Model
{
    protected $fillable = [
        'prescription_id',
        'admission_id',
        'client_id',
        'centre_id',
        'scheduled_date',
        'slot',
        'status',
        'stock_deducted',
        'administered_at',
        'nurse_id',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'administered_at' => 'datetime',
            'stock_deducted' => 'boolean',
        ];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }
}
