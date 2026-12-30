<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Parcel extends Model
{
    use HasFactory;

    public const STATUSES = [
        'received' => 'Received at US warehouse',
        'packed' => 'Packed',
        'departed' => 'Departed US',
        'arrived' => 'Arrived in Ghana',
        'customs' => 'At customs',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
    ];

    public const EVENT_LOCATIONS = [
        'received' => 'Hobort warehouse, New Jersey, USA (demo)',
        'packed' => 'Hobort warehouse, New Jersey, USA (demo)',
        'departed' => 'In transit from the USA (demo)',
        'arrived' => 'Accra, Ghana (demo)',
        'customs' => 'Customs point, Ghana (demo)',
        'out_for_delivery' => 'On the delivery route, Ghana (demo)',
        'delivered' => 'Delivery address, Ghana (demo)',
    ];

    protected $fillable = [
        'tracking_number', 'customer_id', 'route_id', 'pre_alert_id', 'parent_parcel_id',
        'consolidation_id', 'description', 'actual_weight_kg', 'length_cm', 'width_cm',
        'height_cm', 'volume_cbm', 'pricing_basis', 'chargeable_quantity', 'quoted_amount',
        'balance_due', 'currency', 'status', 'is_delayed', 'delay_reason', 'payment_status',
        'is_consolidated', 'received_at', 'delivered_at', 'delivery_otp_hash',
        'delivery_otp_expires_at', 'delivery_otp_used_at',
    ];

    protected function casts(): array
    {
        return [
            'actual_weight_kg' => 'decimal:2',
            'length_cm' => 'decimal:2',
            'width_cm' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'volume_cbm' => 'decimal:6',
            'chargeable_quantity' => 'decimal:3',
            'quoted_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'is_delayed' => 'boolean',
            'is_consolidated' => 'boolean',
            'received_at' => 'datetime',
            'delivered_at' => 'datetime',
            'delivery_otp_expires_at' => 'datetime',
            'delivery_otp_used_at' => 'datetime',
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

    public function preAlert(): BelongsTo
    {
        return $this->belongsTo(PreAlert::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Parcel::class, 'parent_parcel_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Parcel::class, 'parent_parcel_id');
    }

    public function consolidation(): BelongsTo
    {
        return $this->belongsTo(Consolidation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ParcelPhoto::class);
    }

    public function proof(): HasOne
    {
        return $this->hasOne(ProofOfDelivery::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->events();
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function statusKeys(): array
    {
        return array_keys(self::STATUSES);
    }

    public function statusStep(): int
    {
        $index = array_search($this->status, self::statusKeys(), true);

        return $index === false ? 0 : $index;
    }

    public function nextStatus(): ?string
    {
        $keys = self::statusKeys();
        $index = array_search($this->status, $keys, true);

        if ($index === false || $index >= count($keys) - 1) {
            return null;
        }

        return $keys[$index + 1];
    }

    public function isMergedChild(): bool
    {
        return $this->parent_parcel_id !== null;
    }

    public function statusLabelText(): string
    {
        return self::statusLabel($this->status);
    }

    public function paymentLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Paid',
            'consolidated' => 'Included in combined parcel',
            default => 'Unpaid',
        };
    }

    public function scopeHeldAtWarehouse(Builder $query): Builder
    {
        return $query->whereIn('status', ['received', 'packed']);
    }

    public function scopeEligibleForConsolidation(Builder $query, int $customerId): Builder
    {
        return $query->where('customer_id', $customerId)
            ->whereNull('parent_parcel_id')
            ->whereNull('consolidation_id')
            ->where('is_consolidated', false)
            ->where('payment_status', 'unpaid')
            ->whereIn('status', ['received', 'packed']);
    }
}
