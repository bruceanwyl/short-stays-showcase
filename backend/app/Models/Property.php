<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Map UUIDs and relationships for the property entity.
 */

final class Property extends Model
{
    use HasUuids;

    protected $guarded = [];

    public $timestamps = false;

    /**
     * List physical inventory owned by the property.
     */

    public function pools()
    {
        return $this->hasMany(ResourcePool::class);
    }

    /**
     * List stable cancellation contracts within this property.
     */

    public function policies()
    {
        return $this->hasMany(CancellationPolicy::class);
    }

    /**
     * Return accounts explicitly assigned to this property.
     */

    public function staff()
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * Find sellable offerings through their physical inventory pools.
     */

    public function rooms()
    {
        return $this->hasManyThrough(RoomType::class, ResourcePool::class);
    }
}
