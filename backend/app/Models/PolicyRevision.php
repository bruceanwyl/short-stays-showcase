<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Map UUIDs and relationships for the policy revision entity.
 */

final class PolicyRevision extends Model
{
    use HasUuids;

    protected $guarded = [];

    public $timestamps = false;

    /**
     * Resolve the stable owner of these cancellation terms.
     */

    public function policy()
    {
        return $this->belongsTo(CancellationPolicy::class, 'cancellation_policy_id');
    }

    /**
     * Resolve the owning property independently of the request URL.
     */

    public function propertyId(): string
    {
        return $this->policy->propertyId();
    }

    /**
     * Restrict queries to records owned by the active property.
     */

    public function scopeAtProperty($query, Property $property)
    {
        return $query->whereHas('policy', fn ($q) => $q->atProperty($property));
    }
}
