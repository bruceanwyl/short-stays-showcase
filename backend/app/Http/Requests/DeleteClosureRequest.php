<?php

namespace App\Http\Requests;

use App\Models\MaintenanceBlock;

/**
 * Define the input contract for the delete closure endpoint.
 */

final class DeleteClosureRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('inventory.manage', MaintenanceBlock::class);
    }

    /**
     * Validate the delete closure input contract.
     */

    public function rules(): array
    {
        return [];
    }
}
