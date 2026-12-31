<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the create room endpoint.
 */

final class CreateRoomRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage');
    }

    /**
     * Validate the create room input contract.
     */

    public function rules(): array
    {
        return ['name' => 'required|string|max:100',
            'description' => 'required|string|max:500',
            'resource_pool_id' => 'nullable|uuid|exists:resource_pools,id',
            'capacity' => 'required_without:resource_pool_id|integer|min:1|max:50',
            'tokens_required' => 'required|integer|min:1|max:50',
            'base_nightly_cents' => 'required|integer|min:100|max:10000000',
            'cancellation_policy_id' => 'required|uuid|exists:cancellation_policies,id',
            'basis' => 'required|in:per_room,per_guest',
            'min_stay' => 'sometimes|integer|min:1|max:30',
            'max_stay' => 'sometimes|integer|min:1|max:30|gte:min_stay',
            'pricing_config' => 'sometimes|array',
            'copy_from' => 'nullable|uuid|exists:room_types,id'];
    }
}
