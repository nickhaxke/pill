<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientGuardian extends Model
{
    protected $fillable = [
        'client_id',
        'role_type',
        'full_name',
        'relationship',
        'phone',
        'alt_phone',
        'email',
        'street',
        'ward',
        'district',
        'region',
        'is_primary',
        'can_receive_reports',
        'can_authorize_discharge',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'can_receive_reports' => 'boolean',
            'can_authorize_discharge' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function roleLabel(string $locale = 'en'): string
    {
        return match ($this->role_type) {
            'next_of_kin' => $locale === 'sw' ? 'Ndugu wa Karibu' : 'Next of Kin',
            'sponsor' => $locale === 'sw' ? 'Mfadhili' : 'Sponsor',
            default => $locale === 'sw' ? 'Ndugu & Mfadhili' : 'Kin & Sponsor',
        };
    }

    public function formattedAddress(): ?string
    {
        $parts = array_filter([$this->street, $this->ward, $this->district, $this->region]);

        return ! empty($parts) ? implode(', ', $parts) : null;
    }
}
