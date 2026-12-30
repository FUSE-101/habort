<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    public const STATUS_LABELS = [
        'bot' => 'Support assistant',
        'waiting' => 'Waiting for staff',
        'assigned' => 'Staff is replying',
        'closed' => 'Closed',
    ];

    protected $fillable = [
        'customer_id', 'guest_token', 'guest_name', 'subject', 'status', 'assigned_staff_id',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function displayName(): string
    {
        if ($this->customer) {
            return $this->customer->name;
        }

        return $this->guest_name ?: 'Visitor';
    }
}
