<?php

namespace App\Policies;

use App\Models\RoomType;
use App\Models\User;

/**
 * Enforce property ownership for room type.
 */

final class RoomTypePolicy
{
    /**
     * Require both the named capability and membership of the owning property.
     */

    public function update(User $user, RoomType $record): bool
    {
        return $user->can('rates.manage') && $user->belongsToProperty($record->propertyId());
    }
}
