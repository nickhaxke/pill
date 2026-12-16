<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceTariff extends Model
{
    protected $fillable = [
        'code',
        'centre_id',
        'tier_scope',
        'category',
        'name',
        'default_price',
        'currency',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function centreOverrides(): HasMany
    {
        return $this->hasMany(CentreTariff::class, 'service_tariff_id');
    }

    public function priceForCentre(?int $centreId): float
    {
        if ($centreId) {
            $override = $this->relationLoaded('centreOverrides')
                ? $this->centreOverrides->firstWhere('centre_id', $centreId)
                : $this->centreOverrides()->where('centre_id', $centreId)->first();

            if ($override) {
                return (float) $override->price;
            }
        }

        return (float) $this->default_price;
    }

    public static function resolveForCentre(string $code, ?int $centreId, float $fallback = 0): array
    {
        $tariff = static::where('code', $code)->where('is_active', true)->first();

        return [
            'tariff' => $tariff,
            'price' => $tariff ? $tariff->priceForCentre($centreId) : $fallback,
        ];
    }
}
