<?php

namespace App\Policies;

use App\Models\RatePlan;
use App\Models\User;

/**
 * Enforce property ownership for rate plan.
 */

final class RatePlanPolicy
{
    /**
     * Require both the named capability and membership of the owning property.
     */

    public function update(User $user, RatePlan $record): bool
    {
        return $user->can('rates.manage') && $user->belongsToProperty($record->propertyId());
    }
}
