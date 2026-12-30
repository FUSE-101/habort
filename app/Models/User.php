<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_STAFF = 'staff';
    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function homeRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_STAFF => 'staff.dashboard',
            self::ROLE_ADMIN => 'admin.dashboard',
            default => 'customer.dashboard',
        };
    }

    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class, 'customer_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id');
    }

    public function alertPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class, 'user_id');
    }

    public function preAlerts(): HasMany
    {
        return $this->hasMany(PreAlert::class, 'customer_id');
    }

    public function consolidations(): HasMany
    {
        return $this->hasMany(Consolidation::class, 'customer_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'customer_id');
    }
}
