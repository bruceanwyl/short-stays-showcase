<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of overview.
 */

final class OverviewResource extends JsonResource
{
    /**
     * Expose the overview fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['pools', 'rooms', 'maintenance', 'rate_plans', 'policies', 'reservations']));
    }
}
