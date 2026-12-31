<?php

namespace App\Http\Controllers;

use App\Application\Terms;
use App\Http\Requests\CreatePolicyRequest;
use App\Http\Requests\PreviewRequest;
use App\Http\Requests\UpdatePolicyRequest;
use App\Http\Resources\CancellationResource;
use App\Models\Property;

/**
 * Handle HTTP requests for terms.
 */

final class TermsController extends Controller
{
    /**
     * Create a stable contract and pin its initial rule revision.
     */

    public function createPolicy(CreatePolicyRequest $request, Terms $service, Property $property)
    {
        return $this->result($service->createPolicy($property, $request->validated()));
    }

    /**
     * Append changed rules without modifying historical reservations.
     */

    public function updatePolicy(UpdatePolicyRequest $request, Terms $service, Property $property, string $id)
    {
        return $this->result($service->updatePolicy($property, $id, $request->validated()));
    }

    /**
     * Simulate the proposed cancellation terms without persisting them.
     */

    public function preview(PreviewRequest $request, Terms $service, Property $property)
    {
        return new CancellationResource($service->preview($property, $request->validated()));
    }
}
