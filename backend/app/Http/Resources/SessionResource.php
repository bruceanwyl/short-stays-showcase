<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of session.
 */

final class SessionResource extends JsonResource
{
    /**
     * Expose the session fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['token', 'email', 'name', 'roles', 'permissions', 'properties', 'manage_master']));
    }
}
