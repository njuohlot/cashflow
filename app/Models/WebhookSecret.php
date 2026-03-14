<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookSecret extends Model
{
    protected $fillable = ['location_id', 'secret_hash', 'last_rotated_at'];

    protected $casts = [
        'last_rotated_at' => 'datetime',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
