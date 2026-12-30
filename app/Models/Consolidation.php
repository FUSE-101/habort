<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consolidation extends Model
{
    public const STATUS_LABELS = [
        'requested' => 'Waiting for staff review',
        'packed' => 'Combined and packed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'customer_id', 'route_id', 'master_parcel_id', 'status', 'separate_total',
        'combined_total', 'estimated_saving', 'currency', 'reviewed_by', 'reviewed_at', 'staff_note',
    ];

    protected function casts(): array
    {
        return [
            'separate_total' => 'decimal:2',
            'combined_total' => 'decimal:2',
            'estimated_saving' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(ShippingRoute::class, 'route_id');
    }

    public function masterParcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class, 'master_parcel_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ConsolidationItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }
}
