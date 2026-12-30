<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends Model
{
    protected $fillable = [
        'notification_id', 'user_id', 'parcel_id', 'alert_type', 'channel', 'destination',
        'status', 'provider', 'provider_ref', 'error', 'attempted_at',
    ];

    protected function casts(): array
    {
        return [
            'attempted_at' => 'datetime',
        ];
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(UserNotification::class, 'notification_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    public function channelLabel(): string
    {
        return config('hobort.channels.'.$this->channel, ucfirst($this->channel));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'simulated' => 'Simulated only',
            'delivered' => 'Shown in app',
            'skipped' => 'Skipped',
            default => ucfirst($this->status),
        };
    }
}
