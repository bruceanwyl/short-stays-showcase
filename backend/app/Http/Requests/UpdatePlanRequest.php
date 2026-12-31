<?php

namespace App\Http\Requests;

use App\Models\RatePlan;

/**
 * Define the input contract for the update plan endpoint.
 */

final class UpdatePlanRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RatePlan::class);
    }

    /**
     * Validate the update plan input contract.
     */

    public function rules(): array
    {
        return ['name' => 'required|string|max:100',
            'active' => 'sometimes|boolean',
            'discount_basis_points' => 'required|integer|min:0|max:9000',
            'minimum_nights' => 'required|integer|min:1|max:30',
            'minimum_lead_days' => 'sometimes|integer|min:0|max:365',
            'adjustment_type' => 'sometimes|in:fixed,value_down,percentage_down',
            'adjustment_value' => 'nullable|integer|min:0|max:10000000',
            'cancellation_policy_id' => 'nullable|uuid|exists:cancellation_policies,id'];
    }
}
