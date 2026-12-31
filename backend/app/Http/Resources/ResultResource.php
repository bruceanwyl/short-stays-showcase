<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of result.
 */

final class ResultResource extends JsonResource
{
    /**
     * Expose the result fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return array_intersect_key($this->resource, array_flip(['ok', 'id', 'revision_id']));
    }
}
