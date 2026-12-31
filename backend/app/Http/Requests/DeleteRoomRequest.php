<?php

namespace App\Http\Requests;

use App\Models\RoomType;

/**
 * Define the input contract for the delete room endpoint.
 */

final class DeleteRoomRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RoomType::class);
    }

    /**
     * Validate the delete room input contract.
     */

    public function rules(): array
    {
        return [];
    }
}
