<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id', 'parcel_id', 'alert_type', 'title', 'body', 'show_in_app', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'show_in_app' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NotificationDelivery::class, 'notification_id');
    }

    public function alertTypeLabel(): string
    {
        return config('hobort.alert_types.'.$this->alert_type, ucfirst(str_replace('_', ' ', $this->alert_type)));
    }
}
