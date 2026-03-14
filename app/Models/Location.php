<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;


class Location extends Model
{
    protected $fillable = [
        'agency_id',
        'location_id',
        'name',
        'timezone',
        'access_token',
        'refresh_token',
        'expires_at',
        'is_enabled',
        'deployed_at',
    ];

   protected $casts = [
        'expires_at' => 'datetime',
        'is_enabled' => 'boolean',
        'deployed_at' => 'datetime',
    ];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

   public function webhookSecret()
{
    return $this->hasOne(\App\Models\WebhookSecret::class);
}

public function getRouteKeyName(): string
{
    return 'location_id';
}

}
