<?php

namespace App\Http\Requests;

use App\Models\RoomType;

/**
 * Define the input contract for the room calendar endpoint.
 */

final class RoomCalendarRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RoomType::class);
    }

    /**
     * Validate the room calendar input contract.
     */

    public function rules(): array
    {
        return ['start_date' => 'required|date_format:Y-m-d', 'end_date' => 'required|date_format:Y-m-d'];
    }
}
