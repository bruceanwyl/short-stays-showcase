<?php

namespace App\Http\Requests;

use App\Models\RoomType;

/**
 * Define the input contract for the update room endpoint.
 */

final class UpdateRoomRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RoomType::class);
    }

    /**
     * Validate the update room input contract.
     */

    public function rules(): array
    {
        return ['name' => 'required|string|max:100',
            'base_nightly_cents' => 'required|integer|min:100|max:10000000',
            'min_stay' => 'required|integer|min:1|max:30',
            'max_stay' => 'required|integer|min:1|max:30|gte:min_stay',
            'cancellation_policy_id' => 'required|uuid|exists:cancellation_policies,id'];
    }
}
