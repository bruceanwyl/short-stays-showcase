<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Map UUIDs and relationships for the reservation entity.
 */

final class Reservation extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $hidden = ['guest_token_hash', 'quote_snapshot', 'policy_snapshot'];

    /**
     * Identify the physical inventory shared by competing listings.
     */

    public function pool()
    {
        return $this->belongsTo(ResourcePool::class, 'resource_pool_id');
    }

    /**
     * Resolve the owning property independently of the request URL.
     */

    public function propertyId(): string
    {
        return $this->pool->propertyId();
    }

    /**
     * Restrict queries to records owned by the active property.
     */

    public function scopeAtProperty($query, Property $property)
    {
        return $query->whereHas('pool', fn ($q) => $q->atProperty($property));
    }
}
