<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SailingSchedule extends Model
{
    protected $fillable = [
        'route_id', 'vessel', 'departure_at', 'booking_cutoff_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
            'booking_cutoff_at' => 'datetime',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(ShippingRoute::class, 'route_id');
    }

    public function scopeNextSailing(Builder $query): Builder
    {
        return $query->whereHas('route', fn (Builder $q) => $q->where('freight_mode', 'sea')->where('is_active', true))
            ->whereIn('status', ['scheduled', 'delayed'])
            ->where('departure_at', '>=', now())
            ->orderBy('departure_at');
    }

    public function scopeNextDeparture(Builder $query): Builder
    {
        return $query->whereHas('route', fn (Builder $q) => $q->where('is_active', true))
            ->whereIn('status', ['scheduled', 'delayed'])
            ->where('departure_at', '>=', now())
            ->orderBy('departure_at');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'delayed' => 'Delayed',
            'departed' => 'Departed',
            'cancelled' => 'Cancelled',
            default => 'On schedule',
        };
    }
}
