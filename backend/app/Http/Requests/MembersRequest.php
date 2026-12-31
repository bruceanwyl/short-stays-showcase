<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the members endpoint.
 */

final class MembersRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('configuration.manage');
    }

    /**
     * Validate the members input contract.
     */

    public function rules(): array
    {
        return [];
    }
}
