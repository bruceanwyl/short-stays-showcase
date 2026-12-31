<?php

namespace App\Policies;

use App\Models\ResourcePool;
use App\Models\User;

/**
 * Enforce property ownership for resource pool.
 */

final class ResourcePoolPolicy
{
    /**
     * Require both the named capability and membership of the owning property.
     */

    public function update(User $user, ResourcePool $record): bool
    {
        return $user->can('inventory.manage') && $user->belongsToProperty($record->propertyId());
    }
}
