<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

/**
 * Enforce property ownership for reservation.
 */

final class ReservationPolicy
{
    /**
     * Require cancellation authority and ownership of the reservation’s pool.
     */

    public function cancel(User $user, Reservation $record): bool
    {
        return $user->can('reservations.cancel') && $user->belongsToProperty($record->propertyId());
    }
}
