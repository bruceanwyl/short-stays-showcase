<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of calendar.
 */

final class CalendarResource extends JsonResource
{
    /**
     * Expose the calendar fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['room_id', 'currency', 'timezone', 'today', 'max_check_in', 'max_check_out', 'server_now', 'days', 'location', 'check_in_time', 'cutoff']));
    }
}
