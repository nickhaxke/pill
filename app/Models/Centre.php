<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Centre extends Model
{
    protected static function booted(): void
    {
        static::deleting(function (Centre $centre): bool {
            if ($centre->admissions()->exists() || $centre->beds()->exists()) {
                throw new \RuntimeException('Cannot delete a centre that has historical admissions or beds. Deactivate it instead.');
            }

            return true;
        });
    }

    protected $fillable = [
        'code',
        'name',
        'tier',
        'region',
        'address',
        'phone',
        'bed_capacity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'bed_capacity' => 'integer',
        ];
    }

    public function beds(): HasMany
    {
        return $this->hasMany(RoomBed::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'centre_user')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class);
    }

    public function activeAdmissions(): HasMany
    {
        return $this->hasMany(Admission::class)->where('admission_status', 'active');
    }

    public function rollCalls(): HasMany
    {
        return $this->hasMany(DailyRollCall::class);
    }

    public function programSessions(): HasMany
    {
        return $this->hasMany(ProgramSession::class);
    }

    public function behaviorIncidents(): HasMany
    {
        return $this->hasMany(BehaviorIncident::class);
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(DailyCentreHandover::class);
    }

    public function isVip(): bool
    {
        return $this->tier === 'vip';
    }

    public function monthlyTariffCode(): string
    {
        return $this->isVip() ? 'TRF-VIP01' : 'TRF-STD01';
    }

    public function monthlyFallbackFee(): float
    {
        return $this->isVip() ? 1200000 : 500000;
    }
}
