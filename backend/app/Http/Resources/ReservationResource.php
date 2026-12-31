<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of reservation.
 */

final class ReservationResource extends JsonResource
{
    /**
     * Expose the reservation fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['id', 'room_type_id', 'reference', 'status', 'check_in', 'check_out', 'total_cents', 'room', 'rate_plan', 'policy', 'policy_revision_id', 'currency', 'expires_at', 'server_now', 'confirmed_at', 'refund_cents', 'cancellation', 'guests', 'confirmed_address', 'stay_cents', 'charges', 'preview_refund_cents', 'guest_token']));
    }
}
