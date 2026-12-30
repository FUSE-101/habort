<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quote extends Model
{
    protected $fillable = [
        'reference', 'user_id', 'route_id', 'rate_id', 'weight_kg', 'length_cm', 'width_cm',
        'height_cm', 'quantity', 'pricing_basis', 'chargeable_quantity', 'unit_price',
        'minimum_charge', 'amount', 'currency', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:2',
            'length_cm' => 'decimal:2',
            'width_cm' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'quantity' => 'integer',
            'chargeable_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'minimum_charge' => 'decimal:2',
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(ShippingRoute::class, 'route_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
