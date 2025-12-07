<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar',
        'status',
        'last_login',
        'failed_login_attempts',
        'locked_until',
        'two_factor_secret',
        'two_factor_confirmed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login' => 'datetime',
            'locked_until' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get the locations that belong to the user.
     */
    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'user_locations')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /**
     * Get the primary location for the user.
     */
    public function primaryLocation(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'user_locations')
            ->wherePivot('is_primary', true)
            ->withTimestamps();
    }

    /**
     * Check if user has access to a specific location.
     */
    public function hasLocationAccess(int $locationId): bool
    {
        return $this->locations()->where('locations.id', $locationId)->exists();
    }

    /**
     * Check if user has primary access to a specific location.
     */
    public function hasPrimaryLocationAccess(int $locationId): bool
    {
        return $this->primaryLocation()->where('locations.id', $locationId)->exists();
    }

    /**
     * Get user's primary location ID.
     */
    public function getPrimaryLocationId(): ?int
    {
        return $this->primaryLocation()->first()?->id;
    }

    /**
     * Check if user has permission for a specific location.
     */
    public function hasPermissionForLocation(string $permission, int $locationId): bool
    {
        if (!$this->hasLocationAccess($locationId)) {
            return false;
        }

        // Super admin has access to all locations
        if ($this->hasRole('super_admin')) {
            return $this->hasPermissionTo($permission);
        }

        // Regional manager can access multiple locations
        if ($this->hasRole('regional_manager')) {
            return $this->hasPermissionTo($permission);
        }

        // Other roles need specific permission for the location
        return $this->hasPermissionTo($permission);
    }

    /**
     * Check if user account is active and not locked.
     */
    public function isAccountActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->locked_until && now()->isBefore($this->locked_until)) {
            return false;
        }

        return true;
    }

    /**
     * Check if user account is locked.
     */
    public function isLocked(): bool
    {
        return $this->locked_until && now()->isBefore($this->locked_until);
    }

    /**
     * Lock user account for specified minutes.
     */
    public function lockAccount(int $minutes = 15): void
    {
        $this->update([
            'locked_until' => now()->addMinutes($minutes),
        ]);
    }

    /**
     * Unlock user account.
     */
    public function unlockAccount(): void
    {
        $this->update([
            'locked_until' => null,
            'failed_login_attempts' => 0,
        ]);
    }

    /**
     * Increment failed login attempts.
     */
    public function incrementFailedLoginAttempts(): void
    {
        $this->increment('failed_login_attempts');
        
        // Lock account after 5 failed attempts
        if ($this->failed_login_attempts >= 5) {
            $this->lockAccount(30); // Lock for 30 minutes
        }
    }

    /**
     * Reset failed login attempts.
     */
    public function resetFailedLoginAttempts(): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'last_login' => now(),
        ]);
    }

    /**
     * Update last login timestamp.
     */
    public function updateLastLogin(): void
    {
        $this->update(['last_login' => now()]);
    }

    /**
     * Get user's full profile with permissions and locations.
     */
    public function getProfileWithPermissions(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'status' => $this->status,
            'last_login' => $this->last_login,
            'roles' => $this->roles->pluck('name'),
            'permissions' => $this->getAllPermissions()->pluck('name'),
            'locations' => $this->locations->map(function ($location) {
                return [
                    'id' => $location->id,
                    'name' => $location->name,
                    'code' => $location->code,
                    'is_primary' => $location->pivot->is_primary,
                ];
            }),
            'primary_location_id' => $this->getPrimaryLocationId(),
        ];
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to only include users with specific role.
     */
    public function scopeRole($query, $role)
    {
        return $query->whereHas('roles', function ($q) use ($role) {
            $q->where('name', $role);
        });
    }
}
