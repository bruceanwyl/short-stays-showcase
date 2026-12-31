<?php

namespace App\Http\Controllers;

use App\Application\Dashboard;
use App\Http\Requests\OverviewRequest;
use App\Http\Resources\OverviewResource;
use App\Models\Property;

/**
 * Handle HTTP requests for dashboard.
 */

final class DashboardController extends Controller
{
    /**
     * Assemble property inventory, commercial terms and recent booking history.
     */

    public function overview(OverviewRequest $request, Dashboard $service, Property $property)
    {
        return new OverviewResource($service->overview($property));
    }
}
