<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParcelPhoto extends Model
{
    protected $fillable = ['parcel_id', 'kind', 'path', 'original_name', 'uploaded_by'];

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }
}
