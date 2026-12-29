<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Services\AuthorizationService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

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
        'department_id',
        'position_id',
        'reports_to_user_id',
        'employment_type',
        'base_salary',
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

    public function mobileDeviceTokens(): HasMany
    {
        return $this->hasMany(MobileDeviceToken::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reports_to_user_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role')
            ->withPivot(['centre_id', 'is_primary', 'assigned_by'])
            ->withTimestamps();
    }

    public function orgAssignments(): HasMany
    {
        return $this->hasMany(UserOrgAssignment::class);
    }

    public function hasPermission(string $permissionSlug): bool
    {
        return app(AuthorizationService::class)->hasPermission($this, $permissionSlug);
    }

    /**
     * @param  array<int, string>  $permissionSlugs
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        return app(AuthorizationService::class)->hasAnyPermission($this, $permissionSlugs);
    }

    /**
     * @return array<int, string>
     */
    public function allRoleSlugs(): array
    {
        $slugs = [$this->roleEnum()->value];
        if ($this->exists) {
            $dbSlugs = $this->roles()->where('roles.is_active', true)->pluck('roles.slug')->all();
            $slugs = array_values(array_unique(array_merge($slugs, $dbSlugs)));
        }

        return $slugs;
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
