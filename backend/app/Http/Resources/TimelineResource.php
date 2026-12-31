<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of timeline.
 */

final class TimelineResource extends JsonResource
{
    /**
     * Expose the timeline fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['policy_name', 'now_local', 'check_in_time', 'cancellation']));
    }
}
