<?php

namespace App\Policies;

use App\Models\MaintenanceBlock;
use App\Models\User;

/**
 * Enforce property ownership for maintenance block.
 */

final class MaintenanceBlockPolicy
{
    /**
     * Require both the named capability and membership of the owning property.
     */

    public function update(User $user, MaintenanceBlock $record): bool
    {
        return $user->can('inventory.manage') && $user->belongsToProperty($record->propertyId());
    }
}
