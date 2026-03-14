<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agency extends Model
{
    protected $fillable = ['name', 'external_agency_id', 'status'];

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }
}
