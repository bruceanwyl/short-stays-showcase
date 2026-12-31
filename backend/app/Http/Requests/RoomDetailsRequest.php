<?php

namespace App\Http\Requests;

use App\Models\RoomType;

/**
 * Define the input contract for the room details endpoint.
 */

final class RoomDetailsRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RoomType::class);
    }

    /**
     * Validate the room details input contract.
     */

    public function rules(): array
    {
        return ['name' => 'required|string|max:100',
            'description' => 'required|string|max:500',
            'tokens_required' => 'required|integer|min:1|max:50',
            'cancellation_policy_id' => 'required|uuid|exists:cancellation_policies,id'];
    }
}
