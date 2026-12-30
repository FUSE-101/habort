<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    protected $fillable = [
        'parcel_id', 'event_type', 'status', 'note', 'location', 'is_public', 'created_by', 'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): ?string
    {
        if (! $this->status) {
            return null;
        }

        return Parcel::statusLabel($this->status);
    }
}
