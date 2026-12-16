<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prescription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'centre_id',
        'admission_id',
        'client_id',
        'consultation_id',
        'doctor_id',
        'inventory_item_id',
        'drug_name',
        'dosage',
        'qty_per_dose',
        'route',
        'freq_morning',
        'freq_noon',
        'freq_evening',
        'freq_night',
        'start_date',
        'end_date',
        'instructions',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'freq_morning' => 'boolean',
            'freq_noon' => 'boolean',
            'freq_evening' => 'boolean',
            'freq_night' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'qty_per_dose' => 'decimal:2',
        ];
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function administrations(): HasMany
    {
        return $this->hasMany(MedicationAdministration::class);
    }

    public function hasSlot(string $slot): bool
    {
        return match ($slot) {
            'morning' => $this->freq_morning,
            'noon' => $this->freq_noon,
            'evening' => $this->freq_evening,
            'night' => $this->freq_night,
            default => false,
        };
    }
}
