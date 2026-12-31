<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the inventory schedule endpoint.
 */

final class InventoryScheduleRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('reservations.view');
    }

    /**
     * Validate the inventory schedule input contract.
     */

    public function rules(): array
    {
        return ['start_date' => 'required|date_format:Y-m-d', 'end_date' => 'required|date_format:Y-m-d|after:start_date'];
    }
}
