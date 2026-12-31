<?php

namespace App\Http\Controllers;

use App\Application\Storefront;
use App\Http\Requests\CalendarRequest;
use App\Http\Requests\HoldRequest;
use App\Http\Requests\QuoteRequest;
use App\Http\Resources\CalendarResource;
use App\Http\Resources\ListingResource;
use App\Http\Resources\QuoteResource;
use App\Http\Resources\ReservationResource;
use App\Models\Property;
use Illuminate\Http\Request;

/**
 * Handle HTTP requests for storefront.
 */

final class StorefrontController extends Controller
{
    /**
     * Expose only published rooms from the selected property.
     */

    public function listings(Request $request, Storefront $service, Property $property)
    {
        return ListingResource::collection($service->listings($property));
    }

    /**
     * Show live capacity and prices for a published listing.
     */

    public function calendar(CalendarRequest $request, Storefront $service, Property $property)
    {
        return new CalendarResource($service->calendar($property, $request->validated()));
    }

    /**
     * Calculate eligible offers for the chosen dates and guest count.
     */

    public function quote(QuoteRequest $request, Storefront $service, Property $property)
    {
        return new QuoteResource($service->quote($property, $request->validated()));
    }

    /**
     * Lock the pool and reprice before issuing a short-lived guest capability.
     */

    public function hold(HoldRequest $request, Storefront $service, Property $property)
    {
        return (new ReservationResource($service->hold($property, $request->validated())))->response()->setStatusCode(201);
    }

    /**
     * Read the guest’s reservation using the property-bound capability.
     */

    public function reservation(Request $request, Storefront $service, Property $property)
    {
        return new ReservationResource($service->reservation($property, $request->bearerToken() ?? ''));
    }

    /**
     * Confirm the held booking if its deadline has not passed.
     */

    public function confirm(Request $request, Storefront $service, Property $property)
    {
        return new ReservationResource($service->confirm($property, $request->bearerToken() ?? ''));
    }

    /**
     * Release the guest booking under the original terms.
     */

    public function cancel(Request $request, Storefront $service, Property $property)
    {
        return new ReservationResource($service->cancel($property, $request->bearerToken() ?? ''));
    }
}
