<?php

namespace App\Http\Requests;

use App\Models\RoomType;

/**
 * Define the input contract for the update pricing endpoint.
 */

final class UpdatePricingRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RoomType::class);
    }

    /**
     * Validate the update pricing input contract.
     */

    public function rules(): array
    {
        return ['configuration' => 'required|array'];
    }

    /**
     * Wrap the flat pricing contract for nested form validation.
     */

    public function validationData(): array
    {
        return ['configuration' => $this->all()];
    }
}
