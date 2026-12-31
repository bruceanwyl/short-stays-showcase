<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the create pool endpoint.
 */

final class CreatePoolRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('inventory.manage');
    }

    /**
     * Validate the create pool input contract.
     */

    public function rules(): array
    {
        return ['name' => 'required|string|max:120', 'capacity' => 'required|integer|min:1|max:50'];
    }
}
