<?php

namespace App\Http\Controllers;

use App\Application\Catalogue;
use App\Http\Requests\CreateRoomRequest;
use App\Http\Requests\DeleteRoomRequest;
use App\Http\Requests\PublicationRequest;
use App\Http\Requests\RoomCalendarRequest;
use App\Http\Requests\RoomDetailsRequest;
use App\Http\Requests\TimelineRequest;
use App\Http\Requests\UpdatePricingRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\CalendarResource;
use App\Http\Resources\TimelineResource;
use App\Models\Property;

/**
 * Handle HTTP requests for catalogue.
 */

final class CatalogueController extends Controller
{
    /**
     * Create an unpublished room with its own or a shared pool.
     */

    public function createRoom(CreateRoomRequest $request, Catalogue $service, Property $property)
    {
        return $this->result($service->createRoom($property, $request->validated()));
    }

    /**
     * Save presentation and guard token changes against live commitments.
     */

    public function roomDetails(RoomDetailsRequest $request, Catalogue $service, Property $property, string $id)
    {
        return $this->result($service->roomDetails($property, $id, $request->validated()));
    }

    /**
     * Remove an unused draft without erasing booking history.
     */

    public function deleteRoom(DeleteRoomRequest $request, Catalogue $service, Property $property, string $id)
    {
        return $this->result($service->deleteRoom($property, $id));
    }

    /**
     * Check listing readiness before changing public visibility.
     */

    public function publication(PublicationRequest $request, Catalogue $service, Property $property, string $id)
    {
        return $this->result($service->publication($property, $id, $request->validated()));
    }

    /**
     * Preview the selected room’s materialized rates and capacity.
     */

    public function roomCalendar(RoomCalendarRequest $request, Catalogue $service, Property $property, string $id)
    {
        return new CalendarResource($service->roomCalendar($property, $id, $request->validated()));
    }

    /**
     * Save the base accommodation rate and rebuild its calendar.
     */

    public function updateRoom(UpdateRoomRequest $request, Catalogue $service, Property $property, string $id)
    {
        return $this->result($service->updateRoom($property, $id, $request->validated()));
    }

    /**
     * Validate a full pricing configuration and refresh its calendar.
     */

    public function updatePricing(UpdatePricingRequest $request, Catalogue $service, Property $property, string $id)
    {
        return $this->result($service->updatePricing($property, $id, $request->validated('configuration')));
    }

    /**
     * Resolve cancellation cutoffs for the selected check-in.
     */

    public function timeline(TimelineRequest $request, Catalogue $service, Property $property, string $id)
    {
        return new TimelineResource($service->timeline($property, $id, $request->validated()));
    }
}
