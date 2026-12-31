<?php

namespace App\Http\Requests;

use App\Models\CancellationPolicy;

/**
 * Define the input contract for the update policy endpoint.
 */

final class UpdatePolicyRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('policies.manage', CancellationPolicy::class);
    }

    /**
     * Validate the update policy input contract.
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
