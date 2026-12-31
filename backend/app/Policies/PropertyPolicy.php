<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

/**
 * Enforce property ownership for property.
 */

final class PropertyPolicy
{
    /**
     * Allow staff to open a property they belong to and can inspect.
     */

    public function view(User $user, Property $record): bool
    {
        return $user->can('reservations.view') && $user->belongsToProperty($record->id);
    }
}
