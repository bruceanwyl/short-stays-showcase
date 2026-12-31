<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the create plan endpoint.
 */

final class CreatePlanRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage');
    }

    /**
     * Validate the create plan input contract.
     */

    public function rules(): array
    {
        return ['room_type_id' => 'required|uuid|exists:room_types,id',
            'name' => 'required|string|max:100',
            'minimum_nights' => 'required|integer|min:1|max:30',
            'minimum_lead_days' => 'required|integer|min:0|max:365',
            'adjustment_type' => 'required|in:fixed,value_down,percentage_down',
            'adjustment_value' => 'required|integer|min:0|max:10000000',
            'cancellation_policy_id' => 'nullable|uuid|exists:cancellation_policies,id'];
    }
}
