<?php

namespace App\Http\Requests;

use App\Models\ResourcePool;

/**
 * Define the input contract for the update pool endpoint.
 */

final class UpdatePoolRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('inventory.manage', ResourcePool::class);
    }

    /**
     * Validate the update pool input contract.
     */

    public function rules(): array
    {
        return ['capacity' => 'required|integer|min:1|max:50', 'name' => 'required|string|max:120'];
    }
}
