<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = [
        'user_id', 'alert_type', 'in_app', 'sms', 'whatsapp', 'email',
    ];

    protected function casts(): array
    {
        return [
            'in_app' => 'boolean',
            'sms' => 'boolean',
            'whatsapp' => 'boolean',
            'email' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
