<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $attributes = [
        'preferred_lang' => 'en',
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role_key',
        'scope_mode',
        'preferred_lang',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'role_key' => UserRole::class,
        ];
    }

    public function centres(): BelongsToMany
    {
        return $this->belongsToMany(Centre::class, 'centre_user')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function systemNotifications(): HasMany
    {
        return $this->hasMany(SystemNotification::class);
    }

    public function roleEnum(): UserRole
    {
        if ($this->role_key instanceof UserRole) {
            return $this->role_key;
        }

        return UserRole::tryFrom((string) $this->role_key) ?? UserRole::AssistantSupervisor;
    }

    public function roleLabel(?string $locale = null): string
    {
        return $this->roleEnum()->label($locale ?? app()->getLocale());
    }

    public function isGlobalRole(): bool
    {
        return $this->roleEnum()->isGlobal();
    }

    /**
     * @return array<int, int>
     */
    public function accessibleCentreIds(): array
    {
        if ($this->isGlobalRole()) {
            return Centre::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return $this->centres()
            ->where('centres.is_active', true)
            ->orderByDesc('centre_user.is_primary')
            ->orderBy('centres.id')
            ->pluck('centres.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function canAccessCentre(int $centreId): bool
    {
        return in_array($centreId, $this->accessibleCentreIds(), true);
    }

    public function primaryCentreId(): ?int
    {
        $ids = $this->accessibleCentreIds();

        return $ids[0] ?? null;
    }
}
