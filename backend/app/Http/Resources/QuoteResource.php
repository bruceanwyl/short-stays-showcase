<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of quote.
 */

final class QuoteResource extends JsonResource
{
    /**
     * Expose the quote fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['room_id', 'check_in', 'check_out', 'nights', 'min_stay', 'max_stay', 'available', 'currency', 'offers', 'capacity', 'guests', 'pricing_basis', 'included_guests', 'included_guests_max', 'server_now']));
    }
}
