<?php

namespace App\Policies;

use App\Models\CancellationPolicy;
use App\Models\User;

/**
 * Enforce property ownership for cancellation policy.
 */

final class CancellationPolicyPolicy
{
    /**
     * Require both the named capability and membership of the owning property.
     */

    public function update(User $user, CancellationPolicy $record): bool
    {
        return $user->can('policies.manage') && $user->belongsToProperty($record->propertyId());
    }
}
