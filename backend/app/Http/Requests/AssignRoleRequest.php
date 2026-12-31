<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Define the input contract for the assign role endpoint.
 */

final class AssignRoleRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('configuration.manage');
    }

    /**
     * Validate the assign role input contract.
     */

    public function rules(): array
    {
        return ['role' => ['required', Rule::in(['administrator', 'manager', 'receptionist', 'super-admin'])]];
    }
}
