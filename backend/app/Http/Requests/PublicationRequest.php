<?php

namespace App\Http\Requests;

use App\Models\RoomType;

/**
 * Define the input contract for the publication endpoint.
 */

final class PublicationRequest extends PropertyRequest
{
    /**
     * Check the active property and ownership of referenced records.
     */

    public function authorize(): bool
    {
        return $this->permits('rates.manage', RoomType::class);
    }

    /**
     * Validate the publication input contract.
     */

    public function rules(): array
    {
        return ['published' => 'required|boolean'];
    }
}
