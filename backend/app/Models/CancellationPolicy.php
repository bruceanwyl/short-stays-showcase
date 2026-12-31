<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Map UUIDs and relationships for the cancellation policy entity.
 */

final class CancellationPolicy extends Model
{
    use HasUuids;

    protected $guarded = [];

    /**
     * Resolve the property owning this record.
     */

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * Resolve the owning property independently of the request URL.
     */

    public function propertyId(): string
    {
        return $this->property_id;
    }

    /**
     * Restrict queries to records owned by the active property.
     */

    public function scopeAtProperty($query, Property $property)
    {
        return $query->where('property_id', $property->id);
    }
}
