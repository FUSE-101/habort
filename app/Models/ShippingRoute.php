<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingRoute extends Model
{
    protected $table = 'routes';

    protected $fillable = [
        'name', 'freight_mode', 'origin', 'destination', 'transit_days', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'transit_days' => 'integer',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(SailingSchedule::class, 'route_id');
    }

    public function rates(): HasMany
    {
        return $this->hasMany(Rate::class, 'route_id');
    }

    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class, 'route_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function modeLabel(): string
    {
        return $this->freight_mode === 'air' ? 'Air freight' : 'Sea freight';
    }
}
