<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of inventory.
 */

final class InventoryResource extends JsonResource
{
    /**
     * Expose the inventory fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['start_date', 'end_date', 'server_now', 'pools', 'reservations']));
    }
}
