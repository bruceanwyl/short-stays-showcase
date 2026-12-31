<?php

namespace App\Http\Requests;

use App\Models\RoomType;

/**
 * Define the input contract for the timeline endpoint.
 */

final class TimelineRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RoomType::class);
    }

    /**
     * Validate the timeline input contract.
     */

    public function rules(): array
    {
        return ['check_in' => 'required|date_format:Y-m-d'];
    }
}
