<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serialize the API representation of error.
 */

final class ErrorResource extends JsonResource
{
    /**
     * Expose the error fields permitted by the API contract.
     */

    public function toArray($request): array
    {
        return ['message' => $this->resource['message']] + array_intersect_key($this->resource, ['errors' => true]);
    }
}
