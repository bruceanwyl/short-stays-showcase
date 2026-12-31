<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Map UUIDs and relationships for the daily rate entity.
 */

final class DailyRate extends Model
{
    use HasUuids;

    protected $guarded = [];

    public $timestamps = false;

    /**
     * Resolve the listing that owns this price.
     */

    public function room()
    {
        return $this->belongsTo(RoomType::class, 'room_type_id');
    }

    /**
     * Resolve the owning property independently of the request URL.
     */

    public function propertyId(): string
    {
        return $this->room->propertyId();
    }

    /**
     * Restrict queries to records owned by the active property.
     */

    public function scopeAtProperty($query, Property $property)
    {
        return $query->whereHas('room', fn ($q) => $q->atProperty($property));
    }
}
