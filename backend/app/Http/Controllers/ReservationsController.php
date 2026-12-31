<?php

namespace App\Http\Controllers;

use App\Application\Reservations;
use App\Http\Requests\CancelReservationRequest;
use App\Http\Requests\InventoryScheduleRequest;
use App\Http\Requests\ScheduleRequest;
use App\Http\Resources\InventoryResource;
use App\Http\Resources\ReservationResource;
use App\Models\Property;

/**
 * Handle HTTP requests for reservations.
 */

final class ReservationsController extends Controller
{
    /**
     * Read direct and shared restrictions across the selected property.
     */

    public function inventorySchedule(InventoryScheduleRequest $request, Reservations $service, Property $property)
    {
        return new InventoryResource($service->inventorySchedule($property, $request->validated()));
    }

    /**
     * List active stays overlapping the requested half-open interval.
     */

    public function schedule(ScheduleRequest $request, Reservations $service, Property $property)
    {
        return ReservationResource::collection($service->schedule($property, $request->validated()));
    }

    /**
     * Release a property reservation under its frozen cancellation contract.
     */

    public function cancelReservation(CancelReservationRequest $request, Reservations $service, Property $property, string $id)
    {
        return new ReservationResource($service->cancelReservation($property, $id));
    }
}
