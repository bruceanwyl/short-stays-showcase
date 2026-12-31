<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of cancellation.
 */

final class CancellationResource extends JsonResource
{
    /**
     * Expose the cancellation fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['refund_bps', 'tier', 'display_tier', 'grace_eligible', 'grace_visible', 'grace_threshold_hours', 'grace_active', 'grace_hours', 'grace_ends_at', 'grace_ends_local', 'evaluated_at', 'check_in_local', 'urgency', 'seconds_until_cutoff', 'timezone', 'check_in_at', 'timeline', 'display_advanced']));
    }
}
