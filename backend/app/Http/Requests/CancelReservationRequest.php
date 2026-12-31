<?php

namespace App\Http\Requests;

use App\Models\Reservation;

/**
 * Define the input contract for the cancel reservation endpoint.
 */

final class CancelReservationRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('reservations.cancel', Reservation::class, 'cancel');
    }

    /**
     * Validate the cancel reservation input contract.
     */

    public function rules(): array
    {
        return [];
    }
}
