<?php

namespace App\Http\Requests;

use App\Models\MaintenanceBlock;

/**
 * Define the input contract for the update closure endpoint.
 */

final class UpdateClosureRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('inventory.manage', MaintenanceBlock::class);
    }

    /**
     * Validate the update closure input contract.
     */

    public function rules(): array
    {
        return ['resource_pool_id' => 'required|uuid|exists:resource_pools,id',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after:start_date',
            'tokens' => 'required|integer|min:1|max:50',
            'reason' => 'required|string|max:120'];
    }
}
