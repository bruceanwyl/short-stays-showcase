<?php

namespace App\Http\Requests;

use App\Models\ResourcePool;

/**
 * Define the input contract for the delete pool endpoint.
 */

final class DeletePoolRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('inventory.manage', ResourcePool::class);
    }

    /**
     * Validate the delete pool input contract.
     */

    public function rules(): array
    {
        return [];
    }
}
