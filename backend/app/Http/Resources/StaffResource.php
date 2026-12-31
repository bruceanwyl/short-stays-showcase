<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of staff.
 */

final class StaffResource extends JsonResource
{
    /**
     * Expose the staff fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['id', 'email', 'name', 'roles']));
    }
}
