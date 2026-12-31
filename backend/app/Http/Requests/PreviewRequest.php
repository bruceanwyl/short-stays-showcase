<?php

namespace App\Http\Requests;

/**
 * Define the input contract for the preview endpoint.
 */

final class PreviewRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('policies.manage');
    }

    /**
     * Validate the preview input contract.
     */

    public function rules(): array
    {
        return ['rules' => 'required|array',
            'check_in' => 'required|date_format:Y-m-d',
            'at' => 'required|date',
            'booked_at' => 'nullable|date'];
    }
}
