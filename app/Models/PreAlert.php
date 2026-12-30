<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreAlert extends Model
{
    public const STATUS_LABELS = [
        'expected' => 'Waiting at warehouse',
        'matched' => 'Received at warehouse',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'customer_id', 'parcel_id', 'shop', 'order_ref', 'item_description', 'quantity',
        'carrier_tracking', 'expected_arrival_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'expected_arrival_date' => 'date',
            'quantity' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }
}
