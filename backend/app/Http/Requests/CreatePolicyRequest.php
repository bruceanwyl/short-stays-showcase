<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the create policy endpoint.
 */

final class CreatePolicyRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('policies.manage');
    }

    /**
     * Validate the create policy input contract.
     */

    public function rules(): array
    {
        return ['name' => 'required|string|max:100',
            'rules' => 'required|array',
            'rules.tiers' => 'required|array|min:1|max:10',
            'rules.tiers.*.days' => 'required|integer',
            'rules.tiers.*.refund_bps' => 'required|integer',
            'rules.grace_hours' => 'required|integer',
            'rules.grace_threshold_hours' => 'required|integer'];
    }
}
