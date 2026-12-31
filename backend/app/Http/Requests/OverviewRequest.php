<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the overview endpoint.
 */

final class OverviewRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('reservations.view');
    }

    /**
     * Validate the overview input contract.
     */

    public function rules(): array
    {
        return [];
    }
}
