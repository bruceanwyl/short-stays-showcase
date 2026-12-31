<?php

namespace App\Http\Resources;

use App\Domain\Pricing;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of listing.
 */

final class ListingResource extends JsonResource
{
    /**
     * Expose the listing fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        $config = Pricing::config($this->resource);

        return $this->resource->only('id', 'slug', 'name', 'description', 'tokens_required', 'base_nightly_cents', 'min_stay', 'max_stay') + ['guest_rules' => array_intersect_key($config, array_flip(['basis', 'included_guests', 'max_guests', 'addons', 'check_in_time', 'check_out_time', 'sleeping_spaces', 'amenities'])),
            'location' => Pricing::location($this->resource)];
    }
}
