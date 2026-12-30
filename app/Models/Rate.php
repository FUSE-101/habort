<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rate extends Model
{
    protected $fillable = [
        'route_id', 'pricing_basis', 'unit_price', 'minimum_charge',
        'volumetric_divisor', 'effective_from', 'effective_to', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'minimum_charge' => 'decimal:2',
            'volumetric_divisor' => 'integer',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(ShippingRoute::class, 'route_id');
    }

    public function scopeEffective(Builder $query, ?string $date = null): Builder
    {
        $on = $date ?: now()->toDateString();

        return $query->where('is_active', true)
            ->whereDate('effective_from', '<=', $on)
            ->where(function (Builder $q) use ($on) {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $on);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    public function basisLabel(): string
    {
        return $this->pricing_basis === 'cbm' ? 'cubic metre (CBM)' : 'kilogram (kg)';
    }
}
