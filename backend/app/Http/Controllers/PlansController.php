<?php

namespace App\Http\Controllers;

use App\Application\Plans;
use App\Http\Requests\CreatePlanRequest;
use App\Http\Requests\UpdatePlanRequest;
use App\Models\Property;

/**
 * Handle HTTP requests for plans.
 */

final class PlansController extends Controller
{
    /**
     * Attach a new commercial offer to the validated room.
     */

    public function createPlan(CreatePlanRequest $request, Plans $service, Property $property)
    {
        return $this->result($service->createPlan($property, $request->validated()));
    }

    /**
     * Edit discounts while retaining an active plan on published rooms.
     */

    public function updatePlan(UpdatePlanRequest $request, Plans $service, Property $property, string $id)
    {
        return $this->result($service->updatePlan($property, $id, $request->validated()));
    }
}
