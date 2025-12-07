<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'address',
        'timezone',
        'currency',
        'tax_rate',
        'is_active',
    ];

    protected $casts = [
        'tax_rate' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    /**
     * Get the users that belong to this location.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_locations')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    /**
     * Get the primary users for this location.
     */
    public function primaryUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_locations')
            ->wherePivot('is_primary', true)
            ->withTimestamps();
    }

    /**
     * Get the transactions for this location.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the products for this location.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Get the categories for this location.
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * Get the stock logs for this location.
     */
    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class);
    }

    /**
     * Scope a query to only include active locations.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the formatted tax rate as percentage.
     */
    public function getTaxRatePercentageAttribute(): string
    {
        return ($this->tax_rate * 100) . '%';
    }

    /**
     * Check if user has access to this location.
     */
    public function hasUserAccess(User $user): bool
    {
        return $this->users()->where('users.id', $user->id)->exists();
    }

    /**
     * Check if user has primary access to this location.
     */
    public function hasUserPrimaryAccess(User $user): bool
    {
        return $this->primaryUsers()->where('users.id', $user->id)->exists();
    }
}